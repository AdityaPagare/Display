'use strict';

const { PusherProtocolClient } = require('./lib/wsClient');
const { SessionClient } = require('./lib/http');

const STATUS = { SECURE: 'SECURE', VULNERABLE: 'VULNERABLE', SKIPPED: 'SKIPPED', ERROR: 'ERROR' };

function wsUrl(cfg) {
  const scheme = cfg.REVERB_SCHEME === 'https' ? 'wss' : 'ws';
  return `${scheme}://${cfg.REVERB_HOST}:${cfg.REVERB_PORT}/app/${cfg.REVERB_APP_KEY}`;
}

async function registerTestDevice(cfg, deviceId) {
  const res = await fetch(`${cfg.APP_BASE_URL}/api/devices/register`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ device_id: deviceId }),
  });
  if (!res.ok) throw new Error(`register(${deviceId}) -> HTTP ${res.status}`);
  return res.json();
}

async function deviceBroadcastAuth(deviceAuthUrl, socketId, channelName) {
  const res = await fetch(deviceAuthUrl, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ socket_id: socketId, channel_name: channelName }),
  });
  return res;
}

/* ------------------------------------------------------------------ */
/* TC-01 — Origin allow-list                                          */
/* ------------------------------------------------------------------ */
async function tc01_originPolicy(cfg) {
  const id = 'TC-01';
  const name = 'WebSocket origin allow-list (config/reverb.php: allowed_origins)';
  try {
    const client = new PusherProtocolClient(wsUrl(cfg), {
      origin: 'https://evil-attacker.example',
      timeoutMs: 4000,
    });
    await client.connect(); // resolves once pusher:connection_established received
    client.close();
    return {
      id, name,
      status: STATUS.VULNERABLE,
      severity: 'High',
      detail: 'Handshake succeeded with a disallowed Origin header. allowed_origins is likely "*" or missing this origin was not enforced.',
      remediation: 'Set reverb.apps.apps.*.allowed_origins to your real app origin(s), read from env, not "*".',
    };
  } catch (err) {
    return {
      id, name,
      status: STATUS.SECURE,
      severity: 'High',
      detail: `Handshake rejected as expected (${err.message}).`,
    };
  }
}

/* ------------------------------------------------------------------ */
/* TC-02 — Unauthenticated private-channel subscribe (sanity check)   */
/* ------------------------------------------------------------------ */
async function tc02_anonPrivateSubscribe(cfg) {
  const id = 'TC-02';
  const name = 'Private channel subscribe without any auth token';
  const client = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
  try {
    await client.connect();
    const channel = `private-device.${cfg.TEST_VICTIM_DEVICE_ID}`;
    client.subscribe(channel, undefined);
    const result = await client.waitFor(
      (e) => e.event === 'pusher_internal:subscription_succeeded' || e.event === 'pusher:subscription_error',
      3000
    );
    client.close();
    if (result?.event === 'pusher_internal:subscription_succeeded') {
      return {
        id, name,
        status: STATUS.VULNERABLE,
        severity: 'Critical',
        detail: 'Server accepted a private channel subscription with no auth field at all.',
        remediation: 'This would indicate Reverb/broadcasting auth is not being enforced at all — check middleware and reverb app config.',
      };
    }
    return { id, name, status: STATUS.SECURE, severity: 'Critical', detail: 'Subscription correctly rejected without auth.' };
  } catch (err) {
    client.close();
    return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: err.message };
  }
}

/* ------------------------------------------------------------------ */
/* TC-03 — /broadcasting/auth IDOR (any authenticated user, any device)*/
/* ------------------------------------------------------------------ */
async function tc03_broadcastingAuthIdor(cfg) {
  const id = 'TC-03';
  const name = 'routes/channels.php device.{deviceId} authorizer — cross-device access for any logged-in user';
  if (!cfg.TEST_ADMIN_EMAIL || !cfg.TEST_ADMIN_PASSWORD) {
    return { id, name, status: STATUS.SKIPPED, severity: 'Critical', detail: 'TEST_ADMIN_EMAIL/PASSWORD not set.' };
  }
  const session = new SessionClient(cfg.APP_BASE_URL);
  const login = await session.login('/', '/login', 'email', 'password', cfg.TEST_ADMIN_EMAIL, cfg.TEST_ADMIN_PASSWORD);
  if (!login.ok) {
    return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: `Login failed: ${login.reason || login.status}` };
  }

  const client = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
  try {
    await client.connect();
    const channelName = `private-device.${cfg.TEST_VICTIM_DEVICE_ID}`;
    const authRes = await session.request('/broadcasting/auth', {
      method: 'POST',
      form: true,
      headers: { 'X-CSRF-TOKEN': session.xsrfToken() || '', Accept: 'application/json' },
      body: { socket_id: client.socketId, channel_name: channelName },
    });
    client.close();

    if (authRes.status === 200) {
      const body = await authRes.json().catch(() => ({}));
      if (body.auth) {
        return {
          id, name,
          status: STATUS.VULNERABLE,
          severity: 'Critical',
          detail: `Logged-in test user received a valid channel-auth token for "${channelName}" with no ownership/permission check on that device.`,
          remediation: 'Update the channels.php authorizer to check the user actually manages this specific device (not just `$user !== null`).',
        };
      }
    }
    return {
      id, name,
      status: STATUS.SECURE,
      severity: 'Critical',
      detail: `Auth request returned HTTP ${authRes.status} without a usable auth token.`,
    };
  } catch (err) {
    client.close();
    return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: err.message };
  }
}

/* ------------------------------------------------------------------ */
/* TC-04 — Full chain: subscribe using the IDOR'd auth, confirm read   */
/* ------------------------------------------------------------------ */
async function tc04_fullChainUnauthorizedRead(cfg, tc03Result) {
  const id = 'TC-04';
  const name = 'Full chain: subscribe to a foreign device channel using the auth from TC-03';
  if (tc03Result.status !== STATUS.VULNERABLE) {
    return { id, name, status: STATUS.SKIPPED, severity: 'Critical', detail: 'Skipped because TC-03 did not yield a usable auth token.' };
  }
  if (!cfg.TEST_ADMIN_EMAIL || !cfg.TEST_ADMIN_PASSWORD) {
    return { id, name, status: STATUS.SKIPPED, severity: 'Critical', detail: 'TEST_ADMIN_EMAIL/PASSWORD not set.' };
  }
  const session = new SessionClient(cfg.APP_BASE_URL);
  const login = await session.login('/', '/login', 'email', 'password', cfg.TEST_ADMIN_EMAIL, cfg.TEST_ADMIN_PASSWORD);
  if (!login.ok) return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: 'Re-login failed.' };

  const client = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
  try {
    await client.connect();
    const channelName = `private-device.${cfg.TEST_VICTIM_DEVICE_ID}`;
    const authRes = await session.request('/broadcasting/auth', {
      method: 'POST',
      form: true,
      headers: { 'X-CSRF-TOKEN': session.xsrfToken() || '', Accept: 'application/json' },
      body: { socket_id: client.socketId, channel_name: channelName },
    });
    const body = await authRes.json().catch(() => ({}));
    client.subscribe(channelName, body.auth);
    const result = await client.waitFor(
      (e) => e.event === 'pusher_internal:subscription_succeeded' || e.event === 'pusher:subscription_error',
      3000
    );
    client.close();
    if (result?.event === 'pusher_internal:subscription_succeeded') {
      return {
        id, name,
        status: STATUS.VULNERABLE,
        severity: 'Critical',
        detail: `Successfully subscribed to "${channelName}" — this session would receive any content/pairing events broadcast to that device, and (see TC-05) may be able to inject into it too.`,
      };
    }
    return { id, name, status: STATUS.SECURE, severity: 'Critical', detail: 'Subscription was rejected despite auth token from TC-03.' };
  } catch (err) {
    client.close();
    return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: err.message };
  }
}

/* ------------------------------------------------------------------ */
/* TC-05 — Client-triggered event injection (accept_client_events_from)*/
/* ------------------------------------------------------------------ */
async function tc05_clientEventInjection(cfg) {
  const id = 'TC-05';
  const name = 'Client-triggered event relay (config/reverb.php: accept_client_events_from)';
  const deviceId = cfg.TEST_SECOND_DEVICE_ID;
  try {
    const reg = await registerTestDevice(cfg, deviceId);
    const deviceAuthUrl = reg.device_auth_url;
    const channelName = `private-device.${deviceId}`;

    const attacker = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
    const observer = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
    await attacker.connect();
    await observer.connect();

    const attackerAuthRes = await deviceBroadcastAuth(deviceAuthUrl, attacker.socketId, channelName);
    const observerAuthRes = await deviceBroadcastAuth(deviceAuthUrl, observer.socketId, channelName);
    const attackerAuth = (await attackerAuthRes.json().catch(() => ({}))).auth;
    const observerAuth = (await observerAuthRes.json().catch(() => ({}))).auth;

    if (!attackerAuth || !observerAuth) {
      attacker.close(); observer.close();
      return {
        id, name,
        status: STATUS.ERROR,
        severity: 'High',
        detail: 'Could not obtain channel auth for either test connection — cannot evaluate this test.',
      };
    }

    attacker.subscribe(channelName, attackerAuth);
    observer.subscribe(channelName, observerAuth);
    await attacker.waitFor((e) => e.event === 'pusher_internal:subscription_succeeded', 3000);
    await observer.waitFor((e) => e.event === 'pusher_internal:subscription_succeeded', 3000);

    attacker.sendClientEvent(channelName, 'client-content.image', {
      image_url: 'https://harmless-poc.invalid/marker.png',
      type: 'image',
      _poc_marker: 'bioagent-tc05',
    });

    const relayed = await observer.waitFor(
      (e) => e.event === 'client-content.image' && JSON.stringify(e.data || '').includes('bioagent-tc05'),
      3000
    );
    attacker.close();
    observer.close();

    if (relayed) {
      return {
        id, name,
        status: STATUS.VULNERABLE,
        severity: 'High',
        detail: 'A channel member was able to send a client-triggered event that was relayed to another subscriber, bypassing Laravel broadcast() entirely.',
        remediation: 'Disable client events for this Reverb app (accept_client_events_from) since display devices never need to publish.',
      };
    }
    return { id, name, status: STATUS.SECURE, severity: 'High', detail: 'Client event was not relayed to the observer.' };
  } catch (err) {
    return { id, name, status: STATUS.ERROR, severity: 'High', detail: err.message };
  }
}

/* ------------------------------------------------------------------ */
/* TC-06 — Signed device-auth URL tamper (device_id substitution)     */
/* ------------------------------------------------------------------ */
async function tc06_signedUrlTamper(cfg) {
  const id = 'TC-06';
  const name = 'device-broadcasting-auth signed URL — device_id substitution (regression/baseline check)';
  try {
    const reg = await registerTestDevice(cfg, cfg.TEST_SECOND_DEVICE_ID);
    const original = new URL(reg.device_auth_url);
    const tamperedPath = original.pathname.replace(
      encodeURIComponent(cfg.TEST_SECOND_DEVICE_ID),
      encodeURIComponent(cfg.TEST_VICTIM_DEVICE_ID)
    );
    const tampered = `${original.origin}${tamperedPath}?${original.searchParams.toString()}`;

    const client = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
    await client.connect();
    const res = await deviceBroadcastAuth(tampered, client.socketId, `private-device.${cfg.TEST_VICTIM_DEVICE_ID}`);
    client.close();

    if (res.status === 200) {
      return {
        id, name,
        status: STATUS.VULNERABLE,
        severity: 'Critical',
        detail: 'Substituting device_id in the signed URL still produced a valid auth response — signed URL is not properly binding device_id.',
      };
    }
    return { id, name, status: STATUS.SECURE, severity: 'Critical', detail: `Tampered URL correctly rejected (HTTP ${res.status}).` };
  } catch (err) {
    return { id, name, status: STATUS.ERROR, severity: 'Critical', detail: err.message };
  }
}

/* ------------------------------------------------------------------ */
/* TC-07 — Auth signature replay across a different socket_id         */
/* ------------------------------------------------------------------ */
async function tc07_authReplayAcrossSockets(cfg) {
  const id = 'TC-07';
  const name = 'device-broadcasting-auth signature replay across a different socket_id';
  try {
    const deviceId = cfg.TEST_SECOND_DEVICE_ID;
    const reg = await registerTestDevice(cfg, deviceId);
    const channelName = `private-device.${deviceId}`;

    const clientA = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
    const clientB = new PusherProtocolClient(wsUrl(cfg), { timeoutMs: 4000 });
    await clientA.connect();
    await clientB.connect();

    const authResA = await deviceBroadcastAuth(reg.device_auth_url, clientA.socketId, channelName);
    const { auth } = await authResA.json().catch(() => ({}));

    // Attempt to subscribe client B using the auth signature that was computed for A's socket_id.
    clientB.subscribe(channelName, auth);
    const result = await clientB.waitFor(
      (e) => e.event === 'pusher_internal:subscription_succeeded' || e.event === 'pusher:subscription_error',
      3000
    );
    clientA.close();
    clientB.close();

    if (result?.event === 'pusher_internal:subscription_succeeded') {
      return {
        id, name,
        status: STATUS.VULNERABLE,
        severity: 'High',
        detail: 'An auth signature computed for one socket_id was accepted by the server for a different socket_id.',
      };
    }
    return { id, name, status: STATUS.SECURE, severity: 'High', detail: 'Replay across a different socket_id was correctly rejected.' };
  } catch (err) {
    return { id, name, status: STATUS.ERROR, severity: 'High', detail: err.message };
  }
}

module.exports = {
  STATUS,
  tc01_originPolicy,
  tc02_anonPrivateSubscribe,
  tc03_broadcastingAuthIdor,
  tc04_fullChainUnauthorizedRead,
  tc05_clientEventInjection,
  tc06_signedUrlTamper,
  tc07_authReplayAcrossSockets,
};

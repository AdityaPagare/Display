'use strict';

const WebSocket = require('ws');

/**
 * Thin wrapper around a raw WebSocket connection to a Reverb/Pusher-protocol
 * endpoint. Deliberately low-level (no laravel-echo) so tests can send
 * malformed / unauthorized frames on purpose.
 */
class PusherProtocolClient {
  /**
   * @param {string} url        Full ws:// or wss:// URL including /app/{key}
   * @param {object} opts
   * @param {string} [opts.origin]  Origin header to send (omit for none)
   * @param {number} [opts.timeoutMs]
   */
  constructor(url, opts = {}) {
    this.url = url;
    this.opts = opts;
    this.ws = null;
    this.socketId = null;
    this.events = []; // { event, channel?, data, raw }
    this._waiters = [];
  }

  connect() {
    return new Promise((resolve, reject) => {
      const headers = {};
      if (this.opts.origin !== undefined) headers.Origin = this.opts.origin;

      const timeout = setTimeout(() => {
        reject(new Error('WS connect timeout'));
      }, this.opts.timeoutMs || 5000);

      let settled = false;
      this.ws = new WebSocket(this.url, { headers });

      this.ws.on('open', () => {
        // Wait for pusher:connection_established before resolving "connected".
      });

      this.ws.on('message', (raw) => {
        let parsed;
        try {
          parsed = JSON.parse(raw.toString());
        } catch {
          return;
        }
        this.events.push(parsed);
        if (parsed.event === 'pusher:connection_established') {
          try {
            this.socketId = JSON.parse(parsed.data).socket_id;
          } catch {
            /* ignore */
          }
          if (!settled) {
            settled = true;
            clearTimeout(timeout);
            resolve(this);
          }
        }
        for (const w of this._waiters.slice()) {
          if (w.predicate(parsed)) {
            this._waiters = this._waiters.filter((x) => x !== w);
            clearTimeout(w.timer);
            w.resolve(parsed);
          }
        }
      });

      this.ws.on('error', (err) => {
        if (!settled) {
          settled = true;
          clearTimeout(timeout);
          reject(err);
        }
      });

      this.ws.on('unexpected-response', (req, res) => {
        if (!settled) {
          settled = true;
          clearTimeout(timeout);
          reject(new Error(`Unexpected HTTP response during handshake: ${res.statusCode}`));
        }
      });

      this.ws.on('close', (code, reason) => {
        if (!settled) {
          settled = true;
          clearTimeout(timeout);
          reject(new Error(`Closed before handshake completed: ${code} ${reason}`));
        }
      });
    });
  }

  send(obj) {
    this.ws.send(JSON.stringify(obj));
  }

  subscribe(channel, auth) {
    const data = { channel };
    if (auth) data.auth = auth;
    this.send({ event: 'pusher:subscribe', data });
  }

  sendClientEvent(channel, eventName, payload) {
    // Pusher protocol requires client events to be prefixed "client-".
    const name = eventName.startsWith('client-') ? eventName : `client-${eventName}`;
    this.send({ event: name, channel, data: payload });
  }

  /** Wait up to timeoutMs for an event matching predicate; resolves null on timeout. */
  waitFor(predicate, timeoutMs = 3000) {
    return new Promise((resolve) => {
      // Check already-received events first.
      const already = this.events.find(predicate);
      if (already) return resolve(already);
      const timer = setTimeout(() => {
        this._waiters = this._waiters.filter((w) => w.timer !== timer);
        resolve(null);
      }, timeoutMs);
      this._waiters.push({ predicate, resolve, timer });
    });
  }

  close() {
    try {
      this.ws?.close();
    } catch {
      /* ignore */
    }
  }
}

module.exports = { PusherProtocolClient };

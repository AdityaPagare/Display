'use strict';

/**
 * Minimal cookie-jar-backed HTTP client for exercising Laravel's session
 * auth + CSRF flow from a plain Node script (no browser).
 *
 * Kept deliberately small and dependency-free (uses global fetch, Node 18+).
 */
class SessionClient {
  constructor(baseUrl) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
    this.cookies = new Map(); // name -> value
  }

  _cookieHeader() {
    return Array.from(this.cookies.entries())
      .map(([k, v]) => `${k}=${v}`)
      .join('; ');
  }

  _absorbSetCookie(headers) {
    const raw = headers.getSetCookie ? headers.getSetCookie() : (headers.get('set-cookie') ? [headers.get('set-cookie')] : []);
    for (const line of raw) {
      const first = line.split(';')[0];
      const eq = first.indexOf('=');
      if (eq === -1) continue;
      const name = first.slice(0, eq).trim();
      const value = first.slice(eq + 1).trim();
      this.cookies.set(name, value);
    }
  }

  async request(path, { method = 'GET', body, headers = {}, form = false } = {}) {
    const url = path.startsWith('http') ? path : `${this.baseUrl}${path}`;
    const finalHeaders = {
      ...headers,
      Cookie: this._cookieHeader(),
    };
    if (body && !finalHeaders['Content-Type']) {
      finalHeaders['Content-Type'] = form
        ? 'application/x-www-form-urlencoded'
        : 'application/json';
    }
    const res = await fetch(url, {
      method,
      headers: finalHeaders,
      body: body ? (form ? new URLSearchParams(body).toString() : JSON.stringify(body)) : undefined,
      redirect: 'manual',
    });
    this._absorbSetCookie(res.headers);
    return res;
  }

  getCookie(name) {
    return this.cookies.get(name);
  }

  /** Decode Laravel's URL-encoded XSRF-TOKEN cookie value. */
  xsrfToken() {
    const raw = this.getCookie('XSRF-TOKEN');
    return raw ? decodeURIComponent(raw) : null;
  }

  /**
   * Logs in against a standard Laravel session login form.
   * Returns true on apparent success (redirect / 2xx + session cookie present).
   */
  async login(loginPath, postLoginPath, emailField, passwordField, email, password) {
    // 1. Load the login page to establish a session + CSRF cookie.
    const getRes = await this.request(loginPath, { method: 'GET' });
    if (!getRes.ok && getRes.status !== 302) {
      return { ok: false, reason: `GET ${loginPath} -> ${getRes.status}` };
    }
    const html = await getRes.text();
    const tokenFromMeta = /name="_token"\s+value="([^"]+)"/.exec(html)?.[1];
    const token = tokenFromMeta || this.xsrfToken();
    if (!token) {
      return { ok: false, reason: 'Could not obtain CSRF token from login page or cookie' };
    }

    // 2. Submit credentials.
    const postRes = await this.request(postLoginPath, {
      method: 'POST',
      form: true,
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
      body: { _token: token, [emailField]: email, [passwordField]: password },
    });

    const sessionCookie = [...this.cookies.keys()].find((k) => /session/i.test(k));
    const ok = (postRes.status >= 200 && postRes.status < 400) && !!sessionCookie;
    return { ok, status: postRes.status, sessionCookie };
  }
}

module.exports = { SessionClient };

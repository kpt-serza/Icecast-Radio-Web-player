# Security and deployment checklist

## Fixed issues

- SSRF: `api.php` no longer reads a URL from a query parameter. Only a trusted operator may set the metadata origin. Redirects are rejected.
- DOM XSS: track strings use textContent; PHP attributes use HTML escaping. No inline script, inline style or external JS dependency remains.
- Privacy: the default environment is empty, the document root is `public/`, and actual endpoint configuration is ignored by Git. A public audio URL is visible by design.
- Response size, data validation, artwork origin checks, security headers, timeout handling and explicit HTTP method checks.

## Before public deployment

1. Ensure the old vulnerable PHP endpoints are no longer reachable. Use a separate staging environment before switching traffic.
2. Bind the app privately; use a reverse proxy with HTTPS and a valid certificate. Add HSTS at the HTTPS proxy only after validating TLS configuration.
3. Set per-client request and connection limits for metadata and artwork (the player polls roughly every 8 seconds; allow reasonable bursts). Consider shared upstream caching. Do not expose a generic proxy accepting URLs.
4. Restrict outbound access to the configured metadata service and, only if artwork is enabled, Apple's search API. Use trusted DNS and do not allow untrusted parties to modify the configured host or service environment.
5. Set the document root to `public/`; verify `.env`, `src/`, `.git/`, and backups cannot be downloaded. Never serve the full project root. Do not put authentication data into browser URLs.
6. Re-test on the real server, including playback, media controls, expected mount, TLS and artwork. Check logs, update PHP/container dependencies and review image vulnerabilities.
7. Use Git secret scanning and dependency/image scanning in addition to the included test workflow. They are not configured here.

Example Nginx rate limit (adapt to your own proxy; `limit_req_zone` belongs in the http context):

```nginx
limit_req_zone $binary_remote_addr zone=radio_api:10m rate=2r/s;
# In the HTTPS virtual host:
location ~ ^/(api\.php|itunes\.php|nowplay\.json\.php)$ {
    limit_req zone=radio_api burst=10 nodelay;
    limit_req_status 429;
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
}
```

If another proxy is in front, configure the real IP module to trust only that proxy. Do not trust arbitrary forwarded headers. The snippet is illustrative; it was not run against Nginx here.

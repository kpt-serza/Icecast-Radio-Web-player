# Icecast Radio · Web player

A small Czech-language radio player for Icecast and optional Shoutcast metadata, built with PHP and native JavaScript. A sanitized portfolio edition of the original web player. No station URL, credentials, production data or original branded artwork are included.

## Features

- Live audio playback, volume persistence, mobile-friendly layout and Media Session controls where supported.
- Icecast status metadata refreshed approximately every eight seconds; optional Shoutcast `/7.html` support.
- Optional Apple artwork search, listener count and reduced-motion-aware animation.
- Same-origin PHP API, operator-configured upstream, HTTPS browser stream, CSP and Docker demo.

## Quick start

```bash
cp .env.example .env
# Set your own endpoints in .env (do not commit it).
docker compose up --build -d --wait
```

Open http://127.0.0.1:8080. With empty configuration the interface loads but playback is disabled and no external metadata or artwork requests are made. The web port binds to localhost by default.

| Variable | Purpose |
| --- | --- |
| `RADIO_NAME` | Public station name |
| `RADIO_STREAM_URL` | Public HTTPS stream or same-origin path such as `/radio.mp3` |
| `ICECAST_STATUS_BASE` | Private, operator-controlled HTTP(S) origin for metadata, e.g. `http://host.docker.internal:8085` if the host service is reachable |
| `ICECAST_MOUNT` | Exact mountpoint, default `/radio.mp3` |
| `RADIO_PLAYLIST_URL` | Optional public HTTPS or same-origin playlist URL |
| `SHOUTCAST_STATUS_BASE` | Optional fixed Shoutcast origin, no path |
| `RADIO_METADATA_TYPE` | `icecast` (default) or `shoutcast` |
| `ARTWORK_ENABLED` | `1` enables Apple artwork queries; off by default |

A different Compose project has its own network: use an explicitly shared network or a reachable host endpoint for an existing Icecast service. A host service listening only on 127.0.0.1 may not be reachable through the Docker host gateway. The browser stream address must be accessible to listeners; it is **public**, not a secret. The backend metadata origin never needs to be sent to the browser. Use a same-origin reverse proxy for audio if you want to avoid exposing a private backend address. Do not put credentials in any URL.

### Without Docker (local development)

PHP 8.2+ with OpenSSL and HTTP stream wrappers enabled:

```bash
# Example placeholders; replace with your actual reachable endpoints locally.
export ICECAST_STATUS_BASE=http://127.0.0.1:8085
export RADIO_STREAM_URL=https://radio.example.com/radio.mp3
php -S 127.0.0.1:8080 -t public
```

The PHP development server does not read `.env` automatically. Do not use it as an internet-facing server. For Apache/Nginx, set the document root to `public/`, never the repository root. Supply configuration through the service environment.

## Migration from the original player

- `config.js` has been removed; configure the environment instead.
- `api.php`, `itunes.php` and `nowplay.json.php` retain their HTTP endpoint names but live under `public/`.
- Call `api.php` without `url`, `streamtype` or cache-busting parameters. The old arbitrary destination interface is deliberately rejected. The metadata JSON fields `currentSong`, `currentArtist`, `listeners` remain compatible with the iOS player.
- The iTunes bridge returns `resultCount` and `results[].artworkUrl100` only. Artwork queries require explicit opt-in; enabling them sends search terms to Apple, and the browser connects to Apple's artwork CDN.
- Original images, fonts, Bootstrap, Font Awesome, jQuery and unused CSS were removed. The neutral SVG is a new replacement, not a claim about rights to the old artwork.
- Deploy in a separate directory or container first. After verifying it, remove old public endpoints; leaving the old `api.php` deployed preserves the original SSRF issue.

## Security boundaries

The API accepts no visitor-controlled destination, uses HTTP(S) only for configured metadata origins, rejects redirects, limits response body sizes and applies connection/read timeouts. TLS certificate validation stays enabled. For internal HTTP use a trusted network; public audio must use HTTPS or a same-origin URL. Track metadata is written via `textContent`, and artwork URLs are restricted to recognized Apple CDN hosts. No wildcard CORS is enabled. The CSP avoids inline scripts and styles. No real credentials are supplied.

Before exposing a live instance, terminate TLS at a trusted reverse proxy, restrict outbound network access to the intended upstreams, configure request rate limits and connection limits at the proxy, and monitor errors. Metadata and artwork endpoints have no application-level request throttle or shared cache; every permitted request may reach its configured upstream. The PHP HTTP wrapper has read timeouts, not a hard end-to-end DNS/connect deadline. This is a hardened demo, not a guarantee of internet production readiness. See [SECURITY.md](SECURITY.md).

## Tests

```bash
bash tests/check.sh
# Optional browser checks (requires Python Playwright and installed Chromium):
BROWSER_TEST=1 CHROMIUM=/usr/bin/chromium bash tests/check.sh
```

The standard checks lint PHP and JS, test parsers, and run a local simulated Icecast/Shoutcast server. GitHub Actions also builds and smoke-tests the Docker demo. See [VALIDATION.md](VALIDATION.md) for what was actually executed in this environment.

## License and attribution

No additional open-source license is asserted for the original or modified project. Confirm ownership and third-party rights before distributing or licensing it. Original third-party frontend assets have been excluded from this version.

## Credits & Acknowledgments

This project was inspired by and built upon [kanal77-radio-player](https://github.com/kpt-serza/kanal77-radio-player). The entire codebase was completely reworked and adapted to fit the specific needs of this project. Many thanks!

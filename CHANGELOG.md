# Changelog

## 2.0 — hardened portfolio edition

Based on the uploaded Icecast-main.zip (archive commit 125066df8eae6f291fba43e821a48b34101ab0a0).

- Removed the user-controlled upstream URL and disabled redirects; limited HTTP responses.
- Replaced jQuery and HTML insertion with native DOM and textContent; added strict CSP.
- Split public document root from server implementation; added environment-only configuration.
- Preserved Icecast and Shoutcast metadata response formats and optional Apple artwork.
- Replaced original branded graphics and unused dependencies with a neutral SVG and local CSS.
- Fixed Git ignore conflicts, added Docker, local tests and GitHub Actions.
- Default configuration does not connect to a real radio server; artwork is opt-in.

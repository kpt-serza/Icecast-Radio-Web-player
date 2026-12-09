<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function env_value(string $name, string $default = ''): string {
    $v = getenv($name); return $v === false ? $default : trim($v);
}
function headers_common(): void {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' https://*.mzstatic.com; media-src 'self' https:; connect-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
}
function respond(array $data, int $status = 200): never {
    headers_common(); http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); exit;
}
function require_get(array $allowed = []): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET'); respond(['error'=>'Method not allowed'], 405);
    }
    foreach ($_GET as $key => $value) {
        if (!in_array($key, $allowed, true) || !is_string($value)) respond(['error'=>'Invalid parameters'], 400);
    }
}
function http_url(string $url, bool $httpsOnly = false): ?array {
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) return null;
    $p = parse_url($url);
    if (!is_array($p) || !in_array(strtolower($p['scheme'] ?? ''), $httpsOnly ? ['https'] : ['http','https'], true)
        || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['fragment']) || isset($p['query'])) return null;
    return $p;
}
function configured_endpoint(string $key, string $suffix): ?string {
    // Only the operator's environment is authoritative, never request parameters.
    $base = env_value($key);
    $p = http_url($base);
    if ($p === null || !in_array($p['path'] ?? '', ['', '/'], true)) return null;
    return rtrim($base, '/') . $suffix;
}
function public_url(string $raw): string {
    // Public browser URL (not a server-side fetch). HTTPS or a safe same-origin path.
    if (preg_match('~\A/(?!/)[A-Za-z0-9._%/-]+\z~D', $raw) === 1 && !str_contains($raw, '%')) return $raw;
    return http_url($raw, true) !== null ? $raw : '';
}
function station_name(): string { return trim_text(env_value('RADIO_NAME', 'Icecast Radio'), 100) ?: 'Icecast Radio'; }
function mount(): string {
    $m = env_value('ICECAST_MOUNT', '/radio.mp3');
    return preg_match('~\A/[A-Za-z0-9._/-]{1,200}\z~D', $m) ? $m : '/radio.mp3';
}
function trim_text(mixed $value, int $limit = 512): string {
    if (!is_string($value)) return '';
    $value = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8'));
    $value = preg_replace('/[\x00-\x1f\x7f]/', ' ', $value) ?? '';
    // Bound byte length, preserving valid UTF-8 where possible.
    $value = substr($value, 0, $limit);
    while ($value !== '' && !preg_match('//u', $value)) $value = substr($value, 0, -1);
    return trim($value);
}
function track_data(string $title, mixed $listeners, string $fallback): array {
    $parts = explode(' - ', trim_text($title), 2);
    $n = filter_var($listeners, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>2147483647]]);
    return ['currentArtist'=>count($parts) === 2 ? trim($parts[0]) : $fallback,
            'currentSong'=>count($parts) === 2 ? trim($parts[1]) : $parts[0],
            'listeners'=>$n === false ? 0 : $n];
}
function parse_icecast(string $raw, string $target, string $fallback): ?array {
    $d = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    $src = $d['icestats']['source'] ?? null;
    if (!is_array($src)) return null;
    $sources = array_is_list($src) ? $src : [$src];
    foreach ($sources as $s) {
        if (!is_array($s)) continue;
        $listen = is_string($s['listenurl'] ?? null) ? parse_url($s['listenurl'], PHP_URL_PATH) : null;
        if (($s['mount'] ?? null) !== $target && $listen !== $target) continue;
        $title = trim_text($s['title'] ?? null);
        if ($title === '') return null;
        return track_data($title, $s['listeners'] ?? 0, $fallback);
    }
    return null;
}
function parse_shoutcast(string $raw, string $fallback): ?array {
    $text = trim(strip_tags($raw));
    $parts = explode(',', $text, 7);
    if (count($parts) !== 7 || trim($parts[1]) !== '1' || trim_text($parts[6]) === '') return null;
    return track_data($parts[6], trim($parts[0]), $fallback);
}
function artwork_url(mixed $raw): ?string {
    if (!is_string($raw)) return null;
    $p = http_url($raw, true);
    if (!$p || !preg_match('/\Ais[0-9]+(?:-ssl)?\.mzstatic\.com\z/i', $p['host']) || (isset($p['port']) && $p['port'] !== 443)) return null;
    return $raw;
}
function parse_artwork(string $raw): array {
    $d = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
    $url = artwork_url($d['results'][0]['artworkUrl100'] ?? null);
    return $url === null ? ['resultCount'=>0,'results'=>[]] : ['resultCount'=>1,'results'=>[['artworkUrl100'=>$url]]];
}
function fetch_bounded(string $url, int $limit = 262144): string {
    // Callers supply only fixed, operator-configured destinations or the Apple search endpoint.
    // No redirects, no proxy from the client, no unbounded response body.
    $ctx = stream_context_create(['http'=>[
        'method'=>'GET','timeout'=>4,'follow_location'=>0,'max_redirects'=>0,'ignore_errors'=>true,
        'header'=>"User-Agent: IcecastPortfolio/2.0\r\nAccept: application/json, text/plain, text/html\r\nConnection: close\r\n"
    ], 'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false]]);
    $start = microtime(true);
    $fp = @fopen($url, 'rb', false, $ctx);
    if (!$fp) throw new RuntimeException('Upstream unavailable');
    try {
        $meta = stream_get_meta_data($fp);
        $headers = $meta['wrapper_data'] ?? [];
        if (!preg_match('~^HTTP/\S+ 200(?: |$)~', $headers[0] ?? '')) throw new RuntimeException('Upstream rejected');
        foreach ($headers as $h) if (preg_match('/^Content-Length:\s*(\d+)/i', $h, $m) && (float)$m[1] > $limit) throw new RuntimeException('Response too large');
        $data = '';
        while (!feof($fp)) {
            $remaining = 6 - (microtime(true) - $start);
            if ($remaining <= 0) throw new RuntimeException('Upstream timeout');
            stream_set_timeout($fp, (int)$remaining, (int)(($remaining - (int)$remaining)*1000000));
            $chunk = fread($fp, min(8192, $limit + 1 - strlen($data)));
            if ($chunk === false || stream_get_meta_data($fp)['timed_out']) throw new RuntimeException('Upstream read failed');
            $data .= $chunk;
            if (strlen($data) > $limit) throw new RuntimeException('Response too large');
            if ($chunk === '' && !feof($fp)) throw new RuntimeException('Empty upstream read');
        }
        return $data;
    } finally { fclose($fp); }
}

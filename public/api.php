<?php
declare(strict_types=1);
require __DIR__.'/../src/radio.php';
require_get();
$url = configured_endpoint('ICECAST_STATUS_BASE', '/status-json.xsl');
if ($url === null) respond(['error'=>'Stream metadata not configured'], 503);
try {
    $data = parse_icecast(fetch_bounded($url), mount(), station_name());
    if ($data === null) respond(['error'=>'Stream offline or metadata unavailable'], 503);
    respond($data);
} catch (Throwable $e) { respond(['error'=>'Stream metadata unavailable'], 502); }

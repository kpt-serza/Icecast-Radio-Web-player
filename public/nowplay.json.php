<?php
declare(strict_types=1);
require __DIR__.'/../src/radio.php';
require_get();
$url = configured_endpoint('SHOUTCAST_STATUS_BASE', '/7.html');
if ($url === null) respond(['error'=>'Shoutcast metadata not configured'], 503);
try {
    $data = parse_shoutcast(fetch_bounded($url, 16384), station_name());
    if ($data === null) respond(['error'=>'Stream offline or metadata unavailable'], 503);
    respond($data);
} catch (Throwable $e) { respond(['error'=>'Stream metadata unavailable'], 502); }

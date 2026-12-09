<?php
declare(strict_types=1);
require __DIR__.'/../src/radio.php';
require_get(['term']);
$empty = ['resultCount'=>0,'results'=>[]];
if (env_value('ARTWORK_ENABLED') !== '1') respond($empty);
$term = trim($_GET['term'] ?? '');
if ($term === '' || strlen($term) > 256 || !preg_match('//u', $term) || preg_match('/[\x00-\x1f\x7f]/', $term)) respond($empty, 400);
try {
    $url = 'https://itunes.apple.com/search?' . http_build_query(['term'=>$term,'media'=>'music','limit'=>1], '', '&', PHP_QUERY_RFC3986);
    respond(parse_artwork(fetch_bounded($url, 524288)));
} catch (Throwable $e) { respond($empty, 502); }

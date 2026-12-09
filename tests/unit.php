<?php
declare(strict_types=1);
require __DIR__.'/../src/radio.php';
function check(bool $ok, string $msg): void { if (!$ok) throw new RuntimeException($msg); }
foreach (['file:///etc/passwd','ftp://example.com','https://user:pass@example.com','https://example.com?q=x','https://example.com/#x','https://example.com\\x'] as $url) check(http_url($url) === null, 'reject URL');
check(http_url('http://icecast:8000') !== null, 'trusted internal origin');
check(public_url('/radio.mp3') === '/radio.mp3', 'same origin stream');
check(public_url('https://radio.example.com/radio.mp3') !== '', 'HTTPS stream');
foreach (['//example.com/live','http://example.com/live','javascript:alert(1)','/%2fexample.com','https://user@example.com'] as $url) check(public_url($url) === '', 'reject public URL');
putenv('ICECAST_STATUS_BASE=http://icecast:8000');
check(configured_endpoint('ICECAST_STATUS_BASE','/status-json.xsl') === 'http://icecast:8000/status-json.xsl','fixed destination');
putenv('ICECAST_STATUS_BASE=http://icecast:8000/path');
check(configured_endpoint('ICECAST_STATUS_BASE','/status-json.xsl') === null,'reject path');
$s=['mount'=>'/radio.mp3','title'=>'Artist - Song &amp; Mix','listeners'=>3];
$d=parse_icecast(json_encode(['icestats'=>['source'=>$s]]), '/radio.mp3','Radio');
check($d===['currentArtist'=>'Artist','currentSong'=>'Song & Mix','listeners'=>3],'single mount');
$d=parse_icecast(json_encode(['icestats'=>['source'=>[['mount'=>'/radio.mp3.extra','title'=>'Wrong'],$s]]]), '/radio.mp3','Radio');
check($d['currentSong']==='Song & Mix','exact mount');
check(parse_icecast(json_encode(['icestats'=>['source'=>$s]]),'/other','Radio')===null,'wrong mount');
check(parse_shoutcast('<html><body>3,1,3,100,3,128,Artist - Song, Remix</body></html>','Radio')['currentSong']==='Song, Remix','commas');
check(parse_shoutcast('0,0,3,100,3,128,Offline','Radio')===null,'offline');
check(artwork_url('https://is1-ssl.mzstatic.com/image.jpg')!==null,'Apple artwork');
check(artwork_url('https://is1-ssl.mzstatic.com.evil.example/image.jpg')===null,'artwork host check');
check(artwork_url('http://is1-ssl.mzstatic.com/image.jpg')===null,'artwork HTTPS');
check(parse_artwork('{"results":[]}')===['resultCount'=>0,'results'=>[]],'no cover');
check(strlen(trim_text(str_repeat('é',300)))<=512,'bounded text');
echo "Unit checks passed\n";

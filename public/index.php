<?php
declare(strict_types=1);
require __DIR__.'/../src/radio.php';
headers_common();
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$name = station_name();
$stream = public_url(env_value('RADIO_STREAM_URL'));
$playlist = public_url(env_value('RADIO_PLAYLIST_URL'));
$metadata = env_value('RADIO_METADATA_TYPE') === 'shoutcast' ? 'nowplay.json.php' : 'api.php';
$artwork = env_value('ARTWORK_ENABLED') === '1';
?>
<!doctype html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($name) ?></title><link rel="icon" href="img/cover.svg" type="image/svg+xml"><link rel="stylesheet" href="css/style.css">
<script src="js/script.js" defer></script></head>
<body data-station="<?= h($name) ?>" data-metadata="<?= h($metadata) ?>" data-artwork="<?= $artwork ? '1' : '0' ?>">
<img id="bgCover" src="img/cover.svg" alt="" aria-hidden="true"><div class="bg-mask" aria-hidden="true"></div>
<main class="main-wrapper">
<header><p class="eyebrow">INTERNET RADIO</p><h1><?= h($name) ?></h1></header>
<div class="cover-container"><img id="cover_art" src="img/cover.svg" alt="Obal aktuální skladby" width="300" height="300"></div>
<section class="info-current-song" aria-live="polite"><h2 id="currentSong">Živé vysílání</h2><p id="currentArtist"><?= h($name) ?></p></section>
<p id="listenerCount" class="listeners"></p>
<div class="player-main"><svg id="radio-waves" viewBox="0 0 100 100" aria-hidden="true"><circle class="wave" cx="50" cy="50" r="30"/><circle class="wave" cx="50" cy="50" r="38"/><circle class="wave" cx="50" cy="50" r="46"/></svg>
<button id="playerButton" type="button" aria-label="Přehrát" <?= $stream === '' ? 'disabled' : '' ?>><span id="playIcon" aria-hidden="true">▶</span></button></div>
<p id="playerStatus" role="status"><?= $stream === '' ? 'Stream není nastaven.' : 'Připraveno k přehrávání.' ?></p>
<div class="volume-box"><label for="volume">Hlasitost</label><input type="range" id="volume" min="0" max="100" value="100"><output id="volIndicator" for="volume">100 %</output></div>
<?php if ($playlist !== ''): ?><a class="playlist-link" href="<?= h($playlist) ?>" target="_blank" rel="noopener noreferrer">Playlist</a><?php endif; ?>
<audio id="audio" <?= $stream !== '' ? 'src="'.h($stream).'"' : '' ?> preload="none"></audio>
</main></body></html>

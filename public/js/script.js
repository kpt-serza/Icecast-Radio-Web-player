'use strict';
const $ = id => document.getElementById(id);
const audio = $('audio');
const button = $('playerButton');
const fallback = 'img/cover.svg';
const station = document.body.dataset.station;
const metadataEndpoint = document.body.dataset.metadata === 'nowplay.json.php' ? 'nowplay.json.php' : 'api.php';
const artworkEnabled = document.body.dataset.artwork === '1';
let trackKey = null;
let coverRequest = null;
let metadataTimer;
let closed = false;
let requested = false;
let startupTimer;
let coverUrl = fallback;
let currentTitle = 'Živé vysílání';
let currentArtist = station;

function renderPlayback(playing, status) {
    button.setAttribute('aria-pressed', String(requested));
    button.setAttribute('aria-label', requested ? 'Zastavit' : 'Přehrát');
    $('playIcon').textContent = requested ? 'Ⅱ' : '▶';
    button.parentElement.classList.toggle('playing', playing);
    $('playerStatus').textContent = status;
    if ('mediaSession' in navigator) navigator.mediaSession.playbackState = playing ? 'playing' : (requested ? 'paused' : 'none');
}
function stop(status = 'Přehrávání zastaveno.') {
    requested = false; clearTimeout(startupTimer); audio.pause();
    // Release the live connection; restore the configured source on the next play.
    if (audio.hasAttribute('src')) { audio.removeAttribute('src'); audio.load(); }
    renderPlayback(false, status);
}
const stream = audio.getAttribute('src');
async function play() {
    if (!stream || requested) return;
    requested = true; audio.src = stream;
    renderPlayback(false, 'Připojuji ke streamu…');
    startupTimer = setTimeout(() => { if (requested) stop('Stream se nepodařilo načíst.'); }, 20000);
    try { await audio.play(); } catch { if (requested) stop('Stream nelze přehrát.'); }
}
button.addEventListener('click', () => requested ? stop() : void play());
audio.addEventListener('playing', () => { if (requested) { clearTimeout(startupTimer); renderPlayback(true, 'Právě hraje'); } });
audio.addEventListener('waiting', () => { if (requested) renderPlayback(false, 'Načítám zvuk…'); });
audio.addEventListener('stalled', () => { if (requested) renderPlayback(false, 'Čekám na data…'); });
audio.addEventListener('error', () => { if (requested) stop('Stream není dostupný.'); });
audio.addEventListener('ended', () => { if (requested) stop('Vysílání skončilo.'); });
audio.addEventListener('pause', () => { if (requested && audio.paused) stop(); });
function setVolume(value) {
    const n = Number(value); const v = Number.isFinite(n) ? Math.min(100, Math.max(0, n)) : 100;
    audio.volume = v / 100; $('volume').value = String(v); $('volIndicator').textContent = `${Math.round(v)} %`;
    try { localStorage.setItem('volume', String(v)); } catch { /* private browsing */ }
}
try { setVolume(localStorage.getItem('volume') ?? 100); } catch { setVolume(100); }
$('volume').addEventListener('input', e => setVolume(e.target.value));

function updateMedia() {
    if ('mediaSession' in navigator && 'MediaMetadata' in window) {
        navigator.mediaSession.metadata = new MediaMetadata({title: currentTitle, artist: currentArtist, album: station, artwork: [{src: new URL(coverUrl, location.href).href}]});
    }
}
function setCover(url) { coverUrl = url; $('cover_art').src = url; $('bgCover').src = url; updateMedia(); }
$('cover_art').addEventListener('error', () => { if (coverUrl !== fallback) setCover(fallback); });
$('bgCover').addEventListener('error', () => { if (coverUrl !== fallback) setCover(fallback); });
function allowedArtwork(raw) {
    if (typeof raw !== 'string') return null;
    try {
        const u = new URL(raw);
        if (u.protocol !== 'https:' || !/^is\d+(?:-ssl)?\.mzstatic\.com$/i.test(u.hostname) || u.username || u.password || u.port || u.search || u.hash) return null;
        return u.href.replace('100x100bb.jpg', '600x600bb.jpg');
    } catch { return null; }
}
async function fetchJSON(url, controller, timeout = 8000) {
    const timer = setTimeout(() => controller.abort(), timeout);
    try {
        const r = await fetch(url, {signal: controller.signal, credentials: 'same-origin', cache: 'no-store'});
        if (!r.ok) throw new Error('HTTP error');
        return await r.json();
    } finally { clearTimeout(timer); }
}
async function getCoverArt(key) {
    coverRequest?.abort(); setCover(fallback);
    if (!artworkEnabled) return;
    const request = new AbortController(); coverRequest = request;
    try {
        const term = Array.from(`${currentArtist} ${currentTitle}`).slice(0, 60).join('');
        const d = await fetchJSON(`itunes.php?${new URLSearchParams({term})}`, request);
        if (key !== trackKey || request.signal.aborted) return;
        const art = allowedArtwork(d.results?.[0]?.artworkUrl100);
        if (art) setCover(art);
    } catch { /* fallback retained */ }
}
async function poll() {
    try {
        const d = await fetchJSON(metadataEndpoint, new AbortController());
        if (closed) return;
        if (typeof d.currentSong !== 'string' || typeof d.currentArtist !== 'string') throw new Error('Invalid metadata');
        $('listenerCount').textContent = Number.isSafeInteger(d.listeners) && d.listeners >= 0 ? `Posluchači: ${d.listeners}` : '';
        const key = JSON.stringify([d.currentArtist, d.currentSong]);
        if (key !== trackKey) {
            trackKey = key; currentTitle = d.currentSong; currentArtist = d.currentArtist;
            $('currentSong').textContent = currentTitle; $('currentArtist').textContent = currentArtist;
            document.title = `${currentTitle} – ${station}`; updateMedia(); void getCoverArt(key);
        }
    } catch { if (!closed) $('listenerCount').textContent = 'Metadata nejsou dostupná.'; }
    finally { if (!closed) metadataTimer = setTimeout(poll, 8000); }
}
if ('mediaSession' in navigator) {
    for (const [action, handler] of [['play', play], ['pause', () => stop()], ['stop', () => stop()]]) {
        try { navigator.mediaSession.setActionHandler(action, handler); } catch { /* unsupported action */ }
    }
}
button.setAttribute('aria-pressed', 'false');
updateMedia(); void poll();
window.addEventListener('pagehide', () => { closed = true; clearTimeout(metadataTimer); coverRequest?.abort(); });
window.addEventListener('pageshow', event => { if (event.persisted && closed) { closed = false; void poll(); } });

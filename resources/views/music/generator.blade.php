<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="Pilih genre, pola, tempo, dan instrumen, lalu dengarkan progres chord-nya sebagai lagu MP3.">
<title>Chord Generator</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="preconnect" href="https://api.fontshare.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://api.fontshare.com/v2/css?f[]=ranade@400,500&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400&display=swap" rel="stylesheet">
<link href="{{ asset('css/generator.css') }}" rel="stylesheet">
</head>
<body>

<svg hidden aria-hidden="true">
    <symbol id="i-play" viewBox="0 0 24 24"><path fill="currentColor" d="M8 5v14l11-7z"/></symbol>
    <symbol id="i-pause" viewBox="0 0 24 24"><path fill="currentColor" d="M6 5h4v14H6zM14 5h4v14h-4z"/></symbol>
    <symbol id="i-refresh" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></symbol>
    <symbol id="i-trash" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></symbol>
    <symbol id="i-download" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></symbol>
</svg>

<header class="bar container">
    <h1 class="bar__name">Chord Generator</h1>
    <p class="bar__what">Generate progres chord dan audio MP3 otomatis.</p>
    <p class="status" id="apiBadge" role="status" data-state="wait">
        <span class="api-dot" aria-hidden="true"></span>
        <span id="apiStatus">Menghubungkan…</span>
    </p>
</header>

<main class="bench container">

    <section class="panel recipe" aria-labelledby="recipeTitle">
        <h2 id="recipeTitle">Konfigurasi lagu</h2>

        <div class="field">
            <label for="genreSelect">Genre</label>
            <span class="select">
                <select id="genreSelect" onchange="updateFamilies()">
                    @foreach($options['genres'] as $g)
                        <option value="{{ $g }}">{{ $g }}</option>
                    @endforeach
                </select>
            </span>
        </div>

        <div class="field">
            <label for="familySelect">Chord family</label>
            <span class="select"><select id="familySelect"></select></span>
        </div>

        <div class="field">
            <label for="polaSelect">Pola struktur</label>
            <span class="select">
                <select id="polaSelect">
                    @foreach($options['polas'] as $p)
                        <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
            </span>
        </div>

        <div class="field">
            <div class="field__head">
                <label for="bpmRange">Tempo</label>
                <output id="bpmVal" for="bpmRange">{{ $options['bpm_range']['default'] }} BPM</output>
            </div>
            <input type="range" id="bpmRange" class="fader"
                   min="{{ $options['bpm_range']['min'] }}"
                   max="{{ $options['bpm_range']['max'] }}"
                   value="{{ $options['bpm_range']['default'] }}"
                   oninput="document.getElementById('bpmVal').textContent = this.value + ' BPM'; updateSliderTrack(this)">
            <div class="field__ends" aria-hidden="true">
                <span>{{ $options['bpm_range']['min'] }}</span>
                <span>{{ $options['bpm_range']['max'] }}</span>
            </div>
        </div>

        <fieldset class="field">
            <legend>Instrumen</legend>
            <div class="chips">
                @foreach($options['instruments'] as $inst)
                    <label class="chip">
                        <input type="checkbox" name="instruments[]" value="{{ $inst }}"
                               {{ in_array($inst, ['Piano','Bass','Guitar']) ? 'checked' : '' }}>
                        {{ $inst }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="button" id="generateBtn" class="make" onclick="generateMusic()">
            <span class="make__well" aria-hidden="true"><span class="make__cap" id="btnIcon"></span></span>
            <span id="btnText">Generate musik</span>
        </button>
    </section>

    <section class="panel stage" aria-label="Lagu">
        <div class="stage__head">
            <div id="emptyState">
                <h2>Belum ada lagu</h2>
                <p>Pilih konfigurasi, lalu klik Generate musik.</p>
            </div>

            <div id="loadingState" role="status" hidden>
                <h2>Membuat lagu</h2>
                <p id="loadingMsg">Menyusun progres chord…</p>
            </div>

            <div class="song" id="playerCard" hidden>
                <div class="song__title">
                    <h2 id="playerMeta"></h2>
                    <p id="playerFilename"></p>
                </div>
                <dl class="facts" id="statsBar">
                    <div><dt>Chord</dt><dd id="statChords"></dd></div>
                    <div><dt>BPM</dt><dd id="statBPM"></dd></div>
                    <div><dt>Instrumen</dt><dd id="statInst"></dd></div>
                </dl>
                <button type="button" class="pill" id="downloadBtn" onclick="downloadAudio()">
                    <svg class="icon" aria-hidden="true"><use href="#i-download"/></svg>
                    <span id="downloadBtnText">Unduh</span>
                </button>
            </div>
        </div>

        <!-- Not asli dari lagu: satu kolom per chord, satu baris per nada (C3 sampai B4) -->
        <div class="roll" id="roll" data-state="empty">
            <div class="roll__keys" aria-hidden="true"><span>C4</span><span>C3</span></div>
            <div class="roll__grid" aria-hidden="true"></div>
            <div class="roll__lane roll__ruler" id="rollRuler" aria-hidden="true"></div>
            <div class="roll__lane roll__parts" id="rollParts" aria-hidden="true"></div>
            <div class="roll__lane roll__names" id="rollNames" aria-hidden="true"></div>
            <div class="roll__lane roll__notes" id="rollNotes" aria-hidden="true"></div>
            <div class="roll__over" aria-hidden="true"><div class="roll__head" id="playhead"></div></div>
            <input type="range" id="seekBar" class="seek" aria-label="Posisi lagu"
                   min="0" max="100" step="0.1" value="0"
                   oninput="onSeekInput(this)"
                   onchange="onSeekRelease(this)">
        </div>

        <div class="transport" id="transport" hidden>
            <button type="button" class="play" id="playBtn" onclick="togglePlay()" aria-label="Putar">
                <svg class="icon" aria-hidden="true"><use id="playIcon" href="#i-play"/></svg>
            </button>
            <p class="now">
                <strong id="nowChord"></strong>
                <span id="nowNotes"></span>
            </p>
            <p class="clock">
                <span id="timeCurrentLabel">0:00</span>
                <span id="timeTotalLabel">0:00</span>
            </p>
        </div>

        <audio id="audioPlayer"
               onplay="setPlaying(true)"
               onpause="setPlaying(false)"
               onended="onAudioEnd()"
               ontimeupdate="onAudioTimeUpdate()"
               onloadedmetadata="onAudioMetaLoaded()"></audio>

        <div class="sequence" id="sequenceCard" hidden>
            <div class="sequence__head">
                <h2 id="sequenceTitle">Urutan chord</h2>
                <div class="filter" role="group" aria-label="Saring bagian lagu">
                    <button type="button" class="filter-btn" aria-pressed="true" onclick="filterTable('all', this)">Semua</button>
                    <button type="button" class="filter-btn" aria-pressed="false" onclick="filterTable('verse', this)">Verse</button>
                    <button type="button" class="filter-btn" aria-pressed="false" onclick="filterTable('reff', this)">Reff</button>
                </div>
            </div>
            <div class="sequence__scroll" role="region" aria-labelledby="sequenceTitle" tabindex="0">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">No.</th>
                            <th scope="col">Seksi</th>
                            <th scope="col">Chord</th>
                            <th scope="col">Notasi</th>
                        </tr>
                    </thead>
                    <tbody id="sequenceBody"></tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="history" aria-labelledby="historyTitle">
        <div class="history__head">
            <h2 id="historyTitle">Riwayat lagu</h2>
            <button type="button" class="icon-btn" onclick="loadHistory()" aria-label="Muat ulang riwayat" title="Muat ulang riwayat">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"/></svg>
            </button>
        </div>
        <div id="historyList" tabindex="-1">
            <p class="history__empty" id="historyEmpty">Belum ada riwayat. Lagu yang kamu buat tersimpan di sini.</p>
            <ul id="historyItems"></ul>
        </div>
    </section>
</main>

<div class="toast" id="toast" role="alert"><span id="toastMsg"></span></div>

<script>
const OPTIONS       = @json($options);
const CSRF          = document.querySelector('meta[name="csrf-token"]').content;
const STATUS_URL    = '{{ route("music.api-status") }}';
const GENERATE_URL  = '{{ route("music.generate") }}';
const HISTORY_URL   = '{{ route("music.history.list") }}';
const DELETE_URL    = '{{ url("music/history") }}';
const AUDIO_BASE    = '{{ url("music/audio") }}';

const PITCHES       = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
const REDUCED       = matchMedia('(prefers-reduced-motion: reduce)');

let audioUrl         = null;
let downloadFilename = null;
let isPlaying        = false;
let seekDragging     = false;
let allSequence      = [];
let songBpm          = 100;
let nowIndex         = -1;
let historyData      = [];
let activeHistId     = null;
let toastTimer       = null;

const $ = id => document.getElementById(id);

document.addEventListener('DOMContentLoaded', () => {
    updateFamilies();
    checkApiStatus();
    setInterval(checkApiStatus, 15000);
    updateSliderTrack($('bpmRange'));
    new ResizeObserver(fitChordNames).observe($('roll'));
    loadHistory();
});

function updateSliderTrack(r) {
    r.style.setProperty('--pct', ((r.value - r.min) / (r.max - r.min)) * 100 + '%');
}

function updateFamilies() {
    const genre = $('genreSelect').value;
    const fams  = OPTIONS.families[genre] || [];
    $('familySelect').innerHTML = fams.map(f => `<option value="${f}">${f}</option>`).join('');
}

async function checkApiStatus() {
    let online = false;
    try {
        const r = await fetch(STATUS_URL, { signal: AbortSignal.timeout(5000) });
        online = (await r.json()).online;
    } catch {}
    const text = online ? 'API online' : 'API offline';
    $('apiBadge').dataset.state = online ? 'on' : 'off';
    if ($('apiStatus').textContent !== text) $('apiStatus').textContent = text;
}

async function generateMusic() {
    const instruments = [...document.querySelectorAll('input[name="instruments[]"]:checked')].map(i => i.value);
    if (instruments.length === 0) { showToast('Pilih minimal satu instrumen.'); return; }

    const payload = {
        genre:       $('genreSelect').value,
        family:      $('familySelect').value,
        pola:        $('polaSelect').value,
        instruments: instruments,
        bpm:         parseInt($('bpmRange').value),
    };

    $('toast').classList.remove('is-open');
    $('audioPlayer').pause();
    setLoading(true);
    // Di HP panel lagu ada di bawah formulir
    $('roll').scrollIntoView({ block: 'nearest', behavior: REDUCED.matches ? 'auto' : 'smooth' });
    const msgs = ['Menyusun progres chord…', 'Merender MIDI…', 'Mengekspor MP3…', 'Hampir selesai…'];
    let mi = 0;
    $('loadingMsg').textContent = msgs[0];
    const mi2 = setInterval(() => { $('loadingMsg').textContent = msgs[(++mi) % msgs.length]; }, 2000);

    try {
        const res    = await fetch(GENERATE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(payload),
        });
        const result = await res.json();

        if (result.success) {
            showResult(result.data, payload);
            await loadHistory();
        } else {
            showToast(result.message || 'Generate gagal.');
        }
    } catch {
        showToast('Tidak dapat terhubung ke server. Cek koneksi.');
    } finally {
        clearInterval(mi2);
        setLoading(false);
    }
}

// Gagal generate: kembali ke lagu sebelumnya, atau ke keadaan kosong bila belum ada
function setLoading(on) {
    $('generateBtn').disabled = on;
    $('generateBtn').setAttribute('aria-busy', on);
    $('btnText').textContent = on ? 'Memproses…' : 'Generate musik';
    setStage(on ? 'loading' : audioUrl ? 'result' : 'empty');
}

function setStage(state) {
    $('emptyState').hidden   = state !== 'empty';
    $('loadingState').hidden = state !== 'loading';
    for (const id of ['playerCard', 'transport', 'sequenceCard']) $(id).hidden = state !== 'result';
    $('roll').dataset.state = state;
    if (state === 'result') fitChordNames();
}

function showResult(data, payload) {
    activeHistId = data.history_id ?? null;
    showSong({ ...payload, sequence: data.sequence, total_chords: data.total_chords, filename: data.filename }, data.mp3_url);
}

function showSong(song, url) {
    songBpm = song.bpm;
    $('playerMeta').textContent     = `${song.genre}, ${song.family}, ${song.pola}`;
    $('playerFilename').textContent = song.filename;
    $('statChords').textContent     = song.total_chords || song.sequence.length;
    $('statBPM').textContent        = song.bpm;
    $('statInst').textContent       = song.instruments.length;
    renderTable(song.sequence);
    drawRoll();
    loadAudioSrc(url, song.filename);
    setStage('result');
}

/* ---------- Piano roll ---------- */

const partOf    = seksi => seksi.toLowerCase().includes('reff') ? 'reff' : 'verse';
// G_Maj dan Em_Cl adalah kunci internal di API; nama chord-nya G dan Em
const chordName = akor => akor.replace(/_(Maj|Cl)$/, '');
const noteRow   = note => 72 - (12 * (Number(note.slice(-1)) + 1) + PITCHES.indexOf(note.slice(0, -1)));

// Bagian lagu berurutan, dua repetisi digabung: [{ name: 'Verse 1', part: 'verse', length: 8 }, …]
function songParts(sequence) {
    const parts = [];
    for (const { seksi } of sequence) {
        const name = seksi.replace(/ \(Rep \d+\)$/, '');
        if (parts.at(-1)?.name === name) parts.at(-1).length++;
        else parts.push({ name, part: partOf(seksi), length: 1 });
    }
    return parts;
}

function drawRoll() {
    $('roll').style.setProperty('--n', allSequence.length);
    $('rollRuler').innerHTML = allSequence.map((_, i) => i % 4 ? '' : `<span style="--i:${i + 1}">${i + 1}</span>`).join('');
    $('rollParts').innerHTML = songParts(allSequence).map(p =>
        `<span data-part="${p.part}" style="grid-column:span ${p.length}">${p.name}</span>`).join('');
    $('rollNames').innerHTML = allSequence.map((c, i) => `<span data-i="${i}"><b>${chordName(c.akor)}</b></span>`).join('');
    $('rollNotes').innerHTML = allSequence.map((c, i) => c.notes.map(n =>
        `<i data-i="${i}" data-part="${partOf(c.seksi)}" style="--i:${i + 1};--r:${noteRow(n)}"></i>`).join('')).join('');
}

// Nama chord ditulis sebaris, dua baris selang-seling, atau tidak sama sekali, menurut lebar kolomnya
function fitChordNames() {
    const names = [...$('rollNames').querySelectorAll('b')];
    if (!names.length) return;
    const column = $('rollNames').clientWidth / names.length;
    const need   = Math.max(...names.map(b => b.offsetWidth)) + 4;
    $('rollNames').dataset.fit = need <= column ? 'row' : need <= column * 2 ? 'stagger' : 'none';
}

function setNow(index) {
    if (index === nowIndex) return;
    nowIndex = index;
    document.querySelectorAll('[data-i].is-now').forEach(el => el.classList.remove('is-now'));
    document.querySelectorAll(`[data-i="${index}"]`).forEach(el => el.classList.add('is-now'));
    const chord = allSequence[index];
    $('nowChord').textContent = chord ? chordName(chord.akor) : '';
    $('nowNotes').textContent = chord ? `${chord.seksi}: ${chord.notes.join(', ')}` : '';
}

/* ---------- Pemutar ---------- */

function loadAudioSrc(url, filename) {
    const audio = $('audioPlayer');
    audio.pause();
    setPlaying(false);

    audioUrl         = url;
    downloadFilename = filename;
    nowIndex         = -1;
    $('timeTotalLabel').textContent = '0:00';
    showPosition(0);

    audio.src = url;
    audio.load();
}

function togglePlay() {
    const audio = $('audioPlayer');
    if (!audioUrl) return;
    if (audio.paused) audio.play().catch(err => showToast('Tidak dapat memutar audio: ' + err.message));
    else audio.pause();
}

function setPlaying(on) {
    isPlaying = on;
    $('playIcon').setAttribute('href', on ? '#i-pause' : '#i-play');
    $('playBtn').setAttribute('aria-label', on ? 'Jeda' : 'Putar');
    syncHistPlayBtn(activeHistId, on);
    if (on && !REDUCED.matches) followAudio();
}

// timeupdate hanya sekitar 4 kali per detik; ini membuat garis putar bergerak mulus
function followAudio() {
    if (!isPlaying) return;
    onAudioTimeUpdate();
    requestAnimationFrame(followAudio);
}

function showPosition(seconds) {
    const dur = $('audioPlayer').duration;
    const pct = dur > 0 && isFinite(dur) ? (seconds / dur) * 100 : 0;
    $('seekBar').style.setProperty('--pct', pct + '%');
    $('seekBar').setAttribute('aria-valuetext', formatTime(seconds));
    $('playhead').style.transform = `translateX(${pct}%)`;
    $('timeCurrentLabel').textContent = formatTime(seconds);
    // Satu chord = 4 ketuk
    setNow(Math.min(Math.floor(seconds / (240 / songBpm)), allSequence.length - 1));
}

function onAudioEnd() {
    $('audioPlayer').currentTime = 0;
    $('seekBar').value = 0;
    showPosition(0);
}

function onAudioMetaLoaded() {
    const dur = $('audioPlayer').duration;
    if (!(dur > 0) || !isFinite(dur)) return;
    $('timeTotalLabel').textContent = formatTime(dur);
    // Ekor gema membuat file sedikit lebih panjang dari chord terakhir
    const song = allSequence.length * 240 / songBpm;
    $('roll').style.setProperty('--fill', Math.min(100, song / dur * 100) + '%');
}

function onAudioTimeUpdate() {
    const audio = $('audioPlayer');
    if (seekDragging || !(audio.duration > 0)) return;
    $('seekBar').value = (audio.currentTime / audio.duration) * 100;
    showPosition(audio.currentTime);
}

function onSeekInput(input) {
    seekDragging = true;
    const dur = $('audioPlayer').duration;
    if (dur > 0) showPosition((parseFloat(input.value) / 100) * dur);
}

function onSeekRelease(input) {
    seekDragging = false;
    const audio = $('audioPlayer');
    if (audio.duration > 0 && isFinite(audio.duration)) {
        audio.currentTime = (parseFloat(input.value) / 100) * audio.duration;
    }
}

function formatTime(secs) {
    if (isNaN(secs) || !isFinite(secs)) return '0:00';
    return `${Math.floor(secs / 60)}:${Math.floor(secs % 60).toString().padStart(2, '0')}`;
}

async function downloadAudio() {
    if (!audioUrl || !downloadFilename) return;
    $('downloadBtn').disabled = true;
    $('downloadBtnText').textContent = 'Mengunduh…';

    try {
        const resp  = await fetch(audioUrl + '?dl=1');
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        const objUrl = URL.createObjectURL(await resp.blob());
        const a      = document.createElement('a');
        a.href       = objUrl;
        a.download   = downloadFilename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(objUrl);
    } catch (err) {
        showToast('Gagal mengunduh: ' + err.message);
    } finally {
        $('downloadBtn').disabled = false;
        $('downloadBtnText').textContent = 'Unduh';
    }
}

/* ---------- Tabel urutan ---------- */

function renderTable(seq) {
    allSequence = seq;
    filterTable('all', document.querySelector('.filter-btn'));
}

function filterTable(type, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.setAttribute('aria-pressed', b === btn));
    $('sequenceBody').innerHTML = allSequence.map((item, i) =>
        type !== 'all' && partOf(item.seksi) !== type ? '' : `
        <tr data-i="${i}" class="${i === nowIndex ? 'is-now' : ''}">
            <td>${i + 1}</td>
            <td>${item.seksi}</td>
            <td><span class="chord" data-part="${partOf(item.seksi)}">${chordName(item.akor)}</span></td>
            <td>${item.notes.join(', ')}</td>
        </tr>`).join('');
}

/* ---------- Riwayat ---------- */

async function loadHistory() {
    try {
        const res   = await fetch(HISTORY_URL);
        const data  = await res.json();
        historyData = data.histories || [];
        renderHistoryList();
    } catch (e) { console.warn('Load history failed', e); }
}

function renderHistoryList() {
    const items = $('historyItems');
    items.innerHTML = '';
    $('historyEmpty').hidden = historyData.length > 0;

    historyData.forEach(h => {
        const li = document.createElement('li');
        li.className = 'hist-item';
        li.innerHTML = `
            <button type="button" class="hist-item__open" ${h.id === activeHistId ? 'aria-current="true"' : ''}>
                <span class="hist-item__name">${h.genre}, ${h.family}</span>
                <span class="hist-item__meta">${h.pola}, ${h.bpm} BPM</span>
                <span class="hist-item__meta">${h.created_at}</span>
            </button>
            ${h.filename ? `
            <button type="button" class="icon-btn" id="histPlayBtn-${h.id}"
                    onclick="event.stopPropagation(); historyTogglePlay(${h.id})">
                <svg class="icon" aria-hidden="true"><use href="#i-play"/></svg>
            </button>` : ''}
            <button type="button" class="icon-btn" aria-label="Hapus riwayat" title="Hapus riwayat"
                    onclick="event.stopPropagation();deleteHistoryItem(${h.id})">
                <svg class="icon" aria-hidden="true"><use href="#i-trash"/></svg>
            </button>
            <span class="hist-item__form" aria-hidden="true">${songParts(h.sequence).map(p =>
                `<i data-part="${p.part}" style="flex-grow:${p.length}"></i>`).join('')}</span>`;
        li.addEventListener('click', () => loadHistoryResult(h));
        items.appendChild(li);
        syncHistPlayBtn(h.id, h.id === activeHistId && isPlaying);
    });
}

function historyTogglePlay(histId) {
    const h = historyData.find(x => x.id === histId);
    if (!h || !h.filename) return;
    if (activeHistId === histId) togglePlay();
    else loadHistoryResult(h, true);
}

function loadHistoryResult(h, autoPlay = false) {
    if (h.id !== activeHistId) {
        syncHistPlayBtn(activeHistId, false);
        activeHistId = h.id;
        showSong(h, `${AUDIO_BASE}/${h.filename}`);
        document.querySelectorAll('.hist-item__open').forEach((b, i) =>
            b.toggleAttribute('aria-current', historyData[i].id === h.id));
    }
    if (autoPlay) togglePlay();
}

function syncHistPlayBtn(histId, playing) {
    const btn = $(`histPlayBtn-${histId}`);
    if (!btn) return;
    btn.querySelector('use').setAttribute('href', playing ? '#i-pause' : '#i-play');
    btn.title = playing ? 'Jeda' : 'Putar';
    btn.setAttribute('aria-label', btn.title);
}

async function deleteHistoryItem(id) {
    if (!confirm('Hapus riwayat ini?')) return;
    try {
        const res = await fetch(`${DELETE_URL}/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json' }
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        if (activeHistId === id) {
            $('audioPlayer').pause();
            audioUrl     = null;
            activeHistId = null;
            setStage('empty');
        }
        historyData = historyData.filter(h => h.id !== id);
        renderHistoryList();
        $('historyList').focus();
    } catch { showToast('Gagal menghapus riwayat.'); }
}

function showToast(msg) {
    $('toastMsg').textContent = msg;
    $('toast').classList.add('is-open');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => $('toast').classList.remove('is-open'), 6000);
}
</script>
</body>
</html>

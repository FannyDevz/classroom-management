// Halaman ujian siswa: kamera wajib, fullscreen, deteksi pelanggaran, foto otomatis.
import "./tour";
const app = document.getElementById('exam-app');
const $ = (id) => document.getElementById(id);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
// Teks UI dari Blade (window.I18N, sesuai bahasa aktif); placeholder {nama}.
// Detail log pengawasan sengaja tetap bahasa Indonesia: jadi kunci terjemahan saat ditampilkan ke guru.
const I18N = window.I18N || {};
const t = (k, r = {}) => String(I18N[k] ?? k).replace(/\{(\w+)\}/g, (m, n) => (n in r ? r[n] : m));
const URLS = { start: app.dataset.start, answer: app.dataset.answer, event: app.dataset.event, submit: app.dataset.submit };

const S = {
    stream: null,
    started: false,
    finished: false,
    max: Number(app.dataset.max),
    violations: 0,
    retryQueue: [],
    unsaved: {},
    retryTimer: null,
    retrying: false,
    remaining: 0,
    deadline: 0,
    questions: [],
    answers: {},
    lastViolationAt: 0,
    devtoolsOpen: false,
    timers: [],
    pendingSaves: 0,
};

// ---------------------------------------------------------------- util

async function post(url, body) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body || {}),
        credentials: 'same-origin',
    });
    let data = {};
    try { data = await res.json(); } catch { /* kosong */ }
    if (!res.ok) throw Object.assign(new Error(data.message || t('failed_status', { status: res.status })), { status: res.status });
    return data;
}

const show = (el) => el.classList.remove('hidden');
const hide = (el) => el.classList.add('hidden');
const isFullscreen = () => !!(document.fullscreenElement || document.webkitFullscreenElement);
const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// ---------------------------------------------------------------- kamera

async function startCamera() {
    const errEl = $('cam-error');
    hide(errEl);
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: 'user' }, audio: false });
        S.stream = stream;
        $('preview').srcObject = stream;
        $('cam-mini').srcObject = stream;
        hide($('cam-placeholder'));
        stream.getVideoTracks().forEach((t) => {
            t.addEventListener('ended', onCameraLost);
            t.addEventListener('mute', () => setTimeout(() => { if (t.muted) onCameraLost(); }, 3000));
        });
        $('btn-camera').textContent = t('camera_on');
        $('btn-camera').classList.add('!border-[#b7eb8f]', '!text-[#389e0d]', '!bg-success-bg');
        $('btn-camera').disabled = true;
        refreshStartButton();
        return true;
    } catch (e) {
        errEl.textContent = t('camera_error', { reason: e.name === 'NotAllowedError' ? t('camera_denied') : (e.message || e.name) });
        show(errEl);
        return false;
    }
}

function cameraAlive() {
    return !!S.stream && S.stream.getVideoTracks().some((t) => t.readyState === 'live' && t.enabled);
}

function snapshot() {
    const video = $('preview');
    if (!cameraAlive() || !video.videoWidth) return null;
    const canvas = $('snap-canvas');
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    // stempel waktu di foto
    ctx.fillStyle = 'rgba(0,0,0,.55)';
    ctx.fillRect(0, canvas.height - 22, canvas.width, 22);
    ctx.fillStyle = '#fff';
    ctx.font = '13px sans-serif';
    ctx.fillText(new Date().toLocaleString(document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID'), 8, canvas.height - 7);
    // WebP bila didukung browser (server tetap mengonversi ke WebP)
    const webp = canvas.toDataURL('image/webp', 0.7);
    return webp.startsWith('data:image/webp') ? webp : canvas.toDataURL('image/jpeg', 0.75);
}

function onCameraLost() {
    if (!S.started || S.finished || cameraAlive()) return;
    S.stream = null;
    show($('ov-camera'));
    violation('kamera_mati', 'Kamera terputus / dimatikan');
}

// ---------------------------------------------------------------- fullscreen

async function enterFullscreen() {
    const el = document.documentElement;
    if (!isFullscreen()) {
        if (el.requestFullscreen) await el.requestFullscreen({ navigationUI: 'hide' });
        else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        else throw new Error(t('fs_unsupported'));
    }
    // Chrome/Edge: kunci keyboard saat fullscreen -> Esc harus ditahan, Ctrl+T/W/N bisa diblokir
    try { await navigator.keyboard?.lock?.(); } catch { /* tidak didukung */ }
}

// ---------------------------------------------------------------- mulai

function refreshStartButton() {
    const btn = $('btn-start');
    if (btn) btn.disabled = !(cameraAlive() && $('agree').checked);
}

async function begin() {
    const errEl = $('start-error');
    hide(errEl);
    if (!cameraAlive()) { errEl.textContent = t('camera_first'); show(errEl); return; }
    try {
        await enterFullscreen();
    } catch (e) {
        errEl.textContent = e.message || t('fs_failed');
        show(errEl);
        return;
    }
    $('btn-start').disabled = true;
    try {
        const data = await post(URLS.start, { image: snapshot() });
        if (data.finished) return finish(data);
        S.questions = data.questions;
        S.answers = data.answers || {};
        S.violations = data.violations;
        S.max = data.max;
        S.deadline = Date.now() + data.remaining * 1000;
        hide($('consent'));
        show($('exam'));
        renderQuestions();
        updateViolations();
        S.started = true;
        armMonitors(data.snapshot_interval);
        if (S.violations > 0) warn('muat_ulang', S.violations);
    } catch (e) {
        errEl.textContent = e.message;
        show(errEl);
        $('btn-start').disabled = false;
        exitFullscreenQuietly();
    }
}

// ---------------------------------------------------------------- soal

function renderQuestions() {
    const wrap = $('questions');
    const nav = $('qnav');
    wrap.innerHTML = '';
    nav.innerHTML = '';
    S.questions.forEach((q, i) => {
        const card = document.createElement('div');
        card.className = 'card';
        card.id = 'q-' + q.id;
        card.style.scrollMarginTop = '76px';
        let body = `<div class="mb-4 flex items-start gap-3"><span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-xs font-semibold text-primary-500">${i + 1}</span><p class="flex-1 whitespace-pre-line">${escapeHtml(q.text)}</p><span class="chip chip-default">${escapeHtml(t('points', { n: q.points }))}</span></div>`;
        const ans = S.answers[q.id];
        if (q.type === 'pg') {
            // opsi sudah diacak server; value = indeks asli, huruf = posisi tampil
            body += '<div class="space-y-2">' + q.options.map((opt, pos) => `
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line px-3 py-2.5 transition hover:border-primary-300 has-checked:border-primary-500 has-checked:bg-primary-50">
                    <input type="radio" name="q${q.id}" value="${opt.value}" class="sr-only peer" ${String(ans) === String(opt.value) ? 'checked' : ''}>
                    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#f5f5f5] text-xs font-semibold text-[#595959] peer-checked:bg-primary-500 peer-checked:text-white">${String.fromCharCode(65 + pos)}</span>
                    <span>${escapeHtml(opt.text)}</span>
                </label>`).join('') + '</div>';
        } else {
            body += `<textarea rows="6" class="input select-text" data-q="${q.id}" placeholder="${escapeHtml(t('answer_placeholder'))}">${escapeHtml(ans ?? '')}</textarea>`;
        }
        card.innerHTML = body;
        wrap.appendChild(card);

        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = i + 1;
        b.dataset.q = q.id;
        b.className = 'qnav-btn min-w-9 shrink-0 md:min-w-0';
        b.onclick = () => card.scrollIntoView({ behavior: 'smooth', block: window.innerWidth < 768 ? 'start' : 'center' });
        nav.appendChild(b);
    });

    wrap.querySelectorAll('input[type=radio]').forEach((r) => r.addEventListener('change', () => saveAnswer(Number(r.name.slice(1)), r.value)));
    wrap.querySelectorAll('textarea[data-q]').forEach((t) => {
        let h;
        t.addEventListener('input', () => { clearTimeout(h); h = setTimeout(() => saveAnswer(Number(t.dataset.q), t.value), 700); });
        t.addEventListener('blur', () => { clearTimeout(h); saveAnswer(Number(t.dataset.q), t.value); });
    });
    refreshNav();
}

function refreshNav() {
    let n = 0;
    document.querySelectorAll('#qnav button').forEach((b) => {
        const v = S.answers[b.dataset.q];
        const done = v !== undefined && v !== null && v !== '';
        b.classList.toggle('answered', done);
        b.classList.toggle('unsaved', done && b.dataset.q in S.unsaved);
        if (done) n++;
    });
    $('answered-count').textContent = `${n}/${S.questions.length}`;
    $('answered-mobile').textContent = t('answered_n', { n: `${n}/${S.questions.length}` });
}

async function saveAnswer(qid, value) {
    if (S.finished) return;
    if (S.answers[qid] === value && !(qid in S.unsaved)) return;
    S.answers[qid] = value; // tampilan mengikuti pilihan siswa; penyimpanan diulang sampai berhasil
    S.unsaved[qid] = value;
    refreshNav();
    S.pendingSaves++;
    $('save-status').textContent = t('saving');
    try {
        const data = await post(URLS.answer, { question_id: qid, value });
        if (data.finished) return finish(data);
        if (S.unsaved[qid] === value) delete S.unsaved[qid]; // belum diganti jawaban lain selama request
        $('save-status').textContent = Object.keys(S.unsaved).length ? t('save_retrying') : t('saved_at', { time: data.saved_at });
    } catch (e) {
        $('save-status').textContent = t('save_retrying');
        scheduleRetry();
    } finally {
        S.pendingSaves--;
        refreshNav();
    }
}

function scheduleRetry() {
    if (S.retryTimer) return;
    S.retryTimer = setTimeout(() => {
        S.retryTimer = null;
        Object.entries(S.unsaved).forEach(([qid, v]) => { delete S.answers[qid]; saveAnswer(Number(qid), v); });
    }, 3000);
}

// ---------------------------------------------------------------- pengawasan

function armMonitors(intervalSec) {
    // Foto berkala
    S.timers.push(setInterval(() => {
        if (!S.finished) logEvent('berkala');
    }, Math.max(10, intervalSec) * 1000));

    // Timer
    const tick = () => {
        const left = Math.max(0, Math.round((S.deadline - Date.now()) / 1000));
        const h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
        $('timer').textContent = (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        $('timer').classList.toggle('!text-error', left <= 60);
        if (left === 0 && !S.finished) submit(true);
    };
    tick();
    S.timers.push(setInterval(tick, 1000));

    // Deteksi DevTools (inspect element)
    S.timers.push(setInterval(checkDevtools, 1500));

    // Deteksi wajah tertutup / tidak terlihat / lebih dari satu
    if (app.dataset.face && app.dataset.face !== 'off') armFaceWatch(app.dataset.face);
}

async function armFaceWatch(mode) {
    try {
        const { startFaceWatch } = await import('./face');
        S.stopFace = await startFaceWatch({
            video: $('preview'),
            isActive: () => S.started && !S.finished && cameraAlive(),
            onStatus: (state) => $('face-alert').classList.toggle('hidden', state === 'ok'),
            onIncident: (type, faces) => {
                const detail = type === 'wajah_hilang' ? 'Wajah tertutup / tidak terlihat kamera' : `Terdeteksi ${faces} wajah`;
                if (mode === 'pelanggaran') violation(type, detail);
                else logEvent(type, detail);
            },
        });
    } catch (e) {
        console.warn('Deteksi wajah tidak tersedia:', e);
    }
}

function checkDevtools() {
    if (S.finished) return;
    // 1) DevTools menempel memperkecil viewport (di fullscreen selisihnya ~0)
    // dibandingkan dengan selisih awal agar zoom browser ≠ 100% tidak dianggap DevTools
    const dw = window.outerWidth - window.innerWidth, dh = window.outerHeight - window.innerHeight;
    S.baseline ??= { dw, dh };
    const bySize = dw - S.baseline.dw > 160 || dh - S.baseline.dh > 160;
    // 2) Statement debugger hanya berhenti bila DevTools terbuka
    const t0 = performance.now();
    // eslint-disable-next-line no-new-func
    new Function('debugger')();
    const byPause = performance.now() - t0 > 100;
    const open = bySize || byPause;
    if (open && !S.devtoolsOpen) violation('inspect', bySize ? 'Ukuran jendela berubah (DevTools)' : 'Debugger terdeteksi');
    S.devtoolsOpen = open;
}

function violation(type, detail) {
    if (!S.started || S.finished) return;
    const now = Date.now();
    // Alt+Tab memicu blur + visibility + fullscreen sekaligus → hitung satu
    if (now - S.lastViolationAt < 2500) {
        logEvent(type, detail); // tetap dicatat (tanpa menambah hitungan di server karena debounce)
        return;
    }
    S.lastViolationAt = now;
    sendViolation({ type, detail, image: snapshot() });
}

// Kirim pelanggaran; kalau gagal (koneksi putus), hitung sementara di browser & kirim ulang nanti.
function sendViolation(payload, isRetry = false) {
    return post(URLS.event, payload)
        .then((data) => {
            if (data.finished) return finish(data, 'pelanggaran');
            S.violations = Math.max(data.violations, S.violations - S.retryQueue.length);
            updateViolations();
            $('warn-net').classList.add('hidden');
            if (!isRetry && data.counted !== false) warn(payload.type, S.violations);
        })
        .catch((e) => {
            if (isRetry) throw e;
            S.retryQueue.push(payload);
            S.violations = Math.min(S.max, S.violations + 1);
            updateViolations();
            warn(payload.type, S.violations);
            const lost = [401, 403, 404, 419].includes(e.status);
            $('warn-net').textContent = lost ? t('net_session') : t('net_offline');
            $('warn-net').classList.remove('hidden');
        });
}

// kirim ulang antrean satu per satu (server menghitung masing-masing karena berjarak > 3 detik)
setInterval(() => {
    if (!S.started || S.finished || !S.retryQueue.length || S.retrying) return;
    S.retrying = true;
    const item = S.retryQueue[0];
    sendViolation({ ...item, detail: (item.detail || '') + ' (dikirim ulang)' }, true)
        .then(() => { S.retryQueue.shift(); })
        .catch(() => {})
        .finally(() => { S.retrying = false; });
}, 4000);

function logEvent(type, detail, withPhoto = true) {
    if (!S.started || S.finished) return;
    post(URLS.event, { type, detail, image: withPhoto ? snapshot() : null })
        .then((data) => { if (data.finished) finish(data); else if (data.violations !== undefined) { S.violations = data.violations; updateViolations(); } })
        .catch(() => {});
}

const REASON_TEXT = {
    wajah_hilang: t('reason_wajah_hilang'),
    wajah_ganda: t('reason_wajah_ganda'),
    keluar_fullscreen: t('reason_keluar_fullscreen'),
    pindah_tab: t('reason_pindah_tab'),
    inspect: t('reason_inspect'),
    kamera_mati: t('reason_kamera_mati'),
    muat_ulang: t('reason_muat_ulang'),
};

function warn(type, count) {
    const left = S.max - count;
    $('warn-title').textContent = t('warn_title', { count, max: S.max });
    $('warn-text').innerHTML = escapeHtml(REASON_TEXT[type] || t('reason_default')) + '<br><b class="text-[#cf1322]">' +
        escapeHtml(left <= 1 ? t('warn_last') : left === 2 ? t('warn_left_one') : t('warn_left', { n: left - 1 })) + '</b>';
    show($('ov-warning'));
}

function updateViolations() {
    const el = $('viol-count');
    el.textContent = `${S.violations}/${S.max}`;
    el.classList.toggle('text-error', S.violations > 0);
}

// ---------------------------------------------------------------- kumpul / selesai

function openConfirm() {
    const empty = S.questions.filter((q) => { const v = S.answers[q.id]; return v === undefined || v === null || v === ''; }).length;
    $('confirm-text').textContent = empty ? t('confirm_empty', { n: empty }) : t('confirm_all');
    show($('ov-confirm'));
}

async function submit(auto = false) {
    if (S.finished) return;
    // simpan esai yang masih di-debounce
    document.querySelectorAll('textarea[data-q]').forEach((t) => { if (S.answers[t.dataset.q] !== t.value) saveAnswer(Number(t.dataset.q), t.value); });
    for (let i = 0; i < 20 && S.pendingSaves > 0; i++) await new Promise((r) => setTimeout(r, 150));
    try {
        const data = await post(URLS.submit, {});
        finish(data, auto ? 'waktu_habis' : 'manual');
    } catch (e) {
        alert(t('submit_failed', { error: e.message }));
    }
}

function finish(data, reason) {
    if (S.finished && !data) return;
    S.finished = true;
    S.timers.forEach(clearInterval);
    S.stopFace?.();
    ['ov-warning', 'ov-camera', 'ov-confirm'].forEach((id) => hide($(id)));
    const r = data.reason || reason;
    if (r === 'pelanggaran') {
        $('fin-title').textContent = t('fin_auto_title');
        $('fin-text').textContent = t('fin_auto_text', { n: S.max });
    } else if (r === 'waktu_habis') {
        $('fin-title').textContent = t('fin_time_title');
        $('fin-text').textContent = t('fin_time_text');
    }
    show($('ov-finished'));
    S.stream?.getTracks().forEach((t) => t.stop());
    exitFullscreenQuietly();
    setTimeout(() => { window.location.href = data.redirect; }, 2500);
}

function exitFullscreenQuietly() {
    try { navigator.keyboard?.unlock?.(); } catch { /* */ }
    if (isFullscreen()) (document.exitFullscreen || document.webkitExitFullscreen).call(document).catch?.(() => {});
}

// ---------------------------------------------------------------- event browser

document.addEventListener('fullscreenchange', () => {
    if (!S.started || S.finished) return;
    if (!isFullscreen()) violation('keluar_fullscreen', 'Keluar dari mode layar penuh');
    else hide($('ov-warning'));
});
document.addEventListener('webkitfullscreenchange', () => document.dispatchEvent(new Event('fullscreenchange')));

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') violation('pindah_tab', 'Tab disembunyikan / pindah tab');
});
window.addEventListener('blur', () => {
    // fokus pindah ke jendela/aplikasi lain
    setTimeout(() => { if (!document.hasFocus()) violation('pindah_tab', 'Jendela kehilangan fokus'); }, 300);
});

document.addEventListener('contextmenu', (e) => {
    e.preventDefault();
    if (S.started && !S.finished) logEvent('klik_kanan', 'Klik kanan diblokir', false);
});

['copy', 'cut', 'paste', 'dragstart', 'drop'].forEach((ev) => document.addEventListener(ev, (e) => {
    if (S.started && !S.finished) e.preventDefault();
}));

document.addEventListener('keydown', (e) => {
    const k = e.key.toLowerCase();
    const mod = e.ctrlKey || e.metaKey;
    const devtoolsCombo = k === 'f12'
        || (mod && e.shiftKey && ['i', 'j', 'c', 'k'].includes(k))
        || (e.metaKey && e.altKey && ['i', 'j', 'c', 'u'].includes(k))
        || (mod && k === 'u');
    if (devtoolsCombo) {
        e.preventDefault();
        e.stopPropagation();
        if (S.started && !S.finished) logEvent('shortcut', 'Mencoba membuka inspect: ' + [e.ctrlKey && 'Ctrl', e.metaKey && 'Cmd', e.altKey && 'Alt', e.shiftKey && 'Shift', e.key].filter(Boolean).join('+'));
        return;
    }
    if (!S.started || S.finished) return;
    // Tab baru/jendela baru/tutup/cetak/simpan/cari/muat ulang. Ctrl+T/N/W hanya bisa dicegah bila Keyboard Lock aktif (Chrome/Edge fullscreen).
    const blocked = (mod && ['t', 'n', 'w', 'p', 's', 'o', 'f', 'g', 'r', 'h', 'j', 'l', 'd', 'a', 'c', 'v', 'x'].includes(k))
        || k === 'f5' || k === 'f11' || (e.altKey && ['arrowleft', 'arrowright', 'home', 'tab'].includes(k))
        || k === 'printscreen';
    if (blocked) {
        const inTextarea = e.target.tagName === 'TEXTAREA';
        // izinkan Ctrl+A di textarea untuk mengedit
        if (inTextarea && mod && k === 'a') return;
        e.preventDefault();
        e.stopPropagation();
        if (['t', 'n', 'w', 'r', 'l'].includes(k) || k === 'f5') logEvent('shortcut', 'Shortcut diblokir: ' + e.key, false);
    }
}, true);

window.addEventListener('beforeunload', (e) => {
    if (S.started && !S.finished) { e.preventDefault(); e.returnValue = ''; }
});

// ---------------------------------------------------------------- tombol

$('btn-camera').addEventListener('click', startCamera);
if (!(document.fullscreenEnabled || document.webkitFullscreenEnabled)) {
    $('fs-unsupported').classList.remove('hidden');
    $('btn-start')?.remove();
}
$('agree').addEventListener('change', refreshStartButton);
$('btn-start')?.addEventListener('click', begin);
$('btn-resume').addEventListener('click', async () => {
    try { await enterFullscreen(); hide($('ov-warning')); } catch (e) { alert(e.message); }
});
$('btn-cam-again').addEventListener('click', async () => {
    if (await startCamera()) {
        hide($('ov-camera'));
        logEvent('berkala', 'Kamera dinyalakan kembali');
        if (!isFullscreen()) show($('ov-warning'));
    }
});
$('btn-submit').addEventListener('click', openConfirm);
$('btn-confirm-no').addEventListener('click', () => hide($('ov-confirm')));
$('btn-confirm-yes').addEventListener('click', () => { hide($('ov-confirm')); submit(false); });

// Tur bantuan: tombol [data-tour-start] menyorot setiap elemen ber-[data-tour] di halaman satu per satu.
// Markup: data-tour="Judul" data-tour-text="Penjelasan" data-tour-step="10" (urutan, opsional).
const T = (k) => document.querySelector('[data-tour-start]')?.dataset['tour' + k] || '';
let steps = [], idx = 0, ui = null, raf = 0;

function visible(el) {
    const r = el.getBoundingClientRect();
    if (!r.width || !r.height) return false;
    if (r.right <= 0 || r.left >= innerWidth) return false; // mis. sidebar tertutup di HP
    const cs = getComputedStyle(el);
    return cs.visibility !== 'hidden' && !el.closest('dialog:not([open]), .hidden');
}

function collect() {
    return [...document.querySelectorAll('[data-tour]')]
        .map((el, i) => ({ el, i, o: Number(el.dataset.tourStep ?? 500) }))
        .filter((s) => visible(s.el))
        .sort((a, b) => a.o - b.o || a.i - b.i)
        .map((s) => s.el);
}

function build() {
    ui = document.createElement('div');
    ui.className = 'tour-root';
    ui.innerHTML = `
        <div class="tour-shade"></div>
        <div class="tour-ring"></div>
        <div class="tour-pop" role="dialog" aria-live="polite">
            <div class="tour-arrow"></div>
            <div class="flex items-start justify-between gap-3">
                <span class="tour-count"></span>
                <button type="button" class="tour-x" aria-label="${T('Close')}">&times;</button>
            </div>
            <h3 class="tour-title"></h3>
            <p class="tour-text"></p>
            <div class="tour-foot">
                <div class="tour-dots"></div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-sm tour-prev">${T('Prev')}</button>
                    <button type="button" class="btn-primary btn-sm tour-next"></button>
                </div>
            </div>
        </div>`;
    document.body.appendChild(ui);
    ui.querySelector('.tour-x').onclick = end;
    ui.querySelector('.tour-shade').onclick = end;
    ui.querySelector('.tour-prev').onclick = () => go(idx - 1);
    ui.querySelector('.tour-next').onclick = () => (idx < steps.length - 1 ? go(idx + 1) : end());
}

function place() {
    if (!ui) return;
    const el = steps[idx], ring = ui.querySelector('.tour-ring'), pop = ui.querySelector('.tour-pop'), arrow = ui.querySelector('.tour-arrow');
    const r = el.getBoundingClientRect(), pad = 6, gap = 14, m = 12;
    Object.assign(ring.style, { top: r.top - pad + 'px', left: r.left - pad + 'px', width: r.width + pad * 2 + 'px', height: r.height + pad * 2 + 'px' });

    const pw = Math.min(340, innerWidth - m * 2), ph = pop.offsetHeight;
    pop.style.width = pw + 'px';
    let side = 'bottom';
    if (r.bottom + pad + gap + ph > innerHeight - m) side = r.top - pad - gap - ph > m ? 'top' : (innerWidth - r.right > pw + gap + m ? 'right' : (r.left > pw + gap + m ? 'left' : 'bottom'));
    let top, left;
    if (side === 'bottom' || side === 'top') {
        top = side === 'bottom' ? r.bottom + pad + gap : r.top - pad - gap - ph;
        left = Math.min(Math.max(r.left + r.width / 2 - pw / 2, m), innerWidth - pw - m);
        if (side === 'bottom' && top + ph > innerHeight - m) top = Math.max(m, innerHeight - ph - m); // elemen sangat tinggi
        arrow.style.left = Math.min(Math.max(r.left + r.width / 2 - left, 18), pw - 18) + 'px'; arrow.style.top = '';
    } else {
        left = side === 'right' ? r.right + pad + gap : r.left - pad - gap - pw;
        top = Math.min(Math.max(r.top + r.height / 2 - ph / 2, m), innerHeight - ph - m);
        arrow.style.top = Math.min(Math.max(r.top + r.height / 2 - top, 18), ph - 18) + 'px'; arrow.style.left = '';
    }
    pop.dataset.side = side;
    Object.assign(pop.style, { top: top + 'px', left: left + 'px' });
}

function go(n) {
    if (n < 0 || n >= steps.length) return;
    idx = n;
    const el = steps[idx];
    ui.querySelector('.tour-count').textContent = T('Count').replace(':n', idx + 1).replace(':total', steps.length);
    ui.querySelector('.tour-title').textContent = el.dataset.tour;
    ui.querySelector('.tour-text').textContent = el.dataset.tourText || '';
    ui.querySelector('.tour-prev').classList.toggle('invisible', idx === 0);
    ui.querySelector('.tour-next').textContent = idx < steps.length - 1 ? T('Next') : T('Done');
    ui.querySelector('.tour-dots').innerHTML = steps.map((_, i) => `<span class="${i === idx ? 'on' : ''}"></span>`).join('');
    ui.querySelector('.tour-pop').classList.remove('is-in');
    const r = el.getBoundingClientRect();
    const fixed = getComputedStyle(el).position === 'fixed' || el.closest('header, aside');
    if (!fixed && (r.top < 80 || r.bottom > innerHeight - 40)) el.scrollIntoView({ block: r.height > innerHeight * 0.6 ? 'start' : 'center', behavior: 'smooth' });
    setTimeout(() => { place(); ui?.querySelector('.tour-pop').classList.add('is-in'); ui?.querySelector('.tour-next').focus({ preventScroll: true }); }, 320);
    place();
}

function onKey(e) {
    if (e.key === 'Escape') end();
    else if (e.key === 'ArrowRight') go(idx + 1);
    else if (e.key === 'ArrowLeft') go(idx - 1);
}
function onMove() { cancelAnimationFrame(raf); raf = requestAnimationFrame(place); }

export function start() {
    document.body.classList.remove('sidebar-open');
    document.querySelectorAll('[data-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
    steps = collect();
    if (!steps.length) return;
    if (!ui) build();
    localStorage.setItem('rk-tour-seen', '1');
    document.querySelectorAll('[data-tour-start]').forEach((b) => b.classList.remove('tour-new'));
    addEventListener('keydown', onKey); addEventListener('resize', onMove); addEventListener('scroll', onMove, true);
    requestAnimationFrame(() => ui.classList.add('is-on'));
    go(0);
}

function end() {
    if (!ui) return;
    removeEventListener('keydown', onKey); removeEventListener('resize', onMove); removeEventListener('scroll', onMove, true);
    const u = ui; ui = null; u.classList.remove('is-on'); setTimeout(() => u.remove(), 250);
}

document.addEventListener('click', (e) => { if (e.target.closest('[data-tour-start]')) { e.preventDefault(); start(); } });
document.addEventListener('keydown', (e) => {
    if (e.key === '?' && !ui && !e.target.closest('input, textarea, select, [contenteditable]')) start();
});
if (!localStorage.getItem('rk-tour-seen')) document.querySelectorAll('[data-tour-start]').forEach((b) => b.classList.add('tour-new'));

// Motion landing page: reveal, kata berganti, tilt 3D, hitung naik, sticky steps, dll.
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// --- reveal saat masuk layar
const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
        if (!e.isIntersecting) return;
        e.target.classList.add('is-in');
        e.target.querySelectorAll('[data-count]').forEach(countUp);
        if (e.target.matches('[data-count]')) countUp(e.target);
        io.unobserve(e.target);
    });
}, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
document.querySelectorAll('[data-reveal]').forEach((el) => io.observe(el));

// angka di luar elemen reveal
const countIO = new IntersectionObserver((entries) => entries.forEach((e) => { if (e.isIntersecting) { countUp(e.target); countIO.unobserve(e.target); } }), { threshold: 0.5 });
document.querySelectorAll('[data-count]').forEach((el) => countIO.observe(el));

function countUp(el) {
    if (el.dataset.counted) return;
    el.dataset.counted = '1';
    const target = Number(el.dataset.count);
    if (reduce) { el.textContent = target; return; }
    const start = performance.now(), dur = 1400;
    const tick = (t) => {
        const p = Math.min(1, (t - start) / dur);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

// --- nav & progress scroll
const nav = document.getElementById('nav');
const bar = document.getElementById('scroll-progress');
const onScroll = () => {
    nav.classList.toggle('is-scrolled', window.scrollY > 40);
    const h = document.documentElement.scrollHeight - innerHeight;
    bar.style.transform = `scaleX(${h > 0 ? scrollY / h : 0})`;
};
addEventListener('scroll', onScroll, { passive: true });
onScroll();

// --- kata berganti di judul
const words = [...document.querySelectorAll('.word-rotator .word')];
if (words.length > 1 && !reduce) {
    let i = 0;
    setInterval(() => {
        const cur = words[i];
        i = (i + 1) % words.length;
        cur.classList.remove('is-active');
        cur.classList.add('is-leaving');
        words[i].classList.remove('is-leaving');
        words[i].classList.add('is-active');
        setTimeout(() => cur.classList.remove('is-leaving'), 700);
    }, 2400);
}

// --- tilt 3D mockup mengikuti kursor
const stage = document.querySelector('.hero-stage');
if (stage && !reduce && matchMedia('(pointer: fine)').matches) {
    const hero = document.querySelector('.hero');
    hero.addEventListener('mousemove', (e) => {
        const r = hero.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        stage.style.setProperty('--ry', `${x * 10}deg`);
        stage.style.setProperty('--rx', `${8 - y * 8}deg`);
    });
    hero.addEventListener('mouseleave', () => { stage.style.setProperty('--ry', '0deg'); stage.style.setProperty('--rx', '8deg'); });
}
// mockup menegak saat discroll
if (stage) {
    addEventListener('scroll', () => {
        if (scrollY > innerHeight) return;
        const p = Math.min(1, scrollY / 400);
        if (!stage.matches(':hover')) stage.style.setProperty('--rx', `${8 - p * 8}deg`);
    }, { passive: true });
}

// --- timer mundur di mockup
document.querySelectorAll('[data-countdown]').forEach((el) => {
    let s = Number(el.dataset.countdown);
    setInterval(() => { s = s > 0 ? s - 1 : 1800; el.textContent = `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`; }, 1000);
});

// --- spotlight kursor di kartu
document.querySelectorAll('.spot').forEach((el) => {
    el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        el.style.setProperty('--mx', `${e.clientX - r.left}px`);
        el.style.setProperty('--my', `${e.clientY - r.top}px`);
    });
});

// --- tombol magnetik
if (!reduce && matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('.magnetic').forEach((b) => {
        b.addEventListener('mousemove', (e) => {
            const r = b.getBoundingClientRect();
            b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * 0.15}px, ${(e.clientY - r.top - r.height / 2) * 0.25}px)`;
        });
        b.addEventListener('mouseleave', () => (b.style.transform = ''));
    });
}

// --- acak jawaban
const shuffleBox = document.querySelector('.shuffle');
if (shuffleBox && !reduce) {
    const items = [...shuffleBox.querySelectorAll('.shuffle-item')];
    setInterval(() => {
        const order = items.map((_, i) => i).sort(() => Math.random() - 0.5);
        items.forEach((it, i) => {
            it.style.top = `${order[i] * 35}px`;
            it.querySelector('.shuffle-letter').textContent = String.fromCharCode(65 + order[i]);
        });
    }, 2200);
}

// --- kode kelas berganti
const codeBox = document.querySelector('.code-flip');
if (codeBox && !reduce) {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const cells = [...codeBox.children];
    setInterval(() => {
        cells.forEach((c, i) => setTimeout(() => {
            c.classList.add('flip');
            setTimeout(() => { c.textContent = chars[Math.floor(Math.random() * chars.length)]; c.classList.remove('flip'); }, 200);
        }, i * 80));
    }, 3500);
}

// --- sticky steps alur ujian: langkah aktif = posisi scroll di dalam track
const steps = [...document.querySelectorAll('.step')];
const track = document.querySelector('.alur-track');
let curStep = -1;
const setStep = (n) => {
    if (n === curStep) return; curStep = n;
    steps.forEach((s) => s.classList.toggle('is-active', Number(s.dataset.step) === n));
    document.querySelectorAll('.device-panel').forEach((p) => p.classList.toggle('is-active', Number(p.dataset.panel) === n));
};
if (track && steps.length) {
    const onScroll = () => {
        if (!track.offsetParent) return; // tersembunyi (layar kecil)
        const r = track.getBoundingClientRect();
        const prog = Math.min(0.9999, Math.max(0, -r.top / (r.height - innerHeight)));
        const f = prog * steps.length, n = Math.floor(f);
        setStep(n);
        steps[n].style.setProperty('--p', (f - n).toFixed(3));
    };
    addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll); onScroll();
    steps.forEach((s) => s.addEventListener('click', () => {
        const i = Number(s.dataset.step), top = track.getBoundingClientRect().top + scrollY;
        scrollTo({ top: top + (track.offsetHeight - innerHeight) * ((i + 0.05) / steps.length), behavior: 'smooth' });
    }));
}

// --- tab guru / siswa
const pill = document.querySelector('.role-pill');
document.querySelectorAll('[data-role]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const role = btn.dataset.role;
        pill.style.transform = role === 'siswa' ? 'translateX(100%)' : '';
        document.querySelectorAll('[data-role]').forEach((b) => {
            b.classList.toggle('text-white', b === btn);
            b.classList.toggle('text-[#595959]', b !== btn);
        });
        document.querySelectorAll('[data-panel-role]').forEach((p) => {
            const show = p.dataset.panelRole === role;
            p.classList.toggle('hidden', !show);
            if (show) p.querySelectorAll('.role-card').forEach((c) => { c.style.animation = 'none'; c.offsetHeight; c.style.animation = ''; });
        });
    });
});

// Interaksi UI kecil tanpa framework.
import "./tour";
document.addEventListener('click', (e) => {
    // toggle sidebar (mobile)
    if (e.target.closest('[data-sidebar-toggle]')) {
        document.body.classList.toggle('sidebar-open');
        document.querySelectorAll('.dropdown').forEach((m) => m.classList.add('hidden'));
        return;
    }
    if (e.target.closest('#sidebar-backdrop')) document.body.classList.remove('sidebar-open');

    // dropdown
    const trigger = e.target.closest('[data-dropdown]');
    document.querySelectorAll('[data-dropdown-menu]').forEach((m) => {
        if (!trigger || m.id !== trigger.dataset.dropdown) m.classList.add('hidden');
    });
    if (trigger) document.getElementById(trigger.dataset.dropdown)?.classList.toggle('hidden');

    // buka / tutup dialog
    const open = e.target.closest('[data-open]');
    if (open) document.getElementById(open.dataset.open)?.showModal();
    if (e.target.closest('[data-close]')) e.target.closest('dialog')?.close();
    if (e.target.tagName === 'DIALOG') e.target.close(); // klik backdrop

    // salin teks
    const copy = e.target.closest('[data-copy]');
    if (copy) {
        navigator.clipboard.writeText(copy.dataset.copy);
        const label = copy.querySelector('[data-copy-label]') || copy;
        const old = label.textContent;
        label.textContent = document.body.dataset.i18nCopied || 'Tersalin!';
        setTimeout(() => (label.textContent = old), 1500);
    }
});

// konfirmasi sebelum submit
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !confirm(msg)) e.preventDefault();
});

// pratinjau gambar sebelum upload (avatar)
document.addEventListener('change', (e) => {
    const input = e.target.closest('input[type=file][data-preview]');
    if (input?.files?.[0]) {
        const img = document.getElementById(input.dataset.preview);
        if (img) { img.src = URL.createObjectURL(input.files[0]); img.classList.remove('hidden'); }
        input.dataset.autosubmit !== undefined && input.form.submit();
    }
    // tampilkan nama file terpilih
    const named = e.target.closest('input[type=file][data-filename]');
    if (named) {
        const t = document.getElementById(named.dataset.filename);
        if (t) t.textContent = named.files[0]?.name || document.body.dataset.i18nNofile || 'Belum ada file';
    }
});

// tampil/sembunyi kata sandi
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-toggle-password]');
    if (!b) return;
    const input = document.getElementById(b.dataset.togglePassword);
    input.type = input.type === 'password' ? 'text' : 'password';
    b.querySelector('[data-eye]')?.classList.toggle('hidden');
    b.querySelector('[data-eye-off]')?.classList.toggle('hidden');
});

// Notifikasi: perbarui badge lonceng tiap 60 detik
const notif = document.querySelector('[data-notif]');
if (notif) {
    const badge = notif.querySelector('[data-notif-badge]');
    const baseTitle = document.title.replace(/^\(\d+\+?\) /, '');
    const show = (n) => {
        badge.textContent = n > 99 ? '99+' : n;
        badge.classList.toggle('hidden', !n);
        document.title = (n ? `(${n > 99 ? '99+' : n}) ` : '') + baseTitle;
    };
    show(Number(badge.textContent) || 0);
    setInterval(async () => {
        if (document.hidden) return;
        try {
            const r = await fetch(notif.dataset.countUrl, { headers: { Accept: 'application/json' } });
            if (r.ok) show((await r.json()).count);
        } catch {}
    }, 60000);
}

// Pilih banyak (hapus foto massal, dll.): <form data-bulk> + [data-bulk-all] [data-bulk-item] [data-bulk-submit] [data-bulk-count]
document.querySelectorAll('[data-bulk]').forEach((form) => {
    const items = () => [...document.querySelectorAll(`[data-bulk-item][form="${form.id}"], #${CSS.escape(form.id || '_')} [data-bulk-item]`)].filter((el, i, a) => a.indexOf(el) === i);
    const all = form.querySelector('[data-bulk-all]') || document.querySelector(`[data-bulk-all][data-for="${form.id}"]`);
    const sync = () => {
        const list = form.id ? items() : [...form.querySelectorAll('[data-bulk-item]')];
        const n = list.filter((c) => c.checked).length;
        form.querySelectorAll('[data-bulk-submit]').forEach((b) => { b.disabled = n === 0; });
        form.querySelectorAll('[data-bulk-count]').forEach((c) => { c.textContent = n ? `(${n})` : ''; });
        if (all) { all.checked = n > 0 && n === list.length; all.indeterminate = n > 0 && n < list.length; }
    };
    const list = () => (form.id ? items() : [...form.querySelectorAll('[data-bulk-item]')]);
    list().forEach((c) => c.addEventListener('change', sync));
    all?.addEventListener('change', () => { list().forEach((c) => { c.checked = all.checked; }); sync(); });
    sync();
});

// dialog yang harus langsung terbuka (mis. ada error validasi)
document.querySelectorAll('dialog[data-autoopen]').forEach((d) => d.showModal());

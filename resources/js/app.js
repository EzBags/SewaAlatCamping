import Alpine from 'alpinejs';

const rupiah = (n) => 'Rp' + Math.round(n || 0).toLocaleString('id-ID');
const tanggal = (iso) =>
    iso ? new Date(iso + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '';

/**
 * Form reservasi: hitung estimasi biaya dan cek sisa stok per tanggal secara langsung.
 * Server tetap memvalidasi ulang stok saat form dikirim (lihat StockService).
 */
Alpine.data('reservation', (config) => ({
    start: config.start,
    end: config.end,
    items: config.items, // [{id, name, rate, deposit}]
    packages: config.packages, // [{id, name, rate, deposit, parts: {itemId: qty}}]
    qty: { ...config.qty }, // {'i12': 1, 'p3': 1}
    stock: {}, // itemId => sisa unit
    packageStock: {}, // packageId => sisa paket
    days: 1,
    loading: false,
    dateError: '',
    timer: null,

    init() {
        this.refresh();
        this.$watch('start', () => {
            if (this.end < this.start) this.end = this.start;
            this.queueRefresh();
        });
        this.$watch('end', () => this.queueRefresh());
    },

    queueRefresh() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.refresh(), 250);
    },

    async refresh() {
        if (!this.start || !this.end) return;
        this.loading = true;
        this.dateError = '';
        try {
            const url = `${config.endpoint}?start=${this.start}&end=${this.end}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok) {
                this.dateError = data.message || 'Tanggal tidak valid.';
                return;
            }
            this.days = data.days;
            this.stock = data.items;
            this.packageStock = data.packages;
        } catch (e) {
            this.dateError = 'Gagal memuat stok. Periksa koneksi lalu coba lagi.';
        } finally {
            this.loading = false;
        }
    },

    get(key) {
        return parseInt(this.qty[key] || 0, 10);
    },

    step(key, delta, max) {
        const next = Math.max(0, Math.min(this.get(key) + delta, max ?? 50));
        this.qty[key] = next;
    },

    /** Kebutuhan unit per alat setelah paket diekspansi. */
    get needs() {
        const needs = {};
        this.items.forEach((i) => {
            const q = this.get('i' + i.id);
            if (q > 0) needs[i.id] = (needs[i.id] || 0) + q;
        });
        this.packages.forEach((p) => {
            const q = this.get('p' + p.id);
            if (q > 0) Object.entries(p.parts).forEach(([id, n]) => (needs[id] = (needs[id] || 0) + n * q));
        });
        return needs;
    },

    get shortages() {
        return Object.entries(this.needs)
            .filter(([id, q]) => this.stock[id] !== undefined && q > this.stock[id])
            .map(([id, q]) => {
                const item = this.items.find((i) => String(i.id) === String(id));
                return `${item ? item.name : 'Alat'}: butuh ${q}, tersisa ${this.stock[id]}`;
            });
    },

    get lines() {
        const lines = [];
        this.packages.forEach((p) => {
            const q = this.get('p' + p.id);
            if (q > 0) lines.push({ key: 'p' + p.id, name: p.name, qty: q, total: p.rate * q * this.days, deposit: p.deposit * q });
        });
        this.items.forEach((i) => {
            const q = this.get('i' + i.id);
            if (q > 0) lines.push({ key: 'i' + i.id, name: i.name, qty: q, total: i.rate * q * this.days, deposit: i.deposit * q });
        });
        return lines;
    },

    get subtotal() {
        return this.lines.reduce((s, l) => s + l.total, 0);
    },
    get deposit() {
        return this.lines.reduce((s, l) => s + l.deposit, 0);
    },

    left(key) {
        const [type, id] = [key[0], key.slice(1)];
        const map = type === 'p' ? this.packageStock : this.stock;
        return map[id];
    },

    rupiah,
    tanggal,
}));

/** Form pengembalian: biaya ganti terisi otomatis sesuai kondisi, staff tetap bisa mengubah. */
Alpine.data('returnRow', (replacementCost, maxQty) => ({
    condition: 'baik',
    qty: 1,
    charge: 0,
    maxQty,
    suggest() {
        if (this.condition === 'hilang') this.charge = replacementCost * this.qty;
        else if (this.condition === 'rusak') this.charge = Math.round((replacementCost * this.qty) / 2 / 1000) * 1000;
        else this.charge = 0;
    },
    rupiah,
}));

/** Checklist serah terima di kartu pengambilan, disimpan di perangkat pengguna. */
Alpine.data('handoverChecklist', (code) => ({
    key: 'bewild-checklist-' + code,
    done: [],
    init() {
        try {
            this.done = JSON.parse(localStorage.getItem(this.key)) || [];
        } catch (e) {
            this.done = [];
        }
        this.$watch('done', (value) => {
            try {
                localStorage.setItem(this.key, JSON.stringify(value));
            } catch (e) {
                // Penyimpanan diblokir (mode privat): centang tetap jalan tanpa disimpan.
            }
        });
    },
}));

/** Tombol salin teks (kode booking). Ada cadangan untuk browser/HTTP yang tidak mendukung Clipboard API. */
Alpine.data('copyText', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
        } catch (e) {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            area.remove();
        }
        this.copied = true;
        setTimeout(() => (this.copied = false), 2000);
    },
}));

/** Hitung mundur batas bayar. Saat habis, tombol bayar dimatikan dan halaman meminta muat ulang. */
Alpine.data('countdown', (deadlineIso) => ({
    left: 0,
    timer: null,
    init() {
        const deadline = new Date(deadlineIso).getTime();
        const tick = () => {
            this.left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            if (this.left === 0) clearInterval(this.timer);
        };
        tick();
        this.timer = setInterval(tick, 1000);
    },
    get expired() {
        return this.left === 0;
    },
    get label() {
        const m = String(Math.floor(this.left / 60)).padStart(2, '0');
        const s = String(this.left % 60).padStart(2, '0');
        return `${m}:${s}`;
    },
}));

/**
 * Dialog konfirmasi bergaya aplikasi untuk aksi penting.
 * Pakai atribut data-confirm="pesan" pada <form> atau tombol submit; tambah data-confirm-danger untuk aksi merusak.
 */
function openConfirm(message, danger) {
    let dialog = document.getElementById('confirm-dialog');
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.id = 'confirm-dialog';
        // Tanpa role/aria-modal: <dialog> + showModal() sudah menyediakannya (pedoman dialog).
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.setAttribute('aria-describedby', 'confirm-message');
        dialog.className = 'm-auto w-[calc(100%-2rem)] max-w-md rounded-3xl border border-line bg-paper p-0 text-pine shadow-xl';
        dialog.innerHTML = `
            <form method="dialog" class="p-6 sm:p-7">
                <h1 id="confirm-title" class="text-2xl">Konfirmasi</h1>
                <p id="confirm-message" class="mt-3 text-pine-soft"></p>
                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <button value="cancel" class="btn btn-ghost" data-role="cancel">Batal</button>
                    <button value="ok" class="btn btn-primary" data-role="ok">Ya, lanjutkan</button>
                </div>
            </form>`;
        document.body.appendChild(dialog);
    }

    dialog.querySelector('#confirm-message').textContent = message;
    const ok = dialog.querySelector('[data-role=ok]');
    const cancel = dialog.querySelector('[data-role=cancel]');
    ok.className = 'btn ' + (danger ? 'btn-danger' : 'btn-primary');
    // Fokus awal lewat autofocus: aksi merusak fokus ke "Batal" (aksi aman).
    ok.autofocus = !danger;
    cancel.autofocus = danger;
    dialog.showModal();

    return new Promise((resolve) => {
        dialog.addEventListener(
            'close',
            () => {
                resolve(dialog.returnValue === 'ok');
                // Esc tidak mengisi returnValue; reset agar nilai lama tidak terbawa ke pembukaan berikutnya.
                dialog.returnValue = '';
            },
            { once: true },
        );
    });
}

document.addEventListener(
    'submit',
    (event) => {
        const form = event.target;
        if (form.dataset.confirmed === '1') {
            delete form.dataset.confirmed;
            return;
        }
        const submitter = event.submitter;
        const source = submitter && submitter.dataset.confirm ? submitter : form.dataset.confirm ? form : null;
        if (!source || typeof HTMLDialogElement === 'undefined') return;

        event.preventDefault();
        openConfirm(source.dataset.confirm, 'confirmDanger' in source.dataset).then((ok) => {
            if (!ok) return;
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter || undefined);
        });
    },
    true,
);

/*
 * Toggle skema warna (pedoman dark-mode-toggle).
 * Tanpa nilai tersimpan = ikut sistem. Toggle memilih kebalikan tema yang sedang TAMPIL;
 * jika hasilnya sama dengan tema sistem, pilihan dihapus sehingga situs kembali mengikuti sistem.
 */
const SCHEME_KEY = 'color-scheme';
const schemeMeta = document.querySelector('meta[name="color-scheme"]');
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

function renderedScheme() {
    const pinned = schemeMeta?.content;
    if (pinned === 'light' || pinned === 'dark') return pinned;
    return systemDark.matches ? 'dark' : 'light';
}

function applyScheme(value) {
    if (schemeMeta) schemeMeta.content = value === 'light' || value === 'dark' ? value : 'light dark';
    window.dispatchEvent(new CustomEvent('bewild:colorscheme', { detail: renderedScheme() }));
}

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) return;
    const target = renderedScheme() === 'dark' ? 'light' : 'dark';
    const system = systemDark.matches ? 'dark' : 'light';
    try {
        if (target === system) localStorage.removeItem(SCHEME_KEY);
        else localStorage.setItem(SCHEME_KEY, target);
    } catch (e) {
        // Penyimpanan diblokir: tema tetap diganti untuk halaman ini.
    }
    applyScheme(target === system ? null : target);
});

// Sinkron dengan tab lain dan dengan perubahan tema sistem.
window.addEventListener('storage', (event) => {
    if (event.key === SCHEME_KEY) applyScheme(event.newValue);
});
systemDark.addEventListener('change', () => applyScheme(schemeMeta?.content));

window.Alpine = Alpine;
Alpine.start();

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

window.Alpine = Alpine;
Alpine.start();

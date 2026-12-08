/**
 * Bundel JS dashboard admin: modal konfirmasi, modal reschedule, popover slot Jadwal & Kuota, dan pratinjau foto.
 * Dimuat oleh resources/views/layouts/admin.blade.php
 *
 * Tidak meng-import ./bootstrap (axios): permintaan JSON memakai fetch() ke path relatif.
 */

//Bagian ini untuk mengimport alpine js
import Alpine from 'alpinejs';

/* ------------------------------------------------------------ permintaan JSON */

const tokenCsrf = () => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
};

/** fetch() JSON. Gagal => Error dengan err.response = { status, data } (status 0 = jaringan / bukan JSON). */
async function mintaJson(url, { method = 'GET', params = null, body = null } = {}) {
    let alamat = url;
    if (params) {
        const qs = new URLSearchParams(Object.entries(params).filter(([, v]) => v !== null && v !== undefined && v !== '')).toString();
        if (qs) alamat += (alamat.includes('?') ? '&' : '?') + qs;
    }
    const opsi = {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    };
    if (method !== 'GET') opsi.headers['X-CSRF-TOKEN'] = tokenCsrf();
    if (body !== null) {
        opsi.headers['Content-Type'] = 'application/json';
        opsi.body = JSON.stringify(body);
    }

    let res;
    try {
        res = await fetch(alamat, opsi);
    } catch (e) {
        const err = new Error('Jaringan tidak tersedia');
        err.response = { status: 0, data: {} };
        throw err;
    }

    let data = null;
    if ((res.headers.get('content-type') || '').includes('application/json')) {
        try {
            data = await res.json();
        } catch (e) {
            data = null;
        }
    }
    if (!res.ok || data === null) {
        const status = res.ok ? (res.redirected ? 401 : 0) : res.status;
        const err = new Error('HTTP ' + status);
        err.response = { status, data: data || {} };
        console.error('[Hugo admin] Permintaan gagal', method, alamat, status);
        throw err;
    }
    return { data };
}

const pesanGalat = (err, cadangan) => {
    const res = err && err.response;
    const galat = res && res.data && res.data.errors;
    if (galat) return Object.values(galat)[0][0];
    if (res && (res.status === 401 || res.status === 419)) return 'Sesi berakhir. Muat ulang halaman lalu masuk kembali.';
    if (res && res.status >= 500) return 'Server sedang mengalami gangguan (' + res.status + '). Coba lagi.';
    return cadangan;
};

/** Tandai ada modal terbuka, supaya Escape di modal tidak ikut menutup panel detail di belakangnya. */
const tandaiModal = (terbuka) => document.body.classList.toggle('modal-terbuka', !!terbuka);

/* ------------------------------------------------------------ helper tanggal */

const pecah = (s) => s.split('-').map(Number); // 'YYYY-MM-DD' => [y, m, d]

const selisihHari = (a, b) => {
    const [y1, m1, d1] = pecah(a);
    const [y2, m2, d2] = pecah(b);
    return Math.round((Date.UTC(y2, m2 - 1, d2) - Date.UTC(y1, m1 - 1, d1)) / 86400000);
};

const tambahHari = (s, n) => {
    const [y, m, d] = pecah(s);
    return new Date(Date.UTC(y, m - 1, d + n)).toISOString().slice(0, 10);
};

/* ------------------------------------------------------------ modal konfirmasi aksi */

/**
 * Dipicu dari form/tombol mana pun:
 *   @submit.prevent="$dispatch('minta-konfirmasi', { judul, pesan, tombol, bahaya, form: $el })"
 *   @click.prevent="$dispatch('minta-konfirmasi', { ..., form: $el.form, submitter: $el })"
 */
Alpine.data('konfirmasiAksi', () => ({
    open: false,
    judul: '',
    pesan: '',
    tombol: 'Ya, lanjutkan',
    bahaya: false,
    form: null,
    submitter: null,

    buka(d) {
        this.judul = d.judul || 'Lanjutkan?';
        this.pesan = d.pesan || '';
        this.tombol = d.tombol || 'Ya, lanjutkan';
        this.bahaya = !!d.bahaya;
        this.form = d.form || null;
        this.submitter = d.submitter || null;
        this.open = true;
        tandaiModal(true);
        this.$nextTick(() => this.$refs.batal && this.$refs.batal.focus());
    },

    tutup() {
        this.open = false;
        setTimeout(() => tandaiModal(false), 0);
    },

    ya() {
        const { form, submitter } = this;
        this.open = false;
        setTimeout(() => tandaiModal(false), 0);
        if (!form) return;
        // requestSubmit(submitter) membawa formaction tombol; form.submit() tidak memicu handler @submit lagi
        if (submitter) form.requestSubmit(submitter);
        else form.submit();
    },
}));

/* ------------------------------------------------------------ modal reschedule */

Alpine.data('rescheduleModal', (cfg) => ({
    cfg,
    open: false,
    r: null, // { id, kode, kategori, jenis_hewan, hewan, tanggal_mulai, jam_slot, tanggal_selesai, label }
    form: { tanggal_mulai: '', jam_slot: '', tanggal_selesai: '' },
    slots: [],
    slotsLoading: false,
    slotsMsg: '',
    kandang: null,
    kandangLoading: false,
    errors: {},
    pesanUmum: '',
    saving: false,
    _tokenSlot: 0,
    _tokenKandang: 0,

    init() {
        this.$watch('form.tanggal_mulai', () => {
            if (!this.r) return;
            if (this.r.kategori === 'grooming') {
                this.muatSlot();
            } else {
                if (this.form.tanggal_selesai && this.malam < 1) this.form.tanggal_selesai = '';
                this.cekKandang();
            }
        });
        this.$watch('form.tanggal_selesai', () => this.cekKandang());
        this.$watch('open', (v) => {
            document.documentElement.classList.toggle('overflow-hidden', v);
            setTimeout(() => tandaiModal(v), 0);
        });
    },

    url(templat) {
        return templat.replace('__ID__', this.r.id);
    },

    buka(d) {
        this.r = d;
        this.form = {
            tanggal_mulai: d.tanggal_mulai,
            jam_slot: d.jam_slot || '',
            tanggal_selesai: d.tanggal_selesai || '',
        };
        this.slots = [];
        this.slotsMsg = '';
        this.kandang = null;
        this.errors = {};
        this.pesanUmum = '';
        this.open = true;

        if (d.kategori === 'grooming') this.muatSlot();
        else this.cekKandang();
    },

    tutup() {
        if (this.saving) return;
        this.open = false;
    },

    get malam() {
        const f = this.form;
        if (!this.r || this.r.kategori !== 'penitipan' || !f.tanggal_mulai || !f.tanggal_selesai) return 0;
        return Math.max(0, selisihHari(f.tanggal_mulai, f.tanggal_selesai));
    },

    get minCheckOut() {
        return this.form.tanggal_mulai ? tambahHari(this.form.tanggal_mulai, 1) : this.cfg.today;
    },

    get maxCheckOut() {
        return this.form.tanggal_mulai ? tambahHari(this.form.tanggal_mulai, this.cfg.maxMalam) : '';
    },

    get statusKandang() {
        if (this.kandangLoading) return 'loading';
        if (!this.kandang) return 'idle';
        return this.kandang.tersedia ? 'ok' : 'penuh';
    },

    async muatSlot() {
        this.slots = [];
        this.slotsMsg = '';
        if (!this.r || this.r.kategori !== 'grooming' || !this.form.tanggal_mulai) return;

        const token = ++this._tokenSlot;
        this.slotsLoading = true;
        try {
            const { data } = await mintaJson(this.url(this.cfg.urlSlot), {
                params: { tanggal: this.form.tanggal_mulai },
            });
            if (token !== this._tokenSlot) return;

            this.slots = data.slots;
            // pertahankan jam terpilih hanya jika masih tersedia di tanggal ini
            if (!data.slots.some((s) => s.jam_slot === this.form.jam_slot && s.tersedia)) this.form.jam_slot = '';
            if (!data.slots.some((s) => s.tersedia)) this.slotsMsg = 'Semua jam pada tanggal ini penuh atau sudah lewat.';
        } catch (err) {
            if (token !== this._tokenSlot) return;
            this.slotsMsg = pesanGalat(err, 'Jam tidak bisa dimuat. Coba pilih tanggal lagi.');
        } finally {
            if (token === this._tokenSlot) this.slotsLoading = false;
        }
    },

    async cekKandang() {
        const f = this.form;
        this.kandang = null;
        if (!this.r || this.r.kategori !== 'penitipan' || !f.tanggal_mulai || !f.tanggal_selesai || this.malam < 1) return;

        const token = ++this._tokenKandang;
        this.kandangLoading = true;
        try {
            const { data } = await mintaJson(this.url(this.cfg.urlKandang), {
                params: { check_in: f.tanggal_mulai, check_out: f.tanggal_selesai },
            });
            if (token !== this._tokenKandang) return;
            this.kandang = data;
        } catch (err) {
            if (token !== this._tokenKandang) return;
            this.kandang = {
                tersedia: false,
                pesan: pesanGalat(err, 'Ketersediaan kandang tidak bisa diperiksa. Coba lagi.'),
            };
        } finally {
            if (token === this._tokenKandang) this.kandangLoading = false;
        }
    },

    valid() {
        const f = this.form;
        const e = {};
        if (!f.tanggal_mulai) e.tanggal_mulai = this.r.kategori === 'grooming' ? 'Pilih tanggal.' : 'Pilih tanggal check-in.';

        if (this.r.kategori === 'grooming') {
            if (f.tanggal_mulai && !f.jam_slot) e.jam_slot = 'Pilih jam yang tersedia.';
        } else if (!f.tanggal_selesai) {
            e.tanggal_selesai = 'Pilih tanggal check-out.';
        } else if (this.malam < 1) {
            e.tanggal_selesai = 'Check-out harus setelah check-in.';
        } else if (this.malam > this.cfg.maxMalam) {
            e.tanggal_selesai = `Maksimal ${this.cfg.maxMalam} malam per reservasi.`;
        } else if (this.kandangLoading) {
            e.kuota = 'Tunggu sampai pemeriksaan kandang selesai.';
        } else if (!this.kandang || !this.kandang.tersedia) {
            e.kuota = (this.kandang && this.kandang.pesan) || 'Ketersediaan kandang belum bisa dipastikan.';
        }

        this.errors = e;
        return Object.keys(e).length === 0;
    },

    payload() {
        const f = this.form;
        return this.r.kategori === 'grooming'
            ? { tanggal_mulai: f.tanggal_mulai, jam_slot: f.jam_slot }
            : { tanggal_mulai: f.tanggal_mulai, tanggal_selesai: f.tanggal_selesai };
    },

    async simpan() {
        this.pesanUmum = '';
        if (this.saving || !this.valid()) return;

        this.saving = true;
        try {
            await mintaJson(this.url(this.cfg.urlUpdate), { method: 'PATCH', body: this.payload() });
            window.location.reload(); // pesan sukses di-flash oleh server dan tampil setelah reload
        } catch (err) {
            this.saving = false;
            const res = err.response;
            if (res && res.status === 422 && res.data && res.data.errors) {
                const peta = {};
                Object.entries(res.data.errors).forEach(([k, v]) => (peta[k] = v[0]));
                if (peta.status) this.pesanUmum = peta.status;
                this.errors = peta;
                // kuota berubah saat modal terbuka: segarkan tampilan
                if (peta.jam_slot) this.muatSlot();
                if (peta.kuota) this.cekKandang();
            } else {
                this.pesanUmum = pesanGalat(err, 'Jadwal belum tersimpan karena ada gangguan. Coba lagi.');
            }
        }
    },
}));

/* ------------------------------------------------------------ foto setelah perawatan */

Alpine.data('fotoPerawatan', (awal = null) => ({
    preview: awal,
    hapus: false,
    nama: '',

    pilih(e) {
        const file = e.target.files[0];
        if (!file) {
            this.preview = awal;
            this.nama = '';
            return;
        }
        this.hapus = false;
        this.nama = file.name;
        this.preview = URL.createObjectURL(file);
    },

    get tampil() {
        return this.preview && !this.hapus;
    },
}));

/* ------------------------------------------------------------ Jadwal & Kuota: popover ubah slot */

/**
 * Satu instance di halaman Jadwal & Kuota. Sel tabel memanggil buka($event.currentTarget, dataSel).
 * dataSel: { tanggal, label, jam, kapasitas, kapasitas_default, terpakai, tutup, libur, lewat, reservasi: [...] }
 */
Alpine.data('popoverSlot', () => ({
    open: false,
    sel: null,
    kuota: 0,
    tutup: false,
    gaya: '',

    buka(el, sel) {
        this.sel = sel;
        this.kuota = sel.kapasitas;
        this.tutup = !!sel.tutup && !sel.libur;
        this.open = true;
        tandaiModal(true);
        this.$nextTick(() => this.posisikan(el));
    },

    posisikan(el) {
        const r = el.getBoundingClientRect();
        const lebar = Math.min(320, window.innerWidth - 24);
        const tinggi = this.$refs.kotak ? this.$refs.kotak.offsetHeight : 360;
        let kiri = r.left + r.width / 2 - lebar / 2;
        kiri = Math.max(12, Math.min(kiri, window.innerWidth - lebar - 12));
        let atas = r.bottom + 8;
        if (atas + tinggi > window.innerHeight - 12) atas = Math.max(12, r.top - tinggi - 8);
        this.gaya = `left:${kiri}px;top:${atas}px;width:${lebar}px`;
        this.$nextTick(() => this.$refs.kurang && this.$refs.kurang.focus());
    },

    tutupPopover() {
        this.open = false;
        setTimeout(() => tandaiModal(false), 0);
    },

    kurang() {
        this.kuota = Math.max(0, this.kuota - 1);
    },

    tambah() {
        this.kuota = Math.min(50, this.kuota + 1);
    },

    get diBawahTerisi() {
        return this.sel && !this.tutup && this.kuota < this.sel.terpakai;
    },
}));

/* ------------------------------------------------------------ pratinjau beberapa foto (Rapor Perawatan) */

Alpine.data('fotoTambahan', () => ({
    pratinjau: [],

    pilih(e) {
        this.pratinjau.forEach((u) => URL.revokeObjectURL(u));
        this.pratinjau = Array.from(e.target.files || []).slice(0, 4).map((f) => URL.createObjectURL(f));
    },
}));

window.Alpine = Alpine;
Alpine.start();

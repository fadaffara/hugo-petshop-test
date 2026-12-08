/**
 * Komponen Alpine untuk dashboard pelanggan:
 *   hitungMundur  : hitung mundur batas bayar DP (1 jam)
 *   unggahBukti   : pratinjau dan pemeriksaan foto bukti transfer
 *   reservasiBaru : form reservasi bertahap (anabul, layanan dan jadwal, keluhan, ringkasan)
 *
 * Didaftarkan lewat event "alpine:init", jadi file ini harus di-import SEBELUM Alpine.start()
 * (lihat resources/js/dashboard.js). Sengaja tanpa import/export agar mudah diuji di Node.
 *
 * Permintaan ke server memakai fetch() bawaan browser (tidak bergantung pada axios/bootstrap.js),
 * ke path RELATIF dari server, dengan header Accept: application/json dan cookie sesi.
 */

/* ------------------------------------------------------------ helper murni */

const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');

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

const formatTanggal = (s) => {
    if (!s) return '-';
    const [y, m, d] = pecah(s);
    return new Date(y, m - 1, d).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

/** 50% dibulatkan ke atas, hanya bilangan bulat. Harus sama dengan Reservation::hitungDp() di server. */
const hitungDp = (total, persen) => Math.floor((Math.max(0, total) * persen + 99) / 100);

/** Ukuran anjing untuk tarif Pet Hotel. Harus sama dengan App\Support\Tarif::ukuranAnjing(). */
const ukuranAnjing = (kg) => {
    const n = Number(kg);
    if (!n || n <= 0) return null;
    if (n < 4) return 'small';
    if (n > 10) return 'large';
    return 'medium';
};
const KOLOM_UKURAN = { small: 'harga_kecil', medium: 'harga_sedang', large: 'harga_besar' };
const punyaHargaUkuran = (s) => s.harga_kecil != null || s.harga_sedang != null || s.harga_besar != null;

/** Harga satuan paket untuk satu anabul. Harus sama dengan Service::hargaUntuk(). */
const hargaUntuk = (s, pet) => {
    if (s && pet && punyaHargaUkuran(s) && pet.jenis === 'anjing') {
        const u = ukuranAnjing(pet.berat_kg);
        if (u && s[KOLOM_UKURAN[u]] != null) return Number(s[KOLOM_UKURAN[u]]);
    }
    return s ? Number(s.harga) : 0;
};

/* ------------------------------------------------------------ permintaan JSON */

const tokenCsrf = () => {
    const meta = typeof document !== 'undefined' && document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
};

/**
 * fetch() JSON. Bila gagal, melempar Error dengan err.response = { status, data } (status 0 = jaringan /
 * bukan JSON), supaya penanganan galat sama untuk semua pemanggil.
 */
async function mintaJson(url, { method = 'GET', params = null, body = null } = {}) {
    let alamat = url;
    if (params) {
        const q = new URLSearchParams();
        Object.entries(params).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '') q.append(k, v);
        });
        const qs = q.toString();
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
    const tipe = (res.headers && res.headers.get && res.headers.get('content-type')) || '';
    if (tipe.includes('application/json')) {
        try {
            data = await res.json();
        } catch (e) {
            data = null;
        }
    }

    if (!res.ok || data === null) {
        // Balasan HTML setelah dialihkan (mis. ke halaman login) = sesi berakhir
        const status = res.ok ? (res.redirected ? 401 : 0) : res.status;
        const err = new Error('HTTP ' + status);
        err.response = { status, data: data || {} };
        if (typeof console !== 'undefined') console.error('[Hugo] Permintaan gagal', method, alamat, status);
        throw err;
    }

    return { data, status: res.status };
}

/** Pesan galat yang ramah untuk permintaan cek ketersediaan. */
const pesanGalat = (err, cadangan) => {
    const res = err && err.response;
    const galat = res && res.data && res.data.errors;
    if (galat) return Object.values(galat)[0][0];
    if (res && (res.status === 401 || res.status === 419)) return 'Sesi Anda sudah berakhir. Muat ulang halaman lalu masuk kembali.';
    if (res && res.status === 429) return 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';
    if (res && res.status >= 500) return 'Server sedang mengalami gangguan (' + res.status + '). Coba lagi sebentar lagi.';
    return cadangan;
};

// Field dari server => langkah yang harus dibuka saat ada error validasi
const LANGKAH_FIELD = {
    pet_id: 1,
    service_id: 2,
    tanggal_mulai: 2,
    tanggal_selesai: 2,
    jam_slot: 2,
    kuota: 2,
    setuju_syarat: 2,
    keluhan_tags: 3,
    catatan_keluhan: 3,
};

document.addEventListener('alpine:init', () => {
    /* ======================================================== hitung mundur */

    /**
     * x-data="hitungMundur(sisaDetik, { muatUlang: true })"
     * sisaDetik dikirim server (bukan jam perangkat), jadi tidak terpengaruh jam HP yang salah.
     * Saat habis, halaman dimuat ulang supaya status terbaru dari server tampil.
     */
    window.Alpine.data('hitungMundur', (sisaDetik = 0, opsi = {}) => ({
        sisa: Math.max(0, Math.floor(Number(sisaDetik) || 0)),
        akhir: 0,
        timer: null,
        habis: false,

        init() {
            this.akhir = Date.now() + this.sisa * 1000;
            this.habis = this.sisa <= 0;
            if (this.habis) {
                this.saatHabis();
                return;
            }
            this.timer = setInterval(() => this.tik(), 1000);
        },

        destroy() {
            this.berhenti();
        },

        tik() {
            this.sisa = Math.max(0, Math.ceil((this.akhir - Date.now()) / 1000));
            if (this.sisa <= 0) {
                this.habis = true;
                this.berhenti();
                this.saatHabis();
            }
        },

        saatHabis() {
            if (opsi.muatUlang) setTimeout(() => window.location.reload(), opsi.tunda ?? 2000);
        },

        berhenti() {
            if (this.timer) clearInterval(this.timer);
            this.timer = null;
        },

        /** Sepuluh menit terakhir ditandai merah. */
        get mendesak() {
            return !this.habis && this.sisa <= 600;
        },

        get teks() {
            const dua = (n) => String(n).padStart(2, '0');
            const j = Math.floor(this.sisa / 3600);
            const m = Math.floor((this.sisa % 3600) / 60);
            const d = this.sisa % 60;
            return j > 0 ? `${j}:${dua(m)}:${dua(d)}` : `${dua(m)}:${dua(d)}`;
        },
    }));

    /* ======================================================== unggah bukti transfer */

    window.Alpine.data('unggahBukti', (opsi = {}) => ({
        maksMb: opsi.maksMb ?? 8,
        preview: null,
        nama: '',
        galat: '',
        mengirim: false,

        pilih(e) {
            const file = e.target.files && e.target.files[0];
            this.galat = '';
            this.nama = '';
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = null;
            if (!file) return;

            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                this.galat = 'Format foto harus JPG, PNG, atau WebP.';
                e.target.value = '';
                return;
            }
            if (file.size > this.maksMb * 1024 * 1024) {
                this.galat = `Ukuran foto maksimal ${this.maksMb} MB.`;
                e.target.value = '';
                return;
            }

            this.nama = file.name;
            this.preview = URL.createObjectURL(file);
        },

        /** Dipasang di @submit: cegah kirim tanpa foto dan kirim ganda. */
        kirim(e) {
            if (this.mengirim) {
                e.preventDefault();
                return;
            }
            if (!this.preview) {
                e.preventDefault();
                this.galat = 'Pilih foto bukti transfer terlebih dahulu.';
                return;
            }
            this.mengirim = true;
        },
    }));

    /* ======================================================== form reservasi bertahap */

    /**
     * cfg: { pets, services, tags, urls: {slot, kandang, store}, today, maxDate, maxMalam,
     *        dpPersen, dpBatasJam, prefill: {pet_id, service_id} }
     */
    window.Alpine.data('reservasiBaru', (cfg) => ({
        cfg,
        langkah: ['Anabul', 'Layanan', 'Keluhan', 'Ringkasan'],
        step: 1,
        form: {
            pet_id: null,
            kategori: '', // grooming | penitipan (turunan dari paket, hanya untuk UI)
            service_id: null,
            tanggal_mulai: '', // grooming: tanggal | penitipan: check-in
            jam_slot: '',
            tanggal_selesai: '', // penitipan: check-out
            setuju_syarat: false, // penitipan: menyetujui syarat penitipan
            keluhan_tags: [],
            catatan_keluhan: '',
        },
        errors: {},
        pesanUmum: '',
        submitting: false,

        slots: [],
        slotsLoading: false,
        slotsMsg: '',
        libur: '',
        kandang: null,
        kandangLoading: false,
        _tokenSlot: 0,
        _tokenKandang: 0,

        /* ------------------------------------------------------------ lifecycle */

        init() {
            // Isi awal SEBELUM watcher dipasang, supaya pengisian ini tidak memicu reset jadwal.
            const f = this.form;
            const pet = cfg.prefill && cfg.prefill.pet_id ? cfg.pets.find((p) => p.id === cfg.prefill.pet_id) : null;
            const paket = cfg.prefill && cfg.prefill.service_id ? cfg.services.find((s) => s.id === cfg.prefill.service_id) : null;

            if (pet) f.pet_id = pet.id;
            else if (cfg.pets.length === 1) f.pet_id = cfg.pets[0].id; // satu anabul: langsung terpilih

            if (paket && (!this.petDipilih || this.cocok(paket, this.petDipilih))) {
                f.kategori = paket.kategori;
                f.service_id = paket.id;
            }

            // "Pesan lagi (1-klik)": anabul sudah terpilih dari tautan, langsung ke langkah layanan dan jadwal.
            if (pet) this.step = 2;

            this.$watch('form.pet_id', () => {
                this.form.tanggal_mulai = '';
                this.form.tanggal_selesai = '';
                this.form.jam_slot = '';
                this.slots = [];
                this.kandang = null;
                this.form.setuju_syarat = false;
                this.sinkronLayanan();
            });

            this.$watch('form.kategori', () => {
                this.form.tanggal_mulai = '';
                this.form.tanggal_selesai = '';
                this.form.jam_slot = '';
                this.slots = [];
                this.kandang = null;
                this.sinkronLayanan();
            });

            this.$watch('form.tanggal_mulai', () => {
                this.form.jam_slot = '';
                if (this.form.kategori === 'grooming') {
                    this.muatSlot();
                    return;
                }
                if (this.form.tanggal_selesai && this.malam < 1) this.form.tanggal_selesai = '';
                this.cekKandang();
            });

            this.$watch('form.tanggal_selesai', () => this.cekKandang());
        },

        /* ------------------------------------------------------------ turunan data */

        cocok(paket, pet) {
            return paket.jenis_hewan === 'semua' || paket.jenis_hewan === pet.jenis;
        },

        get petDipilih() {
            return this.cfg.pets.find((p) => p.id === this.form.pet_id) || null;
        },

        /** Pet Hotel hanya untuk kucing dan anjing. */
        get hotelTidakTersedia() {
            return this.form.kategori === 'penitipan' && !!this.petDipilih && !this.petDipilih.bisa_hotel;
        },

        get layananTersedia() {
            const f = this.form;
            const pet = this.petDipilih;
            if (!pet || !f.kategori || this.hotelTidakTersedia) return [];
            return this.cfg.services.filter((s) => s.kategori === f.kategori && this.cocok(s, pet));
        },

        get layananDipilih() {
            return this.cfg.services.find((s) => s.id === this.form.service_id) || null;
        },

        /** Harga paket untuk anabul terpilih (Pet Hotel anjing: sesuai berat). */
        hargaPaket(s) {
            return hargaUntuk(s, this.petDipilih);
        },

        get hargaSatuan() {
            return this.layananDipilih ? hargaUntuk(this.layananDipilih, this.petDipilih) : 0;
        },

        /** Keterangan tarif, mis. "Anjing Medium (4–10 kg) · 8 kg". */
        get keteranganTarif() {
            const s = this.layananDipilih;
            const p = this.petDipilih;
            if (!s || !p || s.kategori !== 'penitipan') return '';
            if (p.jenis === 'anjing' && punyaHargaUkuran(s)) {
                const u = ukuranAnjing(p.berat_kg);
                return u ? 'Tarif anjing ' + (this.cfg.ukuranLabel[u] || u) + ', berat ' + p.berat_label : '';
            }
            return 'Tarif ' + (p.jenis === 'kucing' ? 'kucing' : p.jenis);
        },

        /** Anjing tanpa berat badan tidak bisa dihitung tarif Pet Hotel-nya. */
        get beratKurang() {
            const s = this.layananDipilih;
            const p = this.petDipilih;
            return !!(s && p && s.kategori === 'penitipan' && p.jenis === 'anjing' && punyaHargaUkuran(s) && !ukuranAnjing(p.berat_kg));
        },

        /** Syarat penitipan: vaksin dalam 1 tahun terakhir. */
        get vaksinDitolak() {
            return this.form.kategori === 'penitipan' && !!this.petDipilih && this.petDipilih.vaksin_kode === 'belum';
        },

        get tagPilihan() {
            return this.cfg.tags[this.form.kategori] || [];
        },

        get malam() {
            const f = this.form;
            if (f.kategori !== 'penitipan' || !f.tanggal_mulai || !f.tanggal_selesai) return 0;
            return Math.max(0, selisihHari(f.tanggal_mulai, f.tanggal_selesai));
        },

        get total() {
            if (!this.layananDipilih) return 0;
            return this.form.kategori === 'penitipan'
                ? this.hargaSatuan * Math.max(this.malam, 1)
                : this.hargaSatuan;
        },

        get dpBayar() {
            return hitungDp(this.total, this.cfg.dpPersen);
        },

        get sisaTagihan() {
            return Math.max(0, this.total - this.dpBayar);
        },

        get minCheckOut() {
            return this.form.tanggal_mulai ? tambahHari(this.form.tanggal_mulai, 1) : this.cfg.today;
        },

        get maxCheckOut() {
            return this.form.tanggal_mulai ? tambahHari(this.form.tanggal_mulai, this.cfg.maxMalam) : this.cfg.maxDate;
        },

        get statusKandang() {
            if (this.kandangLoading) return 'loading';
            if (!this.kandang) return 'idle';
            return this.kandang.tersedia ? 'ok' : 'penuh';
        },

        get jadwalLabel() {
            const f = this.form;
            if (!f.tanggal_mulai) return '-';
            if (f.kategori === 'grooming') {
                return formatTanggal(f.tanggal_mulai) + (f.jam_slot ? ', pukul ' + f.jam_slot + ' WIB' : '');
            }
            if (!f.tanggal_selesai) return formatTanggal(f.tanggal_mulai);
            return `${formatTanggal(f.tanggal_mulai)} sampai ${formatTanggal(f.tanggal_selesai)} (${this.malam} hari)`;
        },

        rupiah,
        formatTanggal,

        labelSlot(s) {
            if (s.tersedia) return 'Sisa ' + s.sisa;
            if (s.tutup) return 'Tutup';
            if (s.lewat) return 'Lewat';
            return 'Penuh';
        },

        /* ------------------------------------------------------------ interaksi form */

        /** Pertahankan paket terpilih hanya jika masih cocok dengan anabul dan kategori. */
        sinkronLayanan() {
            const ada = this.layananTersedia;
            if (!ada.some((s) => s.id === this.form.service_id)) this.form.service_id = null;
            if (ada.length === 1) this.form.service_id = ada[0].id;
        },

        pilihKategori(k) {
            if (this.form.kategori === k) return;
            this.form.kategori = k;
            this.errors = {};
        },

        toggleTag(tag) {
            const i = this.form.keluhan_tags.indexOf(tag);
            if (i === -1) this.form.keluhan_tags.push(tag);
            else this.form.keluhan_tags.splice(i, 1);
        },

        gulir() {
            this.$nextTick(() => {
                const el = this.$refs.panel;
                if (el && el.scrollIntoView) el.scrollIntoView({ block: 'start', behavior: 'smooth' });
            });
        },

        kembali() {
            this.errors = {};
            this.pesanUmum = '';
            if (this.step > 1) this.step--;
            this.gulir();
        },

        lanjut() {
            this.pesanUmum = '';
            if (!this.validasiLangkah(this.step)) return;
            this.step++;
            this.gulir();
        },

        validasiLangkah(n) {
            const f = this.form;
            const e = {};

            if (n === 1 && !f.pet_id) {
                e.pet_id = 'Pilih anabul yang akan dirawat atau dititipkan.';
            }

            if (n === 2) {
                if (!f.kategori) e.kategori = 'Pilih Grooming atau Pet Hotel.';
                else if (this.hotelTidakTersedia) e.kategori = 'Pet Hotel hanya untuk kucing dan anjing.';
                else if (this.vaksinDitolak) e.kategori = 'Pet Hotel mensyaratkan vaksin dalam 1 tahun terakhir. Perbarui profil anabul bila sudah divaksin.';
                else if (!f.service_id) e.service_id = 'Pilih salah satu paket.';
                else if (this.beratKurang) e.service_id = 'Lengkapi berat badan anabul di menu Anabul Saya, karena tarif Pet Hotel anjing ditentukan berat badan.';

                if (!f.tanggal_mulai) {
                    e.tanggal_mulai = f.kategori === 'penitipan' ? 'Pilih tanggal check-in.' : 'Pilih tanggal grooming.';
                } else if (f.kategori === 'grooming') {
                    if (!f.jam_slot) e.jam_slot = 'Pilih jam yang tersedia.';
                } else if (f.kategori === 'penitipan') {
                    if (!f.tanggal_selesai) e.tanggal_selesai = 'Pilih tanggal check-out.';
                    else if (this.malam < 1) e.tanggal_selesai = 'Check-out harus setelah check-in.';
                    else if (this.malam > this.cfg.maxMalam) e.tanggal_selesai = `Maksimal ${this.cfg.maxMalam} malam per reservasi.`;
                    else if (this.kandangLoading) e.kuota = 'Tunggu sampai pemeriksaan kandang selesai.';
                    else if (!this.kandang || !this.kandang.tersedia) {
                        e.kuota = (this.kandang && this.kandang.pesan) || 'Ketersediaan kandang belum bisa dipastikan. Ubah tanggal.';
                    } else if (!f.setuju_syarat) {
                        e.setuju_syarat = 'Centang persetujuan syarat penitipan terlebih dahulu.';
                    }
                }
            }

            if (n === 3 && f.catatan_keluhan.length > 1000) {
                e.catatan_keluhan = 'Catatan maksimal 1000 karakter.';
            }

            this.errors = e;
            return Object.keys(e).length === 0;
        },

        /* ------------------------------------------------------------ ketersediaan (real-time) */

        async muatSlot() {
            this.slots = [];
            this.slotsMsg = '';
            if (this.form.kategori !== 'grooming' || !this.form.tanggal_mulai) return;

            const token = ++this._tokenSlot;
            this.slotsLoading = true;
            this.libur = '';
            try {
                const { data } = await mintaJson(this.cfg.urls.slot, {
                    params: { tanggal: this.form.tanggal_mulai },
                });
                if (token !== this._tokenSlot) return;

                this.slots = Array.isArray(data.slots) ? data.slots : [];
                this.libur = data.libur || '';
                if (this.libur) {
                    this.slotsMsg = 'Toko tutup pada tanggal ini (' + this.libur + '). Pilih tanggal lain.';
                } else if (!this.slots.length) {
                    this.slotsMsg = 'Belum ada jam operasional yang diatur. Hubungi admin lewat WhatsApp.';
                } else if (!this.slots.some((s) => s.tersedia)) {
                    this.slotsMsg = 'Semua jam pada tanggal ini sudah penuh, ditutup, atau lewat. Coba tanggal lain.';
                }
            } catch (err) {
                if (token !== this._tokenSlot) return;
                this.slotsMsg = pesanGalat(err, 'Jam tidak bisa dimuat. Periksa koneksi, lalu pilih tanggal lagi.');
            } finally {
                if (token === this._tokenSlot) this.slotsLoading = false;
            }
        },

        async cekKandang() {
            const f = this.form;
            this.kandang = null;
            if (f.kategori !== 'penitipan' || !f.pet_id || this.hotelTidakTersedia || !f.tanggal_mulai || !f.tanggal_selesai || this.malam < 1) {
                return;
            }

            const token = ++this._tokenKandang;
            this.kandangLoading = true;
            try {
                const { data } = await mintaJson(this.cfg.urls.kandang, {
                    params: { pet_id: f.pet_id, check_in: f.tanggal_mulai, check_out: f.tanggal_selesai },
                });
                if (token !== this._tokenKandang) return;
                this.kandang = data;
            } catch (err) {
                if (token !== this._tokenKandang) return;
                this.kandang = {
                    tersedia: false,
                    pesan: pesanGalat(err, 'Ketersediaan kandang tidak bisa diperiksa. Periksa koneksi lalu coba lagi.'),
                };
            } finally {
                if (token === this._tokenKandang) this.kandangLoading = false;
            }
        },

        /* ------------------------------------------------------------ kirim reservasi */

        payload() {
            const f = this.form;
            const dasar = {
                pet_id: f.pet_id,
                service_id: f.service_id,
                tanggal_mulai: f.tanggal_mulai,
                keluhan_tags: f.keluhan_tags,
                catatan_keluhan: f.catatan_keluhan,
            };
            return f.kategori === 'grooming'
                ? { ...dasar, jam_slot: f.jam_slot }
                : { ...dasar, tanggal_selesai: f.tanggal_selesai, setuju_syarat: f.setuju_syarat ? 1 : 0 };
        },

        async kirim() {
            if (this.submitting) return;
            // periksa ulang semua langkah: pengguna bisa saja mengubah data lalu langsung ke ringkasan
            for (const n of [1, 2, 3]) {
                if (!this.validasiLangkah(n)) {
                    this.step = n;
                    this.pesanUmum = 'Ada isian yang perlu dilengkapi.';
                    return;
                }
            }

            this.submitting = true;
            this.pesanUmum = '';
            this.errors = {};
            try {
                const { data } = await mintaJson(this.cfg.urls.store, { method: 'POST', body: this.payload() });
                // Tetap submitting=true sampai halaman berpindah, supaya tombol tidak bisa ditekan dua kali.
                window.location.href = data.redirect;
            } catch (err) {
                this.submitting = false;
                this.tanganiError(err);
            }
        },

        tanganiError(err) {
            const res = err.response;

            if (res && res.status === 422 && res.data && res.data.errors) {
                // "keluhan_tags.0" => "keluhan_tags"; ambil pesan pertama tiap field
                const peta = {};
                Object.entries(res.data.errors).forEach(([kunci, pesan]) => {
                    peta[kunci.replace(/\.\d+$/, '')] = pesan[0];
                });
                this.errors = peta;

                this.step = Math.min(...Object.keys(peta).map((k) => LANGKAH_FIELD[k] || 2));
                this.pesanUmum = 'Ada data yang perlu diperbaiki. Periksa isian yang bertanda merah.';

                // kuota berubah saat form diisi: segarkan tampilan ketersediaan
                if (peta.jam_slot) {
                    this.form.jam_slot = '';
                    this.muatSlot();
                }
                if (peta.kuota) this.cekKandang();
                this.gulir();
                return;
            }

            if (res && (res.status === 401 || res.status === 419)) {
                this.pesanUmum = 'Sesi Anda sudah berakhir. Muat ulang halaman ini dan masuk kembali.';
            } else if (res && res.status === 429) {
                this.pesanUmum = 'Terlalu banyak percobaan. Tunggu satu menit, lalu kirim lagi.';
            } else if (res && res.status >= 500) {
                this.pesanUmum = 'Reservasi belum tersimpan karena server mengalami gangguan (' + res.status + '). Coba lagi sebentar lagi.';
            } else {
                this.pesanUmum = 'Reservasi belum terkirim. Periksa koneksi internet Anda, lalu coba lagi.';
            }
        },
    }));
});

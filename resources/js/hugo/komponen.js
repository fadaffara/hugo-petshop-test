import {
    rupiah, angka, ukuran, LABEL_UKURAN, tambahHari, selisihHari, hariIni, jumlahHari, hitungDp,
    infoTanggal, tanggalPendek, mintaJson,
} from './alat';

export default function daftarKomponen(Alpine) {
    Alpine.magic('rupiah', () => rupiah);

    /* ---------- Hitung mundur batas bayar ---------- */
    Alpine.data('hitungMundur', (detik) => ({
        sisa: Math.max(0, Number(detik) || 0),
        init() {
            this.t = setInterval(() => {
                this.sisa = Math.max(0, this.sisa - 1);
                if (this.sisa === 0) clearInterval(this.t);
            }, 1000);
        },
        destroy() { clearInterval(this.t); },
        get teks() {
            if (this.sisa <= 0) return 'Lewat batas';
            const j = Math.floor(this.sisa / 3600);
            const m = Math.floor((this.sisa % 3600) / 60);
            const s = this.sisa % 60;
            return (j ? j + ':' + String(m).padStart(2, '0') : m) + ':' + String(s).padStart(2, '0');
        },
    }));

    /* ---------- Unggah gambar dengan pratinjau & seret-lepas ---------- */
    Alpine.data('unggah', (maksMb = 3) => ({
        nama: '', ukuranTeks: '', pratinjau: null, galat: '', seret: false,
        pilih(e) { this.set(e.target.files[0]); },
        lepas(e) {
            this.seret = false;
            const f = e.dataTransfer.files[0];
            if (!f) return;
            const dt = new DataTransfer();
            dt.items.add(f);
            this.$refs.berkas.files = dt.files;
            this.set(f);
        },
        set(f) {
            this.galat = '';
            if (!f) { this.reset(); return; }
            if (!f.type.startsWith('image/')) { this.galat = 'File harus gambar JPG/PNG.'; this.reset(true); return; }
            if (f.size > maksMb * 1024 * 1024) { this.galat = `Ukuran maksimal ${maksMb} MB.`; this.reset(true); return; }
            this.nama = f.name;
            this.ukuranTeks = f.size > 1048576 ? (f.size / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.round(f.size / 1024) + ' KB';
            if (this.pratinjau) URL.revokeObjectURL(this.pratinjau);
            this.pratinjau = URL.createObjectURL(f);
        },
        reset(simpanGalat = false) {
            if (this.$refs.berkas) this.$refs.berkas.value = '';
            this.nama = ''; this.pratinjau = null;
            if (!simpanGalat) this.galat = '';
        },
        get ada() { return !!this.nama; },
    }));

    /* ---------- Modal ketersediaan di landing ---------- */
    Alpine.data('cekJadwal', (url) => ({
        terbuka: false, mode: 'grooming', memuat: false, galat: '', hari: [],
        async tampil(mode) {
            this.mode = mode; this.terbuka = true; this.galat = '';
            if (this.hari.length) return;
            this.memuat = true;
            try { this.hari = (await mintaJson(url)).hari; } catch (e) { this.galat = e.message; }
            this.memuat = false;
        },
    }));

    /* ---------- Form reservasi pelanggan (4 langkah) ---------- */
    Alpine.data('reservasi', (cfg) => ({
        langkah: 1,
        layanan: cfg.awal.layanan,
        pets: cfg.pets,
        paket: cfg.paket,
        petId: cfg.awal.pet,
        paketId: null,
        tanggal: null,
        jam: null,
        slot: [], slotMemuat: false, slotGalat: '', slotTutup: false, slotAlasan: '',
        hariMulai: hariIni(),
        checkIn: null, checkOut: null, jamCheckout: cfg.jadwal.checkout,
        malam: {}, malamMemuat: false, malamGalat: '',
        skrining: { kondisi_sehat: '1', vaksin_valid: '1', ada_kutu: '0', galak_agresif: '0' },
        catatan: '',
        setuju: false,
        opsiBayar: 'dp',
        metode: 'qris',
        galatLangkah: '',
        kirimMemuat: false,
        // modal tambah anabul
        modalPet: false, petBaru: { jenis_hewan: 'kucing', jenis_kelamin: 'jantan', status_vaksin: 'sudah_vaksin' }, petGalat: {}, petMemuat: false,

        init() {
            if (!this.pet && this.pets.length) this.petId = this.pets[0].id;
            this.isiCatatan();
            this.pilihPaketDefault();
            this.$watch('petId', () => { this.isiCatatan(); this.pilihPaketDefault(); this.malam = {}; });
            this.$watch('layanan', () => { this.pilihPaketDefault(); this.jam = null; this.tanggal = null; this.checkIn = null; this.checkOut = null; });
        },

        get pet() { return this.pets.find((p) => p.id === Number(this.petId)) || null; },
        get daftarPaket() {
            if (this.layanan === 'pet_hotel') return this.paket.filter((p) => p.kategori === 'pet_hotel');
            const jenis = this.pet?.jenis;
            return this.paket.filter((p) => p.kategori === 'grooming' && (!jenis || p.jenis_hewan === 'semua' || p.jenis_hewan === jenis));
        },
        get paketDipilih() { return this.paket.find((p) => p.id === Number(this.paketId)) || null; },
        get mulaiGrooming() { return Math.min(...this.paket.filter((p) => p.kategori === 'grooming').map((p) => p.harga || 0)); },
        get mulaiHotel() {
            const h = this.paket.find((p) => p.kategori === 'pet_hotel');
            return h ? Math.min(...[h.harga_small, h.harga_medium, h.harga_large, h.harga_kucing].filter(Boolean)) : 0;
        },
        pilihPaketDefault() {
            const ada = this.daftarPaket.find((p) => p.id === Number(this.paketId));
            if (!ada) this.paketId = this.daftarPaket[0]?.id ?? null;
        },
        isiCatatan() { this.catatan = this.pet?.catatan || ''; },

        // ----- tarif
        get ukuranPet() { return this.pet ? ukuran(this.pet.jenis, this.pet.berat_kg) : null; },
        get labelUkuran() { return this.ukuranPet ? LABEL_UKURAN[this.ukuranPet] : '—'; },
        /** Preview Langkah 1: tarif per hari (Pet Hotel) atau harga paket grooming termurah untuk anabul ini. */
        get tarifDasar() {
            if (!this.pet || !this.layanan) return null;
            if (this.layanan === 'pet_hotel') {
                const h = this.paket.find((p) => p.kategori === 'pet_hotel');
                const harga = h ? Number(h['harga_' + this.ukuranPet] || 0) : 0;
                return harga ? LABEL_UKURAN[this.ukuranPet].replace(/\s*\(.*\)$/, '') + ' · ' + rupiah(harga) + ' / hari' : null;
            }
            const harga = this.daftarPaket.map((p) => Number(p.harga || 0)).filter(Boolean);
            return harga.length ? 'Mulai ' + rupiah(Math.min(...harga)) : null;
        },
        hargaPaket(p) {
            if (!p) return 0;
            if (p.kategori === 'grooming') return Number(p.harga || 0);
            return Number(p['harga_' + this.ukuranPet] || 0);
        },
        get hargaSatuan() { return this.hargaPaket(this.paketDipilih); },
        get jumlahHari() { return jumlahHari(this.checkIn, this.checkOut, this.jamCheckout, cfg.jadwal.checkout); },
        get total() {
            if (!this.paketDipilih) return 0;
            if (this.layanan === 'pet_hotel') return this.jumlahHari ? this.hargaSatuan * this.jumlahHari : 0;
            return this.hargaSatuan;
        },
        get dpPersenPaket() { return this.paketDipilih ? Number(this.paketDipilih.dp_persen) : 50; },
        get dpNol() { return this.dpPersenPaket === 0; },
        get persenBayar() { return this.opsiBayar === 'lunas' ? 100 : this.dpPersenPaket; },
        get dibayar() { return hitungDp(this.total, this.persenBayar); },
        get sisa() { return Math.max(0, this.total - this.dibayar); },
        dpDari(p) { return hitungDp(this.hargaPaket(p), Number(p.dp_persen)); },

        // ----- ringkasan
        get ringkasJadwal() {
            if (this.layanan === 'grooming') {
                if (!this.tanggal) return '—';
                const i = infoTanggal(this.tanggal);
                return `${i.hari}, ${i.tgl} ${i.bulan}` + (this.jam ? ' · ' + this.jam.replace(':', '.') : '');
            }
            if (!this.checkIn) return '—';
            const a = infoTanggal(this.checkIn);
            if (!this.checkOut) return `${a.tgl} ${a.bulan} · pilih check-out`;
            const b = infoTanggal(this.checkOut);
            return (a.bulan === b.bulan ? `${a.tgl}–${b.tgl} ${b.bulan}` : `${a.tgl} ${a.bulan}–${b.tgl} ${b.bulan}`) + ` · ${this.jumlahHari} hari`;
        },
        get labelPaket() {
            if (!this.paketDipilih) return '—';
            if (this.layanan === 'pet_hotel') return { small: 'Anjing Small', medium: 'Anjing Medium', large: 'Anjing Large', kucing: 'Kucing' }[this.ukuranPet] || '—';
            return this.paketDipilih.nama;
        },

        // ----- tanggal
        get hariStrip() {
            const n = this.layanan === 'grooming' ? 7 : 11;
            return Array.from({ length: n }, (_, i) => tambahHari(this.hariMulai, i));
        },
        info: infoTanggal,
        tanggalPendek,
        geser(n) {
            const baru = tambahHari(this.hariMulai, n);
            if (selisihHari(hariIni(), baru) < 0) { this.hariMulai = hariIni(); } else if (selisihHari(hariIni(), baru) > cfg.jadwal.maks_hari) { return; } else { this.hariMulai = baru; }
            if (this.layanan === 'pet_hotel') this.muatMalam();
        },
        get bisaMundur() { return selisihHari(hariIni(), this.hariMulai) > 0; },

        async pilihTanggal(t) {
            this.tanggal = t; this.jam = null; this.slot = []; this.slotGalat = ''; this.slotMemuat = true;
            try {
                const d = await mintaJson(cfg.url.slot, { params: { tanggal: t } });
                if (this.tanggal !== t) return; // tanggal sudah diganti: jawaban lama diabaikan
                this.slot = d.slot; this.slotTutup = d.tutup; this.slotAlasan = d.alasan || '';
            } catch (e) { if (this.tanggal !== t) return; this.slotGalat = e.message; }
            this.slotMemuat = false;
        },

        async muatMalam() {
            if (!this.pet) return;
            const jenis = this.pet.jenis;
            this.malamMemuat = true; this.malamGalat = '';
            try {
                const d = await mintaJson(cfg.url.kandang, { params: { jenis, dari: this.hariMulai, hari: 14 } });
                if (this.pet?.jenis !== jenis) return; // anabul sudah diganti: kuota kandang jenis lama diabaikan
                const m = { ...this.malam };
                d.malam.forEach((x) => { m[x.tanggal] = x; });
                this.malam = m;
            } catch (e) { this.malamGalat = e.message; }
            this.malamMemuat = false;
        },
        infoMalam(t) { return this.malam[t] || null; },
        klikHariHotel(t) {
            const m = this.infoMalam(t);
            if (!this.checkIn || (this.checkIn && this.checkOut) || selisihHari(this.checkIn, t) <= 0) {
                if (m && (m.tutup || m.sisa <= 0)) { this.malamGalat = 'Tanggal itu tidak bisa dipakai untuk check-in.'; return; }
                this.malamGalat = '';
                this.checkIn = t; this.checkOut = null;
                return;
            }
            if (selisihHari(this.checkIn, t) > cfg.jadwal.maks_menginap) { this.malamGalat = `Maksimal ${cfg.jadwal.maks_menginap} hari menginap.`; return; }
            this.checkOut = t;
            this.malamGalat = this.cekRentang() || '';
        },
        dalamRentang(t) { return this.checkIn && this.checkOut && selisihHari(this.checkIn, t) > 0 && selisihHari(t, this.checkOut) > 0; },
        cekRentang() {
            if (!this.checkIn || !this.checkOut) return null;
            for (let i = 0; i < this.jumlahHari; i++) {
                const t = tambahHari(this.checkIn, i);
                const m = this.infoMalam(t);
                if (m && m.sisa <= 0) { const x = infoTanggal(t); return `Kandang penuh pada ${x.tgl} ${x.bulan}. Pilih tanggal lain.`; }
            }
            return null;
        },

        // ----- navigasi
        validasi(n) {
            if (n === 1) {
                if (!this.pet) return 'Pilih atau tambah anabul dulu.';
                if (!this.paketId) return 'Belum ada paket aktif untuk ' + (this.pet?.jenis || 'anabul ini') + '.';
            }
            if (n === 2) {
                if (!this.paketId) return 'Pilih paket.';
                if (this.layanan === 'grooming' && (!this.tanggal || !this.jam)) return 'Pilih tanggal dan jam grooming.';
                if (this.layanan === 'pet_hotel') {
                    if (!this.checkIn || !this.checkOut) return 'Pilih tanggal check-in lalu tanggal check-out.';
                    const r = this.cekRentang();
                    if (r) return r;
                }
            }
            if (n === 3 && !this.setuju) return 'Centang persetujuan ' + (this.layanan === 'pet_hotel' ? 'syarat penitipan' : 'ketentuan layanan grooming') + ' untuk lanjut.';
            return null;
        },
        lanjut() {
            const g = this.validasi(this.langkah);
            this.galatLangkah = g || '';
            if (g) return;
            if (this.langkah === 3 && this.dpNol) { this.kirim(); return; }
            this.langkah++;
            if (this.langkah === 2 && this.layanan === 'pet_hotel') this.muatMalam();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        kembali() { this.galatLangkah = ''; this.langkah = Math.max(1, this.langkah - 1); },
        keLangkah(n) {
            if (n >= this.langkah) return;
            this.langkah = n; this.galatLangkah = '';
        },
        kirim(denganBukti = false) {
            const bukti = this.$refs.form.querySelector('input[name=bukti]');
            if (denganBukti && !bukti?.files?.length) { this.galatLangkah = 'Upload screenshot bukti bayar dulu, atau pilih "Bayar nanti".'; return; }
            if (!denganBukti && bukti) bukti.value = '';
            this.kirimMemuat = true;
            this.$nextTick(() => this.$refs.form.submit());
        },

        // ----- tambah anabul (modal, AJAX)
        async simpanPet(e) {
            this.petMemuat = true; this.petGalat = {};
            try {
                const d = await mintaJson(cfg.url.pet, { method: 'POST', body: new FormData(e.target) });
                this.pets.push(d.pet);
                this.petId = d.pet.id;
                this.modalPet = false;
                e.target.reset();
                this.petBaru = { jenis_hewan: 'kucing', jenis_kelamin: 'jantan', status_vaksin: 'sudah_vaksin' };
            } catch (err) {
                this.petGalat = err.errors && Object.keys(err.errors).length ? err.errors : { umum: [err.message] };
            }
            this.petMemuat = false;
        },

        rupiah, angka,
    }));

    /* ---------- Admin: tambah reservasi manual ---------- */
    Alpine.data('reservasiManual', (cfg) => ({
        buka: cfg.buka || false,
        sumber: cfg.old.sumber || 'datang_langsung',
        // Tipe pelanggan: walkin (tanpa akun) / terdaftar (akun customer + anabulnya)
        tipe: cfg.old.tipe_pelanggan || 'walkin',
        cari: '', userId: Number(cfg.old.user_id) || null, petId: Number(cfg.old.pet_id) || null,
        nama: cfg.old.nama_pemilik || '', hp: cfg.old.no_hp_pemilik || '', email: cfg.old.email_pemilik || '',
        namaHewan: cfg.old.nama_hewan || '', ras: cfg.old.ras || '', umur: cfg.old.umur || '',
        jenis: cfg.old.jenis_hewan || 'kucing', kelamin: cfg.old.jenis_kelamin || 'jantan', berat: cfg.old.berat_kg || '',
        skr: { kondisi_sehat: '1', vaksin_valid: '1', ada_kutu: '0', galak_agresif: '0' },
        layanan: 'grooming',
        paketId: null,
        tanggal: hariIni(), jam: null, slot: [], slotMemuat: false, slotGalat: '',
        checkIn: hariIni(), checkOut: tambahHari(hariIni(), 1), jamCheckout: cfg.checkout,
        malam: [], malamGalat: '',
        bayar: 'tunai',
        init() {
            this.$watch('layanan', () => { this.paketId = null; this.muat(); });
            this.$watch('jenis', () => { if (this.layanan === 'pet_hotel') this.muatMalam(); });
            this.$watch('buka', (v) => { if (v) this.muat(); });
            this.$watch('tipe', (v) => { if (v === 'walkin') { this.userId = null; this.petId = null; } });
            if (this.buka) this.muat();
        },
        muat() { this.layanan === 'grooming' ? this.muatSlot() : this.muatMalam(); },
        get pelanggan() { return cfg.pelanggan.find((u) => u.id === this.userId) || null; },
        get hasilCari() {
            const q = this.cari.trim().toLowerCase();
            const digit = q.replace(/\D/g, '');
            return cfg.pelanggan.filter((u) => !q || u.nama.toLowerCase().includes(q) || (digit && u.hp.replace(/\D/g, '').includes(digit))).slice(0, 8);
        },
        pilihPelanggan(u) {
            this.userId = u.id; this.petId = null; this.cari = '';
            this.nama = u.nama; this.hp = u.hp; this.email = u.email || '';
        },
        pilihPet(p) {
            if (!p) { this.petId = null; this.namaHewan = ''; this.ras = ''; this.umur = ''; this.berat = ''; return; }
            this.petId = p.id; this.namaHewan = p.nama_hewan; this.jenis = p.jenis_hewan;
            this.kelamin = p.jenis_kelamin || this.kelamin; this.ras = p.ras || ''; this.umur = p.umur || '';
            this.berat = String(p.berat_kg).replace('.', ',');
            this.skr.vaksin_valid = p.status_vaksin === 'sudah_vaksin' ? '1' : '0';
        },
        get daftarPaket() {
            return cfg.paket.filter((p) => p.kategori === this.layanan && (this.layanan === 'pet_hotel' || p.jenis_hewan === 'semua' || p.jenis_hewan === this.jenis));
        },
        get ukuranHewan() { return ukuran(this.jenis, this.berat); },
        hargaPaket(p) { return p.kategori === 'grooming' ? Number(p.harga || 0) : Number(p['harga_' + this.ukuranHewan] || 0); },
        get hotel() { return cfg.paket.find((p) => p.kategori === 'pet_hotel'); },
        tarifHotel() {
            const h = this.hotel;
            if (!h) return [];
            return ['small', 'medium', 'large', 'kucing'].map((u) => ({ u, label: LABEL_UKURAN[u], harga: h['harga_' + u], dp: hitungDp(h['harga_' + u], h.dp_persen) }));
        },
        get jumlahHari() { return jumlahHari(this.checkIn, this.checkOut, this.jamCheckout, cfg.checkout); },
        get estimasi() {
            if (this.layanan === 'grooming') { const p = cfg.paket.find((x) => x.id === Number(this.paketId)); return p ? this.hargaPaket(p) : 0; }
            return this.hotel ? this.hargaPaket(this.hotel) * this.jumlahHari : 0;
        },
        async muatSlot() {
            if (!this.tanggal) return;
            const t = this.tanggal;
            this.slotMemuat = true; this.slotGalat = ''; this.jam = null;
            try {
                const slot = (await mintaJson(cfg.url.slot, { params: { tanggal: t } })).slot;
                if (this.tanggal !== t) return; // tanggal sudah diganti: jawaban lama diabaikan
                this.slot = slot;
            } catch (e) { if (this.tanggal !== t) return; this.slotGalat = e.message; }
            this.slotMemuat = false;
        },
        async muatMalam() {
            if (!this.checkIn) return;
            this.malamGalat = '';
            try { this.malam = (await mintaJson(cfg.url.kandang, { params: { jenis: this.jenis, dari: this.checkIn, hari: Math.max(1, this.jumlahHari) } })).malam; } catch (e) { this.malamGalat = e.message; }
        },
        info: infoTanggal,
        rupiah,
    }));

    /* ---------- Admin: modal rekap data ---------- */
    Alpine.data('rekap', (cfg) => ({
        buka: false, rentang: 'bulan', dari: '', sampai: '', grooming: true, petHotel: true, jumlah: null, memuat: false, galat: '',
        init() { this.atur('bulan'); ['dari', 'sampai', 'grooming', 'petHotel'].forEach((k) => this.$watch(k, () => this.hitung())); },
        atur(r) {
            this.rentang = r;
            const t = hariIni();
            const [y, m] = t.split('-').map(Number);
            if (r === 'hari') { this.dari = t; this.sampai = t; }
            if (r === 'minggu') {
                const d = new Date(); const geser = (d.getDay() + 6) % 7;
                this.dari = tambahHari(t, -geser); this.sampai = tambahHari(this.dari, 6);
            }
            if (r === 'bulan') {
                this.dari = `${y}-${String(m).padStart(2, '0')}-01`;
                const akhir = new Date(Date.UTC(y, m, 0)).getUTCDate();
                this.sampai = `${y}-${String(m).padStart(2, '0')}-${String(akhir).padStart(2, '0')}`;
            }
        },
        get params() {
            const q = new URLSearchParams({ dari: this.dari, sampai: this.sampai });
            if (this.grooming) q.append('kategori[]', 'grooming');
            if (this.petHotel) q.append('kategori[]', 'pet_hotel');
            return q.toString();
        },
        get valid() { return this.dari && this.sampai && this.dari <= this.sampai && (this.grooming || this.petHotel); },
        async hitung() {
            if (!this.valid) { this.jumlah = null; this.galat = !this.grooming && !this.petHotel ? 'Pilih minimal satu kategori.' : ''; return; }
            const minta = this.params;
            this.memuat = true; this.galat = '';
            let jumlah = null; let galat = '';
            try { jumlah = (await mintaJson(cfg.url.hitung + '?' + minta)).jumlah; } catch (e) { galat = e.message; }
            // abaikan jawaban lama bila rentang/kategori sudah diganti saat request berjalan
            if (minta !== this.params) return;
            this.jumlah = jumlah; this.galat = galat;
            this.memuat = false;
        },
        unduh(jenis) { if (this.valid) window.location.href = (jenis === 'pdf' ? cfg.url.pdf : cfg.url.xlsx) + '?' + this.params; },
    }));

    /* ---------- Galeri fasilitas landing page (slide utama + filter + thumbnail) ---------- */
    Alpine.data('galeriFasilitas', (kategori, label) => ({
        kategori, label, aktif: 0, semua: false,
        get kat() { return this.kategori[this.aktif]; },
        get jumlah() { return this.kategori.filter((k) => k === this.kat).length; },
        get posisi() { return this.kategori.slice(0, this.aktif + 1).filter((k) => k === this.kat).length; },
        geser(arah) {
            const n = this.kategori.length;
            if (n) this.aktif = (this.aktif + arah + n) % n;
        },
        pilihKat(k) {
            const i = this.kategori.indexOf(k);
            if (i >= 0) this.aktif = i;
        },
    }));
}

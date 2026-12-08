/**
 * Utilitas bersama. Aturan tarif HARUS sama dengan App\Support\Tarif (PHP).
 */
export const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
export const angka = (n) => Number(n || 0).toLocaleString('id-ID');

export const ukuran = (jenis, berat) => {
    if (jenis === 'kucing') return 'kucing';
    const kg = Number(berat) || 0;
    if (kg < 4) return 'small';
    if (kg > 10) return 'large';
    return 'medium';
};

export const LABEL_UKURAN = {
    small: 'Anjing Small (< 4 kg)',
    medium: 'Anjing Medium (4–10 kg)',
    large: 'Anjing Large (> 10 kg)',
    kucing: 'Kucing',
};

const pecah = (s) => s.split('-').map(Number);
export const keUtc = (s) => {
    const [y, m, d] = pecah(s);
    return Date.UTC(y, m - 1, d);
};
export const tambahHari = (s, n) => new Date(keUtc(s) + n * 86400000).toISOString().slice(0, 10);
export const selisihHari = (a, b) => Math.round((keUtc(b) - keUtc(a)) / 86400000);
export const hariIni = () => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

/** Pet Hotel: 1 hari = check-in s/d besok maks jam batas; check-out lewat batas = +1 hari. */
export const jumlahHari = (masuk, keluar, jamKeluar, batas = '12:00') => {
    if (!masuk || !keluar) return 0;
    let h = Math.max(1, selisihHari(masuk, keluar));
    if (jamKeluar && jamKeluar.slice(0, 5) > batas.slice(0, 5)) h += 1;
    return h;
};

export const hitungDp = (total, persen) => Math.floor((Math.max(0, total) * Math.max(0, Math.min(100, persen)) + 99) / 100);

const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
export const infoTanggal = (s) => {
    const [y, m, d] = pecah(s);
    const t = new Date(y, m - 1, d);
    return { hari: HARI[t.getDay()], tgl: d, bulan: BULAN[m - 1], tahun: y, minggu: t.getDay() === 0 };
};
export const tanggalPendek = (s) => {
    if (!s) return '—';
    const i = infoTanggal(s);
    return `${i.hari}, ${i.tgl} ${i.bulan} ${i.tahun}`;
};

export const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

/**
 * fetch JSON ke path RELATIF (aman untuk http/https & host apa pun), cookie sesi ikut,
 * header Accept JSON + CSRF. Melempar Error berisi pesan yang ramah.
 */
export async function mintaJson(url, { method = 'GET', params = null, body = null } = {}) {
    let alamat = url;
    if (params) {
        const q = new URLSearchParams();
        Object.entries(params).forEach(([k, v]) => {
            if (v !== null && v !== undefined && v !== '') q.append(k, v);
        });
        alamat += (alamat.includes('?') ? '&' : '?') + q.toString();
    }
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() };
    let res;
    try {
        res = await fetch(alamat, { method, headers, body, credentials: 'same-origin' });
    } catch (e) {
        throw new Error('Koneksi terputus. Periksa internet lalu coba lagi.');
    }
    let data = null;
    try {
        data = await res.json();
    } catch (e) {
        data = null;
    }
    if (!res.ok) {
        if (res.status === 419) throw new Error('Sesi kedaluwarsa. Muat ulang halaman.');
        if (res.status === 401) throw new Error('Sesi login berakhir. Silakan masuk lagi.');
        if (res.status === 429) throw new Error('Terlalu banyak permintaan. Tunggu sebentar.');
        const pesan = data?.errors ? Object.values(data.errors).flat()[0] : data?.message;
        const err = new Error(pesan || 'Terjadi kesalahan. Coba lagi.');
        err.errors = data?.errors || {};
        throw err;
    }
    return data;
}

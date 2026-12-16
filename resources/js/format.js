// Tanggal dari server berbentuk "YYYY-MM-DD". Diurai manual (bukan new Date("YYYY-MM-DD"))
// agar tidak bergeser sehari akibat zona waktu.
const keTanggal = (teks) => {
    const [tahun, bulan, hari] = String(teks).split('-').map(Number);
    return new Date(tahun, bulan - 1, hari);
};

const panjang = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const lengkap = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
const pendek = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });

export const tanggalPanjang = (teks) => panjang.format(keTanggal(teks));
// Tanpa nama hari: untuk tanggal lahir, tanggal masuk, dan riwayat.
export const tanggalLengkap = (teks) => lengkap.format(keTanggal(teks));
export const tanggalPendek = (teks) => pendek.format(keTanggal(teks));

// Rupiah tanpa desimal: 4250000 -> "Rp 4.250.000"
const idr = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
export const rupiah = (angka) => idr.format(angka);

// Angka satu desimal gaya Indonesia: 90.9 -> "90,9". Dipakai untuk persen dan rata-rata.
const desimalFmt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
export const desimal = (angka) => (angka === null || angka === undefined ? '–' : desimalFmt.format(angka));
export const persenId = (angka) => (angka === null || angka === undefined ? '–' : `${desimalFmt.format(angka)}%`);

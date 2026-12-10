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

// Logika kalender murni (tanpa tampilan), memakai UTC agar hasil tidak bergantung zona waktu perangkat.
// Pekan dimulai hari Senin (kebiasaan di Indonesia).

const dua = (n) => String(n).padStart(2, '0');

/** "2026-12" -> { tahun: 2026, bulan: 12 } */
export const pecahBulan = (kunci) => {
    const [tahun, bulan] = String(kunci).split('-').map(Number);

    return { tahun, bulan };
};

export const kunciBulan = (tahun, bulan) => `${tahun}-${dua(bulan)}`;

export const kunciTanggal = (tahun, bulan, hari) => `${tahun}-${dua(bulan)}-${dua(hari)}`;

/** Jumlah hari pada bulan (bulan 1-12). */
export const hariDalamBulan = (tahun, bulan) => new Date(Date.UTC(tahun, bulan, 0)).getUTCDate();

/** Urutan hari pertama bulan: Senin = 0 ... Minggu = 6. */
export const hariPertama = (tahun, bulan) => (new Date(Date.UTC(tahun, bulan - 1, 1)).getUTCDay() + 6) % 7;

/** Geser bulan: ("2026-12", +1) -> "2027-01"; ("2026-01", -1) -> "2025-12". */
export const geserBulan = (kunci, selisih) => {
    const { tahun, bulan } = pecahBulan(kunci);
    const t = new Date(Date.UTC(tahun, bulan - 1 + selisih, 1));

    return kunciBulan(t.getUTCFullYear(), t.getUTCMonth() + 1);
};

/**
 * Kisi bulan: daftar pekan, tiap pekan 7 sel [Senin..Minggu].
 * Sel di luar bulan bernilai null. Jumlah pekan secukupnya (4-6).
 */
export const susunBulan = (kunci) => {
    const { tahun, bulan } = pecahBulan(kunci);
    const awal = hariPertama(tahun, bulan);
    const jumlah = hariDalamBulan(tahun, bulan);
    const sel = [...Array(awal).fill(null)];

    for (let h = 1; h <= jumlah; h++) sel.push({ hari: h, tanggal: kunciTanggal(tahun, bulan, h) });
    while (sel.length % 7 !== 0) sel.push(null);

    const pekan = [];
    for (let i = 0; i < sel.length; i += 7) pekan.push(sel.slice(i, i + 7));

    return pekan;
};

/** Kegiatan yang berlangsung pada tanggal tertentu (mulai <= tanggal <= selesai; tanpa selesai = satu hari). */
export const kegiatanPadaHari = (daftar, tanggal) =>
    daftar.filter((k) => k.tanggal_mulai <= tanggal && tanggal <= (k.tanggal_selesai ?? k.tanggal_mulai));

const namaBulanFmt = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });

/** "2026-12" -> "Desember 2026" */
export const namaBulan = (kunci) => {
    const { tahun, bulan } = pecahBulan(kunci);

    return namaBulanFmt.format(new Date(tahun, bulan - 1, 1));
};

export const NAMA_HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const bulanSingkatFmt = new Intl.DateTimeFormat('id-ID', { month: 'short', year: '2-digit' });

/** "2026-12" -> "Des 26" (untuk label grafik). */
export const namaBulanSingkat = (kunci) => {
    const { tahun, bulan } = pecahBulan(kunci);

    return bulanSingkatFmt.format(new Date(tahun, bulan - 1, 1)).replace(/\.$/, '');
};

const hitungHari = (tanggal) => {
    const [t, b, h] = String(tanggal).split('-').map(Number);

    return Date.UTC(t, b - 1, h) / 86400000;
};

/** Selisih hari kalender: selisihHari('2026-12-13', '2026-12-20') = 7 (negatif bila sudah lewat). */
export const selisihHari = (dari, ke) => hitungHari(ke) - hitungHari(dari);

/** Keterangan jarak sebuah kegiatan dari hari ini: "Hari ini", "Besok", "7 hari lagi", "Sedang berlangsung". */
export const statusAgenda = (k, hariIni) => {
    const mulai = selisihHari(hariIni, k.tanggal_mulai);

    if (mulai > 1) return `${mulai} hari lagi`;
    if (mulai === 1) return 'Besok';
    if (mulai === 0) return 'Hari ini';

    return 'Sedang berlangsung';
};

/** Jenis agenda: label dan warna (selalu tampil bersama teks, bukan warna saja). */
export const JENIS = {
    ujian: { label: 'Ujian', titik: 'bg-green-700', lencana: 'bg-green-50 text-green-900' },
    kegiatan: { label: 'Kegiatan', titik: 'bg-blue-700', lencana: 'bg-blue-50 text-blue-900' },
    rapat: { label: 'Rapat', titik: 'bg-orange-800', lencana: 'bg-orange-50 text-orange-900' },
};

export const jamAgenda = (k) =>
    k.jam_mulai ? `${[k.jam_mulai, k.jam_selesai].filter(Boolean).join('–').replaceAll(':', '.')} WIB` : '';

/** Libur nasional dan cuti bersama (SKB 3 Menteri 2027). Tambahkan tahun baru di sini. */
export const LIBUR = {
    '2026-12-24': 'Cuti bersama Natal',
    '2026-12-25': 'Natal',
    '2027-01-01': 'Tahun Baru Masehi',
    '2027-01-05': 'Isra Mikraj',
    '2027-02-05': 'Cuti bersama Imlek',
    '2027-02-06': 'Tahun Baru Imlek',
    '2027-03-08': 'Nyepi',
    '2027-03-09': 'Cuti bersama Idulfitri',
    '2027-03-10': 'Idulfitri',
    '2027-03-11': 'Idulfitri',
    '2027-03-12': 'Cuti bersama Idulfitri',
    '2027-03-15': 'Cuti bersama Idulfitri',
    '2027-03-25': 'Cuti bersama Wafat Yesus Kristus',
    '2027-03-26': 'Wafat Yesus Kristus',
    '2027-03-28': 'Paskah',
    '2027-05-01': 'Hari Buruh',
    '2027-05-06': 'Kenaikan Yesus Kristus',
    '2027-05-17': 'Iduladha',
    '2027-05-18': 'Cuti bersama Iduladha',
    '2027-05-19': 'Cuti bersama Waisak',
    '2027-05-20': 'Waisak',
    '2027-06-01': 'Hari Lahir Pancasila',
    '2027-06-06': 'Tahun Baru Islam',
    '2027-08-15': 'Maulid Nabi',
    '2027-08-17': 'Hari Kemerdekaan',
    '2027-12-24': 'Cuti bersama Natal',
    '2027-12-25': 'Natal',
    '2027-12-26': 'Isra Mikraj',
};

// Kalender Hijriah Umm al-Qura; bisa selisih sehari dari penetapan pemerintah.
const hijriah = (opsi) => (t) => new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', opsi).format(new Date(`${t}T00:00:00`));
export const tanggalHijriah = hijriah({ day: 'numeric', month: 'long', year: 'numeric' });
export const hariHijriah = hijriah({ day: 'numeric' });

const bulanHijriah = hijriah({ month: 'long', year: 'numeric' });
/** Bulan Hijriah yang tercakup dalam satu bulan Masehi ("YYYY-MM"). */
export const rentangHijriah = (bulan) => {
    const [y, m] = bulan.split('-').map(Number);
    const akhir = String(new Date(y, m, 0).getDate()).padStart(2, '0');
    return [...new Set([bulanHijriah(`${bulan}-01`), bulanHijriah(`${bulan}-${akhir}`)])].join(' – ');
};

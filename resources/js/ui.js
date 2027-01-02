// Kelas Tailwind yang dipakai bersama oleh banyak formulir. Tinggi 48 px (>= 44 px) dan teks 16 px.
export const kelasInput =
    'h-12 w-full rounded-lg border border-slate-300 bg-white px-3 text-base text-slate-900 focus:border-aksen focus:outline-2 focus:outline-aksen';

export const kelasTombolUtama =
    'inline-flex h-12 items-center justify-center gap-2 rounded-lg bg-aksen-gelap px-5 text-base font-semibold text-white hover:bg-aksen disabled:opacity-60';

export const kelasTombolTepi =
    'inline-flex h-12 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 text-base font-semibold text-slate-800 hover:bg-slate-50';

export const labelHubungan = { ayah: 'Ayah', ibu: 'Ibu', wali: 'Wali' };

// ---------- Navigasi "Kembali ke halaman asal" ----------
// Tautan antar-halaman (mis. dari detail kelas ke detail guru) membawa ?dari=<alamat halaman asal>.
// Tombol Kembali di halaman tujuan memakainya, sehingga kembali ke tempat Anda datang,
// bukan selalu ke daftarnya sendiri.

/** Tambahkan ?dari=<alamat sekarang> pada tautan. */
export const tautanDari = (href, urlSekarang) =>
    `${href}${href.includes('?') ? '&' : '?'}dari=${encodeURIComponent(urlSekarang)}`;

/** Hanya menerima alamat internal di bawah /admin/ (mencegah tautan ke situs lain). */
export const dariAman = (teks) => {
    if (typeof teks !== 'string') return null;
    if (teks.includes('//') || teks.includes('..')) return null;
    return /^\/admin\/[A-Za-z0-9\-_/]*(\?[A-Za-z0-9\-_=&%.]*)?$/.test(teks) ? teks : null;
};

/** Baca parameter "dari" dari alamat halaman sekarang (page.url). */
export const bacaDari = (url) => {
    const i = url.indexOf('?');
    if (i === -1) return null;
    return dariAman(new URLSearchParams(url.slice(i + 1)).get('dari'));
};

const POLA_LABEL = [
    [/^\/admin\/dashboard/, 'Kembali ke dashboard'],
    [/\/ubah(\?|$)/, 'Kembali ke formulir'],
    [/^\/admin\/guru\/kelas\/\d+/, 'Kembali ke detail kelas'],
    [/^\/admin\/guru\/kelas(\?|$)/, 'Kembali ke daftar kelas'],
    [/^\/admin\/guru\/\d+/, 'Kembali ke detail guru'],
    [/^\/admin\/guru(\?|$)/, 'Kembali ke daftar guru'],
    [/^\/admin\/murid\/\d+/, 'Kembali ke detail murid'],
    [/^\/admin\/murid(\?|$)/, 'Kembali ke daftar murid'],
    [/^\/admin\/wali-murid\/\d+/, 'Kembali ke detail wali'],
    [/^\/admin\/wali-murid(\?|$)/, 'Kembali ke daftar wali'],
];

export const labelKembali = (tujuan) => POLA_LABEL.find(([pola]) => pola.test(tujuan))?.[1] ?? 'Kembali';

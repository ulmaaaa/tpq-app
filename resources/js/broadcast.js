// Penyusun pesan WhatsApp broadcast. Dipakai pratinjau (formulir) dan tombol kirim (daftar kirim),
// sehingga pesan yang dilihat admin SAMA dengan pesan yang dibuka di WhatsApp.

/** Sapaan menurut hubungan wali. */
export const sapaan = (hubungan) => ({ ayah: 'Bapak', ibu: 'Ibu' })[hubungan] ?? 'Bapak/Ibu';

/** Pesan lengkap untuk satu wali. *teks* = huruf tebal di WhatsApp. */
export const susunPesan = ({ judul, isi, namaWali, hubungan, namaTpq }) =>
    `Assalamu'alaikum ${sapaan(hubungan)} ${namaWali},\n\n*${judul}*\n\n${isi}\n\nTerima kasih.\n${namaTpq}`;

/** "08123..." / "+62 812..." / "62812..." -> "62812..." (cermin NomorWa::untukTautan di PHP). */
export const nomorInternasional = (nomor) => {
    let n = String(nomor).replace(/[^0-9+]/g, '');

    if (n.startsWith('+62')) n = '0' + n.slice(3);
    else if (n.startsWith('62')) n = '0' + n.slice(2);
    n = n.replace(/\+/g, '');

    return n.startsWith('0') ? '62' + n.slice(1) : n;
};

export const tautanWa = (nomor, pesan) => `https://wa.me/${nomorInternasional(nomor)}?text=${encodeURIComponent(pesan)}`;

/** Pecah teks menjadi potongan biasa dan tebal (*...*) tanpa memakai v-html, agar aman. */
export const potongTebal = (teks) => {
    const hasil = [];
    const pola = /\*([^*\n]+)\*/g;
    let akhir = 0;
    let cocok;

    while ((cocok = pola.exec(teks)) !== null) {
        if (cocok.index > akhir) hasil.push({ teks: teks.slice(akhir, cocok.index), tebal: false });
        hasil.push({ teks: cocok[1], tebal: true });
        akhir = pola.lastIndex;
    }

    if (akhir < teks.length) hasil.push({ teks: teks.slice(akhir), tebal: false });

    return hasil;
};

/** "2026-12-10 15:04" -> "15.04" */
export const jam = (waktu) => (waktu ? waktu.slice(11, 16).replace(':', '.') : '');

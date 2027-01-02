import { reactive } from 'vue';

export const dialog = reactive({ buka: false, pesan: '', judul: '', ya: '', tidak: '', jawab: null });

/** Pengganti window.confirm(): `if (await konfirmasi('...')) { ... }` */
export const konfirmasi = (pesan, { judul = 'Hapus data?', ya = 'Ya, hapus', tidak = 'Batal' } = {}) =>
    new Promise((selesai) => {
        dialog.jawab?.(false);
        Object.assign(dialog, { buka: true, pesan, judul, ya, tidak, jawab: selesai });
    });

export const jawab = (nilai) => {
    const selesai = dialog.jawab;
    Object.assign(dialog, { buka: false, jawab: null });
    selesai?.(nilai);
};

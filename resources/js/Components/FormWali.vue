<script setup>
import FormField from './FormField.vue';
import { kelasInput } from '../ui';

// Lima isian data wali. Dipakai untuk "ubah wali saat ini" dan "tambah wali baru" pada formulir murid.
defineProps({ errors: { type: Object, default: () => ({}) } });
const wali = defineModel({ type: Object, required: true });
</script>

<template>
    <div class="grid gap-4 md:grid-cols-2">
        <FormField label="Nama wali" untuk="wali_nama" :error="errors['wali.nama']" wajib>
            <input id="wali_nama" v-model="wali.nama" type="text" maxlength="100" :class="kelasInput" />
        </FormField>
        <FormField label="Hubungan dengan murid" untuk="wali_hubungan" :error="errors['wali.hubungan']" wajib>
            <select id="wali_hubungan" v-model="wali.hubungan" :class="kelasInput">
                <option value="ayah">Ayah</option>
                <option value="ibu">Ibu</option>
                <option value="wali">Wali</option>
            </select>
        </FormField>
        <FormField
            label="Nomor WhatsApp"
            untuk="wali_no_wa"
            :error="errors['wali.no_wa']"
            hint="Dipakai untuk mengirim pengumuman. Contoh: 081234567890."
            wajib
        >
            <input id="wali_no_wa" v-model="wali.no_wa" type="tel" inputmode="tel" maxlength="20" :class="kelasInput" />
        </FormField>
        <FormField label="Pekerjaan" untuk="wali_pekerjaan" :error="errors['wali.pekerjaan']">
            <input id="wali_pekerjaan" v-model="wali.pekerjaan" type="text" maxlength="100" :class="kelasInput" />
        </FormField>
        <div class="md:col-span-2">
            <FormField label="Alamat wali" untuk="wali_alamat" :error="errors['wali.alamat']">
                <input id="wali_alamat" v-model="wali.alamat" type="text" maxlength="500" :class="kelasInput" />
            </FormField>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { TrendingDown, TrendingUp } from 'lucide-vue-next';
import { rupiah } from '../format';
import { namaBulanSingkat } from '../kalender';

// Grafik batang pemasukan vs pengeluaran per bulan, dibuat dengan HTML/CSS agar teksnya tetap 16 px.
// Dua batang dibedakan warna DAN pola (pengeluaran bergaris), dan angka lengkapnya ada pada tabel di bawahnya.
const props = defineProps({
    data: { type: Array, required: true }, // [{ bulan: '2026-12', pemasukan, pengeluaran }]
});

const TINGGI = 160; // px

const terbesar = computed(() => Math.max(0, ...props.data.flatMap((d) => [d.pemasukan, d.pengeluaran])));
const tinggi = (nilai) => (nilai > 0 && terbesar.value > 0 ? Math.max(4, Math.round((nilai / terbesar.value) * TINGGI)) : 0);
const kosong = computed(() => terbesar.value === 0);
</script>

<template>
    <div>
        <ul class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-base text-slate-800" aria-label="Keterangan grafik">
            <li class="flex items-center gap-2">
                <span class="inline-block h-4 w-4 rounded-sm bg-emerald-600" aria-hidden="true" />
                <TrendingUp class="size-4" aria-hidden="true" /> Pemasukan
            </li>
            <li class="flex items-center gap-2">
                <span class="inline-block h-4 w-4 rounded-sm bg-red-700 [background-image:repeating-linear-gradient(45deg,transparent_0_3px,rgba(255,255,255,0.6)_3px_5px)]" aria-hidden="true" />
                <TrendingDown class="size-4" aria-hidden="true" /> Pengeluaran
            </li>
        </ul>

        <p v-if="kosong" class="rounded-lg bg-slate-50 p-4 text-base text-slate-700">Belum ada transaksi pada {{ data.length }} bulan terakhir.</p>

        <div v-else class="flex items-end gap-2 border-b border-slate-300 px-1" :style="{ height: TINGGI + 'px' }" role="img" :aria-label="`Grafik pemasukan dan pengeluaran ${data.length} bulan terakhir. Angka lengkap ada pada tabel di bawah grafik.`">
            <div v-for="d in data" :key="d.bulan" class="flex h-full flex-1 items-end justify-center gap-1">
                <div class="w-1/2 max-w-8 rounded-t-sm bg-emerald-600" :style="{ height: tinggi(d.pemasukan) + 'px' }" />
                <div
                    class="w-1/2 max-w-8 rounded-t-sm bg-red-700 [background-image:repeating-linear-gradient(45deg,transparent_0_3px,rgba(255,255,255,0.6)_3px_5px)]"
                    :style="{ height: tinggi(d.pengeluaran) + 'px' }"
                />
            </div>
        </div>
        <div v-if="!kosong" class="mt-1 flex gap-2 px-1" aria-hidden="true">
            <span v-for="d in data" :key="d.bulan" class="flex-1 text-center text-base text-slate-700">{{ namaBulanSingkat(d.bulan) }}</span>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[420px] text-left text-base">
                <caption class="sr-only">Pemasukan dan pengeluaran per bulan</caption>
                <thead class="text-slate-700">
                    <tr>
                        <th scope="col" class="py-1 pr-3 font-semibold">Bulan</th>
                        <th scope="col" class="py-1 pr-3 text-right font-semibold">Pemasukan</th>
                        <th scope="col" class="py-1 text-right font-semibold">Pengeluaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr v-for="d in data" :key="d.bulan">
                        <th scope="row" class="py-1 pr-3 font-medium text-slate-900">{{ namaBulanSingkat(d.bulan) }}</th>
                        <td class="py-1 pr-3 text-right whitespace-nowrap text-green-900">{{ rupiah(d.pemasukan) }}</td>
                        <td class="py-1 text-right whitespace-nowrap text-red-900">{{ rupiah(d.pengeluaran) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

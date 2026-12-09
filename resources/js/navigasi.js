import {
    LayoutDashboard, Database, Users, UserRound, GraduationCap, Wallet,
    ShoppingBag, Megaphone, CalendarDays, ClipboardCheck, BookOpen, FileText,
} from 'lucide-vue-next';

export const labelPeran = {
    admin: 'Admin',
    kepala: 'Kepala TPQ',
    guru: 'Guru',
};

// Sidebar Admin (desktop). "anak" = submenu.
export const menuAdmin = [
    { label: 'Dashboard', href: '/admin/dashboard', ikon: LayoutDashboard },
    {
        label: 'Data master',
        ikon: Database,
        anak: [
            { label: 'Murid', href: '/admin/murid', ikon: Users },
            { label: 'Wali murid', href: '/admin/wali-murid', ikon: UserRound },
            { label: 'Guru', href: '/admin/guru', ikon: GraduationCap },
        ],
    },
    { label: 'Keuangan', href: '/admin/keuangan', ikon: Wallet },
    { label: 'Penjualan', href: '/admin/penjualan', ikon: ShoppingBag },
    { label: 'Broadcast', href: '/admin/broadcast', ikon: Megaphone },
    { label: 'Kalender', href: '/admin/kalender', ikon: CalendarDays },
    { label: 'Profil', href: '/admin/profil', ikon: UserRound },
];

// Navigasi bawah Guru: 5 item.
export const menuGuru = [
    { label: 'Kelas saya', href: '/guru/kelas-saya', ikon: Users },
    { label: 'Absensi', href: '/guru/absensi', ikon: ClipboardCheck },
    { label: 'Nilai', href: '/guru/nilai', ikon: BookOpen },
    { label: 'Kalender', href: '/guru/kalender', ikon: CalendarDays },
    { label: 'Profil', href: '/guru/profil', ikon: UserRound },
];

// Navigasi bawah Kepala TPQ: 4 item.
export const menuKepala = [
    { label: 'Dashboard', href: '/kepala/dashboard', ikon: LayoutDashboard },
    { label: 'Laporan', href: '/kepala/laporan', ikon: FileText },
    { label: 'Kalender', href: '/kepala/kalender', ikon: CalendarDays },
    { label: 'Profil', href: '/kepala/profil', ikon: UserRound },
];

// Apakah alamat saat ini berada di bawah href tertentu.
export const sedangDi = (url, href) =>
    url === href || url.startsWith(href + '/') || url.startsWith(href + '?');

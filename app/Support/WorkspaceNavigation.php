<?php

namespace App\Support;

use App\Models\User;
use App\Support\Campus\Modules;
use Illuminate\Support\Facades\Route;

class WorkspaceNavigation
{
    public function groups(User $user): array
    {

        $campusMenus = ['Magang & Beasiswa' => 'opportunities', 'Event & Lomba' => 'events', 'Marketplace Mahasiswa' => 'marketplace', 'Forum Diskusi' => 'forum', 'Hotline Darurat' => 'hotline', 'Pengaturan' => 'settings', 'Anggaran Kos' => 'budget', 'Pengingat Jadwal' => 'reminders'];
        $groups = [
            'Akademik' => [
                ['Dashboard', 'grid', 'dashboard'],
                ['Akademik & IPK', 'calculator', 'academic.semesters.index'],
                ['Manajemen Tugas & Jadwal', 'tasks', 'tasks.index'],
                ['Jadwal Kuliah', 'calendar', 'schedules.index'],
                ['Repositori Catatan Kuliah', 'book', 'notes.index'],
                ['Pengingat Jadwal', 'bell', false],
            ],
            'Kehidupan kampus' => [
                ['Magang & Beasiswa', 'briefcase', false],
                ['Event & Lomba', 'trophy', false],
                ['Marketplace Mahasiswa', 'bag', false],
                ['Anggaran Kos', 'wallet', false],
                ['Forum Diskusi', 'chat', false],
            ],
            'Akun & bantuan' => [
                ['Hotline Darurat', 'phone', false],
                ['Pengaturan', 'settings', false],
            ],
        ];
        if ($user->isAdmin()) {
            $groups = [
                'Ringkasan' => [
                    ['Panel admin', 'grid', 'admin.dashboard'],
                    ['Dashboard', 'grid', 'dashboard'],
                ],
                'Kelola mahasiswa' => [
                    ['Akademik mahasiswa', 'book', 'admin.students.index'],
                    ['Penugasan mahasiswa', 'tasks', 'admin.assignments.index'],
                ],
                'Kelola kampus' => [
                    ['Magang & Beasiswa', 'briefcase', false],
                    ['Event & Lomba', 'trophy', false],
                    ['Marketplace Mahasiswa', 'bag', false],
                    ['Forum Diskusi', 'chat', false],
                    ['Hotline Darurat', 'phone', false],
                    ['Moderasi konten', 'chat', 'admin.moderation.index'],
                    ['Laporan dan koreksi', 'chat', 'admin.reviews.index'],
                    ['Riwayat administrasi', 'clock', 'admin.audit.index'],
                ],
                'Pribadi' => [
                    ['Manajemen Tugas & Jadwal', 'tasks', 'tasks.index'],
                    ['Jadwal Kuliah', 'calendar', 'schedules.index'],
                    ['Akademik & IPK', 'calculator', 'academic.semesters.index'],
                    ['Repositori Catatan Kuliah', 'book', 'notes.index'],
                    ['Pengingat Jadwal', 'bell', false],
                    ['Anggaran Kos', 'wallet', false],
                ],
                'Pengaturan' => [['Pengaturan', 'settings', false]],
            ];
        }
        $displayLabels = ['Manajemen Tugas & Jadwal' => 'Tugas', 'Jadwal Kuliah' => 'Jadwal kuliah', 'Repositori Catatan Kuliah' => 'Catatan', 'Marketplace Mahasiswa' => 'Marketplace', 'Forum Diskusi' => 'Forum', 'Hotline Darurat' => 'Kontak darurat'];
        if ($user->isAdmin()) {
            $displayLabels = array_replace($displayLabels, ['Panel admin' => 'Ringkasan admin', 'Dashboard' => 'Ringkasan kuliah saya', 'Manajemen Tugas & Jadwal' => 'Tugas saya', 'Jadwal Kuliah' => 'Jadwal saya', 'Akademik & IPK' => 'Akademik saya']);
        }
        $resolved = [];
        foreach ($groups as $group => $items) {
            foreach ($items as [$label, $icon, $destination]) {
                $campusKey = $campusMenus[$label] ?? null;
                if ($campusKey && Modules::ready($campusKey)) {
                    $destination = Modules::ALL[$campusKey][2];
                }
                $resolved[$group][] = [
                    'label' => $displayLabels[$label] ?? $label, 'original' => $label, 'icon' => $icon,
                    'destination' => $destination,
                    'unavailable' => $campusKey ? 'Menunggu migration' : 'Segera Hadir',
                ];
            }
        }

        return $resolved;
    }

    public function searchItems(User $user): array
    {
        $items = [];
        foreach ($this->groups($user) as $group => $menus) {
            foreach ($menus as $menu) {
                $route = $menu['destination'];
                if (! $route || ! Route::has($route)) {
                    continue;
                }
                $items[$route] ??= [
                    'label' => $menu['label'], 'href' => route($route), 'group' => $group,
                    'keywords' => $menu['original'].' '.$this->aliases($route),
                ];
            }
        }
        $items['notifications.index'] = ['label' => 'Notifikasi', 'href' => route('notifications.index'), 'group' => 'Akun', 'keywords' => 'pemberitahuan pengingat deadline'];
        $items['academic.simulator'] = ['label' => 'Simulator Target IPK', 'href' => route('academic.simulator'), 'group' => 'Akademik', 'keywords' => 'simulasi target nilai ip semester kalkulator'];

        return array_values($items);
    }

    private function aliases(string $route): string
    {
        return match ($route) {
            'dashboard' => 'beranda ringkasan home',
            'tasks.index' => 'tugas deadline kanban pekerjaan',
            'schedules.index' => 'jadwal kuliah kelas kalender',
            'notes.index' => 'catatan materi notes repositori',
            'academic.semesters.index' => 'akademik ipk ip semester sks nilai mata kuliah',
            'campus.hotline' => 'kontak darurat hotline telepon bantuan emergency',
            'campus.settings' => 'pengaturan akun profil password sandi keamanan tema privasi',
            'campus.budget' => 'anggaran kos pengeluaran pemasukan uang keuangan budget',
            'campus.opportunities' => 'magang beasiswa peluang lowongan kerja internship',
            'campus.events' => 'event lomba acara kegiatan kompetisi',
            'campus.marketplace' => 'marketplace barang beli jual pasar',
            'campus.forum' => 'forum diskusi topik balasan',
            'campus.reminders' => 'pengingat jadwal kelas reminder',
            'admin.students.index' => 'admin mahasiswa akademik semester nilai',
            'admin.assignments.index' => 'admin tugas resmi penugasan mahasiswa',
            default => '',
        };
    }
}

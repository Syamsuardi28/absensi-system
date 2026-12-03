<script setup>
import AppShell from '../components/layout/AppShell.vue'
import {
  HomeIcon, QrCodeIcon, ClockIcon,
  DocumentTextIcon, UsersIcon, AcademicCapIcon, BookOpenIcon,
  CalendarDaysIcon, FolderOpenIcon, ChartBarIcon, ArchiveBoxIcon,
  ShieldCheckIcon, ChatBubbleLeftRightIcon,
} from '@heroicons/vue/24/outline'

const menuGroups = [
  {
    items: [
      { name: 'Dashboard', to: '/dashboard', icon: HomeIcon },
      { name: 'Scan Absensi', to: '/attendance/scan', icon: QrCodeIcon },
      { name: 'Riwayat Absensi', to: '/attendance/history', icon: ClockIcon },
    ],
  },
  {
    label: 'Master Data',
    items: [
      { name: 'Data Siswa', to: '/master/students', icon: UsersIcon },
      { name: 'Data Guru', to: '/master/teachers', icon: AcademicCapIcon },
      { name: 'Data Kelas', to: '/master/classes', icon: FolderOpenIcon },
      { name: 'Mata Pelajaran', to: '/master/subjects', icon: BookOpenIcon },
      { name: 'Jadwal', to: '/master/schedules', icon: CalendarDaysIcon },
      { name: 'Tahun Ajaran', to: '/master/school-years', icon: ArchiveBoxIcon },
    ],
  },
  {
    label: 'Manajemen',
    items: [
      { name: 'Kelola QR', to: '/qr/manage', icon: QrCodeIcon },
      { name: 'Laporan', to: '/reports', icon: ChartBarIcon },
    ],
  },
  {
    label: 'Izin',
    items: [
      { name: 'Pengajuan Izin', to: '/leave/request', icon: DocumentTextIcon },
      { name: 'Approval Izin', to: '/leave/approval', icon: DocumentTextIcon },
    ],
  },
  {
    label: 'Sistem',
    items: [
      { name: 'Template Notifikasi', to: '/settings/notification-templates', icon: ChatBubbleLeftRightIcon },
      { name: 'Audit Log', to: '/audit-logs', icon: ShieldCheckIcon },
    ],
  },
]
</script>

<template>
  <AppShell :groups="menuGroups" clock-id="admin-clock">
    <slot />
  </AppShell>
</template>

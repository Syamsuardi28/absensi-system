<script setup>
import AppShell from '../components/layout/AppShell.vue'
import {
  HomeIcon, QrCodeIcon, ClockIcon,
  DocumentTextIcon, UsersIcon,
} from '@heroicons/vue/24/outline'

const menuGroups = [
  {
    items: [
      { name: 'Dashboard', to: '/dashboard', icon: HomeIcon },
      { name: 'Scan Absensi', to: '/attendance/scan', icon: QrCodeIcon },
      { name: 'Riwayat', to: '/attendance/history', icon: ClockIcon },
      { name: 'Pengajuan Izin', to: '/leave/request', icon: DocumentTextIcon },
    ],
  },
  {
    label: 'Guru',
    items: [
      { name: 'Absensi Sesi', to: '/attendance/session', icon: QrCodeIcon },
      { name: 'Approval Izin', to: '/leave/approval', icon: DocumentTextIcon },
      { name: 'Laporan', to: '/reports', icon: UsersIcon },
    ],
  },
]
</script>

<template>
  <AppShell :groups="menuGroups" clock-id="teacher-clock">
    <slot />
  </AppShell>
</template>

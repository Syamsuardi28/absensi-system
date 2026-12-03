<script setup>
import AppShell from '../components/layout/AppShell.vue'
import {
  HomeIcon, QrCodeIcon, ClockIcon, DocumentTextIcon,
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
]
</script>

<template>
  <AppShell :groups="menuGroups" clock-id="student-clock" brand-subtitle="Ruang Siswa">
    <slot />
  </AppShell>
</template>

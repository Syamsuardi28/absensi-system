<script setup>
import { ref, onMounted, computed } from 'vue'
import { useDashboardStore } from '../../stores/dashboard'
import { useAuthStore } from '../../stores/auth'
import qrApi from '../../api/modules/qr'
import AdminLayout from '../../layouts/AdminLayout.vue'
import TeacherLayout from '../../layouts/TeacherLayout.vue'
import StudentLayout from '../../layouts/StudentLayout.vue'
import StatusBadge from '../../components/common/StatusBadge.vue'
import BaseModal from '../../components/common/BaseModal.vue'
import {
  CheckCircleIcon,
  ClockIcon,
  DocumentTextIcon,
  ExclamationTriangleIcon,
  XCircleIcon,
  UsersIcon,
  QrCodeIcon,
} from '@heroicons/vue/24/outline'

const dashboard = useDashboardStore()
const auth = useAuthStore()

const layout = computed(() => {
  if (auth.isAdmin) return AdminLayout
  if (auth.isTeacher) return TeacherLayout
  return StudentLayout
})

const showMyQr = ref(false)
const myQr = ref(null)
const loadingQr = ref(false)

onMounted(() => {
  dashboard.fetchSummary()
})

async function openMyQr() {
  showMyQr.value = true
  if (myQr.value) return
  loadingQr.value = true
  try {
    const { data } = await qrApi.my()
    myQr.value = data.data
  } catch {
    myQr.value = null
  } finally {
    loadingQr.value = false
  }
}

const statsCards = [
  { label: 'Hadir', key: 'hadir', icon: CheckCircleIcon, bg: 'bg-emerald-50', iconBg: 'bg-emerald-100', iconColor: 'text-emerald-600', ring: 'ring-emerald-500/20' },
  { label: 'Terlambat', key: 'terlambat', icon: ClockIcon, bg: 'bg-amber-50', iconBg: 'bg-amber-100', iconColor: 'text-amber-600', ring: 'ring-amber-500/20' },
  { label: 'Izin', key: 'izin', icon: DocumentTextIcon, bg: 'bg-blue-50', iconBg: 'bg-blue-100', iconColor: 'text-blue-600', ring: 'ring-blue-500/20' },
  { label: 'Sakit', key: 'sakit', icon: ExclamationTriangleIcon, bg: 'bg-purple-50', iconBg: 'bg-purple-100', iconColor: 'text-purple-600', ring: 'ring-purple-500/20' },
  { label: 'Alpa', key: 'alpa', icon: XCircleIcon, bg: 'bg-red-50', iconBg: 'bg-red-100', iconColor: 'text-red-600', ring: 'ring-red-500/20' },
]
</script>

<template>
  <component :is="layout">
    <div class="mb-8">
      <h1 class="font-display text-3xl text-slate-900 tracking-tight">Dashboard</h1>
      <p class="text-sm text-slate-500 mt-1">Ringkasan kehadiran hari ini</p>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8 stagger">
      <div
        v-for="card in statsCards"
        :key="card.key"
        :class="[card.bg, card.ring, 'rounded-2xl p-5 ring-1']"
      >
        <div :class="[card.iconBg, 'p-2 rounded-lg inline-flex mb-3']">
          <component :is="card.icon" :class="[card.iconColor, 'w-5 h-5']" />
        </div>
        <p class="font-display text-3xl text-slate-900 tracking-tight">
          {{ dashboard.summary?.today?.[card.key] ?? 0 }}
        </p>
        <p class="text-sm text-slate-500 mt-1">{{ card.label }}</p>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
      <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="font-display text-lg text-slate-900 mb-4">Absensi Terbaru Hari Ini</h2>
        <div
          v-if="!dashboard.summary?.recent_attendances?.length"
          class="flex flex-col items-center justify-center py-12"
        >
          <ClockIcon class="w-12 h-12 text-slate-300 mb-3" />
          <p class="text-sm text-slate-400">Belum ada absensi hari ini.</p>
        </div>
        <ul v-else class="divide-y divide-slate-100">
          <li
            v-for="item in dashboard.summary.recent_attendances.slice(0, 10)"
            :key="item.id"
            class="flex items-center justify-between py-3 first:pt-0 last:pb-0"
          >
            <div class="flex items-center gap-3">
              <div class="w-9 h-9 bg-slate-100 rounded-full flex items-center justify-center shrink-0">
                <span class="text-xs font-bold text-slate-600">{{ item.name?.charAt(0)?.toUpperCase() || '?' }}</span>
              </div>
              <div class="min-w-0">
                <p class="text-sm font-medium text-slate-900 truncate">{{ item.name }}</p>
                <p class="text-xs text-slate-500 font-mono">{{ item.time }}</p>
              </div>
            </div>
            <StatusBadge :variant="item.status">{{ item.status_label }}</StatusBadge>
          </li>
        </ul>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <h2 class="font-display text-lg text-slate-900 mb-4">Informasi Umum</h2>
        <div class="space-y-4">
          <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl">
            <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center shrink-0">
              <UsersIcon class="w-5 h-5 text-blue-600" />
            </div>
            <div>
              <p class="text-2xl font-display text-slate-900 tracking-tight">{{ dashboard.summary?.total_students ?? 0 }}</p>
              <p class="text-xs text-slate-500">Total Siswa Terdaftar</p>
            </div>
          </div>
          <div class="p-4 bg-slate-50 rounded-xl">
            <p class="text-xs text-slate-500 mb-1">Tanggal</p>
            <p class="text-sm font-medium text-slate-900">
              {{ new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}
            </p>
          </div>
          <button
            type="button"
            @click="openMyQr"
            class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 text-sm font-medium shadow-sm transition-all"
          >
            <QrCodeIcon class="w-4 h-4" />
            Lihat QR Code Saya
          </button>
        </div>
      </div>
    </div>

    <BaseModal :show="showMyQr" title="QR Code Saya" max-width="max-w-sm" @close="showMyQr = false">
      <div class="text-center">
        <div v-if="loadingQr" class="py-10 flex justify-center">
          <div class="w-8 h-8 border-2 border-blue-600 border-t-transparent rounded-full animate-spin" />
        </div>
        <template v-else-if="myQr">
          <img :src="myQr.qr_image" alt="QR Code Saya" class="mx-auto mb-4 rounded-xl border border-slate-200 max-w-[240px]" />
          <p class="text-xs text-slate-500 mb-4">Tunjukkan QR Code ini saat melakukan scan absensi.</p>
          <a
            :href="myQr.qr_image"
            :download="myQr.qr_image?.startsWith('data:image/svg+xml') ? 'qr-code-saya.svg' : 'qr-code-saya.png'"
            class="inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700 transition-colors"
          >
            Unduh QR
          </a>
        </template>
        <p v-else class="text-sm text-red-600 py-6">Gagal memuat QR Code.</p>
      </div>
    </BaseModal>
  </component>
</template>

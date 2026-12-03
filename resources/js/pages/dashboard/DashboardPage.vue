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

const todayLabel = computed(() =>
  new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
)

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
  { label: 'Hadir', key: 'hadir', icon: CheckCircleIcon, iconBg: 'bg-success-100', iconColor: 'text-success-600' },
  { label: 'Terlambat', key: 'terlambat', icon: ClockIcon, iconBg: 'bg-warning-100', iconColor: 'text-warning-600' },
  { label: 'Izin', key: 'izin', icon: DocumentTextIcon, iconBg: 'bg-slate-200', iconColor: 'text-slate-600' },
  { label: 'Sakit', key: 'sakit', icon: ExclamationTriangleIcon, iconBg: 'bg-slate-200', iconColor: 'text-slate-600' },
  { label: 'Alpa', key: 'alpa', icon: XCircleIcon, iconBg: 'bg-danger-100', iconColor: 'text-danger-600' },
]
</script>

<template>
  <component :is="layout">
    <section class="glass-dark relative mb-6 overflow-hidden rounded-[12px] p-6 text-white sm:p-8">
      <div class="liquid-orb pointer-events-none absolute -right-20 -top-28 h-72 w-72 opacity-60" />
      <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="eyebrow text-slate-300">Ringkasan hari ini</p>
          <h1 class="font-display mt-2 text-3xl leading-tight tracking-tight sm:text-4xl">Dashboard</h1>
          <p class="mt-1 text-sm text-slate-300">Ringkasan kehadiran hari ini</p>
        </div>
        <div class="w-fit rounded-[8px] border border-white/15 bg-white/10 px-4 py-3 text-left sm:text-right">
          <p class="eyebrow text-slate-300">Tanggal</p>
          <p class="font-display mt-1 text-base sm:text-lg">{{ todayLabel }}</p>
        </div>
      </div>
    </section>

    <div class="stagger mb-8 grid grid-cols-2 gap-4 md:grid-cols-5">
      <div
        v-for="card in statsCards"
        :key="card.key"
        class="surface-solid rounded-[12px] p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-slate-300"
      >
        <div :class="[card.iconBg, 'mb-3 inline-flex rounded-[8px] p-2']">
          <component :is="card.icon" :class="[card.iconColor, 'h-5 w-5']" />
        </div>
        <p class="font-display text-3xl leading-none tracking-tight text-ink tabular-nums">
          {{ dashboard.summary?.today?.[card.key] ?? 0 }}
        </p>
        <p class="mt-1.5 text-sm text-slate-500">{{ card.label }}</p>
      </div>
    </div>

    <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
      <div class="surface-solid rounded-[12px] p-6 lg:col-span-2">
        <div class="mb-4 flex items-end justify-between gap-4">
          <div>
            <p class="eyebrow text-slate-500">Arus masuk</p>
            <h2 class="font-display mt-1 text-lg text-ink">Absensi Terbaru Hari Ini</h2>
          </div>
        </div>
        <div
          v-if="!dashboard.summary?.recent_attendances?.length"
          class="flex flex-col items-center justify-center py-12"
        >
          <ClockIcon class="mb-3 h-12 w-12 text-slate-300" />
          <p class="text-sm text-slate-500">Belum ada absensi hari ini.</p>
        </div>
        <ul v-else class="divide-y divide-slate-100">
          <li
            v-for="item in dashboard.summary.recent_attendances.slice(0, 10)"
            :key="item.id"
            class="flex items-center justify-between py-3 first:pt-0 last:pb-0"
          >
            <div class="flex min-w-0 items-center gap-3">
              <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-50">
                <span class="text-xs font-bold text-slate-600">{{ item.name?.charAt(0)?.toUpperCase() || '?' }}</span>
              </div>
              <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-ink">{{ item.name }}</p>
                <p class="font-mono text-xs text-slate-500">{{ item.time }}</p>
              </div>
            </div>
            <StatusBadge :variant="item.status">{{ item.status_label }}</StatusBadge>
          </li>
        </ul>
      </div>

      <div class="surface-solid rounded-[12px] p-6">
        <p class="eyebrow text-slate-500">Ringkasan</p>
        <h2 class="font-display mb-4 mt-1 text-lg text-ink">Informasi Umum</h2>
        <div class="space-y-4">
          <div class="flex items-center gap-4 rounded-[8px] border border-slate-200/70 bg-white/60 p-4">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] border border-slate-200 bg-white/80">
              <UsersIcon class="h-5 w-5 text-slate-600" />
            </div>
            <div>
              <p class="font-display text-2xl leading-none tracking-tight text-ink tabular-nums">{{ dashboard.summary?.total_students ?? 0 }}</p>
              <p class="mt-1 text-xs text-slate-500">Total Siswa Terdaftar</p>
            </div>
          </div>
          <div class="rounded-[8px] border border-slate-200/70 bg-white/60 p-4">
            <p class="eyebrow text-slate-500">Tanggal</p>
            <p class="mt-1.5 text-sm font-medium text-ink">{{ todayLabel }}</p>
          </div>
          <button
            type="button"
            class="flex w-full items-center justify-center gap-2 rounded-full bg-primary-strong px-4 py-2.5 text-sm font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.16)] transition-all duration-150 hover:bg-primary"
            @click="openMyQr"
          >
            <QrCodeIcon class="h-4 w-4" />
            Lihat QR Code Saya
          </button>
        </div>
      </div>
    </div>

    <BaseModal :show="showMyQr" title="QR Code Saya" max-width="max-w-sm" @close="showMyQr = false">
      <div class="text-center">
        <div v-if="loadingQr" class="flex justify-center py-10">
          <div class="h-8 w-8 animate-spin rounded-full border-2 border-primary-strong border-t-transparent" />
        </div>
        <template v-else-if="myQr">
          <img :src="myQr.qr_image" alt="QR Code Saya" class="mx-auto mb-4 max-w-[240px] rounded-[8px] border border-slate-200" />
          <p class="mb-4 text-xs text-slate-500">Tunjukkan QR Code ini saat melakukan scan absensi.</p>
          <a
            :href="myQr.qr_image"
            :download="myQr.qr_image?.startsWith('data:image/svg+xml') ? 'qr-code-saya.svg' : 'qr-code-saya.png'"
            class="inline-flex items-center justify-center rounded-full bg-primary-strong px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-primary"
          >
            Unduh QR
          </a>
        </template>
        <p v-else class="py-6 text-sm text-danger-600">Gagal memuat QR Code.</p>
      </div>
    </BaseModal>
  </component>
</template>

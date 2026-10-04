<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'
import {
  Bars3Icon, XMarkIcon, HomeIcon, QrCodeIcon, ClockIcon,
  DocumentTextIcon, UsersIcon, AcademicCapIcon, BookOpenIcon,
  CalendarDaysIcon, FolderOpenIcon,
  ArrowLeftOnRectangleIcon, ChartBarIcon, ArchiveBoxIcon,
} from '@heroicons/vue/24/outline'

const auth = useAuthStore()
const router = useRouter()
const sidebarOpen = ref(false)

let clockTimer = null

onMounted(() => {
  const update = () => {
    const now = new Date()
    const c = document.getElementById('admin-clock')
    const d = document.getElementById('admin-date')
    if (c) c.textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    if (d) {
      const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
      d.textContent = `${days[now.getDay()]}, ${now.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`
    }
  }
  update()
  clockTimer = setInterval(update, 10000)
})

onUnmounted(() => {
  clearInterval(clockTimer)
})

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
]

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="flex h-screen bg-obsidian-50">

    <Transition name="slide">
      <aside v-if="sidebarOpen" class="fixed inset-y-0 left-0 z-50 w-60 bg-obsidian-900 lg:hidden overflow-y-auto">
        <nav class="flex flex-col h-full">
          <div class="flex items-center justify-between h-14 px-4 border-b border-white/[0.06] shrink-0">
            <div class="flex items-center gap-2.5">
              <div class="w-7 h-7 bg-brand rounded-md flex items-center justify-center">
                <QrCodeIcon class="w-3.5 h-3.5 text-white" />
              </div>
              <span class="text-sm font-semibold text-white tracking-tight">SIAP</span>
            </div>
            <button class="text-obsidian-200 hover:text-white transition-colors" @click="sidebarOpen = false">
              <XMarkIcon class="w-5 h-5" />
            </button>
          </div>
          <div class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
            <div v-for="(group, gi) in menuGroups" :key="gi">
              <p v-if="group.label" class="px-2 mb-1.5 text-[10px] font-semibold text-obsidian-200 uppercase tracking-[0.12em]">{{ group.label }}</p>
              <div class="space-y-0.5">
                <RouterLink v-for="link in group.items" :key="link.to" :to="link.to"
                  class="flex items-center gap-2.5 px-3 py-2 text-sm text-obsidian-200 hover:bg-white/[0.04] hover:text-white transition-colors"
                  :class="{ 'bg-brand/10 text-white border-l-[3px] border-brand pl-2.5': $route.path === link.to }"
                  @click="sidebarOpen = false">
                  <component :is="link.icon" class="w-4.5 h-4.5 shrink-0" />
                  {{ link.name }}
                </RouterLink>
              </div>
            </div>
          </div>
          <div class="px-3 py-3 border-t border-white/[0.06] shrink-0">
            <button @click="handleLogout"
              class="flex items-center gap-2.5 w-full px-3 py-2 text-sm text-obsidian-200 hover:bg-white/[0.04] hover:text-white transition-colors">
              <ArrowLeftOnRectangleIcon class="w-4.5 h-4.5" /> Keluar
            </button>
          </div>
        </nav>
      </aside>
    </Transition>

    <aside class="hidden lg:flex flex-col w-60 bg-obsidian-900 shrink-0">
      <div class="flex items-center gap-2.5 h-14 px-4 border-b border-white/[0.06] shrink-0">
        <div class="w-7 h-7 bg-brand rounded-md flex items-center justify-center shrink-0">
          <QrCodeIcon class="w-3.5 h-3.5 text-white" />
        </div>
        <div>
          <span class="text-sm font-semibold text-white tracking-tight">SIAP</span>
          <p class="text-[10px] text-obsidian-200 leading-none">Absensi Sekolah</p>
        </div>
      </div>

      <nav class="flex-1 px-3 py-4 overflow-y-auto">
        <div class="px-2 pb-4 mb-4 border-b border-white/[0.06]">
          <p class="font-display text-[28px] text-white tracking-tight leading-none tabular-nums" id="admin-clock">--:--</p>
          <p class="text-obsidian-200 text-[11px] mt-1 leading-tight" id="admin-date">---</p>
        </div>

        <div v-for="(group, gi) in menuGroups" :key="gi" :class="{ 'mt-5': gi > 0 }">
          <p v-if="group.label" class="px-2 mb-1.5 text-[10px] font-semibold text-obsidian-200 uppercase tracking-[0.12em]">{{ group.label }}</p>
          <div class="space-y-0.5">
            <RouterLink v-for="link in group.items" :key="link.to" :to="link.to"
              class="flex items-center gap-2.5 px-3 py-2 text-sm text-obsidian-200 hover:bg-white/[0.04] hover:text-white transition-colors"
              :class="{ 'bg-brand/10 text-white border-l-[3px] border-brand pl-2.5': $route.path === link.to }">
              <component :is="link.icon" class="w-4.5 h-4.5 shrink-0" />
              {{ link.name }}
            </RouterLink>
          </div>
        </div>
      </nav>

      <div class="px-3 py-3 border-t border-white/[0.06] shrink-0">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 bg-brand/15 rounded-full flex items-center justify-center shrink-0">
            <span class="text-xs font-semibold text-brand-100">{{ auth.user?.name?.charAt(0)?.toUpperCase() || '?' }}</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs font-medium text-white truncate leading-tight">{{ auth.user?.name }}</p>
            <p class="text-[10px] text-obsidian-200 leading-tight capitalize">{{ auth.user?.roles?.[0]?.replace(/_/g, ' ') }}</p>
          </div>
          <button @click="handleLogout" class="p-1.5 text-obsidian-200 hover:text-white rounded transition-colors">
            <ArrowLeftOnRectangleIcon class="w-4 h-4" />
          </button>
        </div>
      </div>
    </aside>

    <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-obsidian-900/60 lg:hidden" @click="sidebarOpen = false" />

    <div class="flex-1 flex flex-col min-w-0">
      <header class="h-14 bg-ceramic border-b border-hairline flex items-center justify-between px-4 lg:px-6 shrink-0">
        <button class="lg:hidden text-graphite hover:text-ink transition-colors" @click="sidebarOpen = true">
          <Bars3Icon class="w-5 h-5" />
        </button>

        <div class="flex items-center gap-3 ml-auto">
          <span class="text-xs text-graphite hidden sm:inline">{{ auth.user?.name }}</span>
          <div class="w-7 h-7 bg-chalk rounded-full flex items-center justify-center">
            <span class="text-[11px] font-semibold text-graphite">{{ auth.user?.name?.charAt(0)?.toUpperCase() || '?' }}</span>
          </div>
        </div>
      </header>

      <main class="flex-1 p-5 lg:p-8 overflow-auto">
        <slot />
      </main>
    </div>
  </div>
</template>

<style>
.slide-enter-active, .slide-leave-active { transition: transform 0.22s ease; }
.slide-enter-from, .slide-leave-to { transform: translateX(-100%); }
</style>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth'
import {
  Bars3Icon,
  XMarkIcon,
  QrCodeIcon,
  ArrowLeftOnRectangleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  groups: { type: Array, default: () => [] },
  clockId: { type: String, default: 'app-clock' },
  brandSubtitle: { type: String, default: 'Absensi Sekolah' },
})

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const sidebarOpen = ref(false)

const flatItems = computed(() => props.groups.flatMap((group) => group.items))
const currentLabel = computed(() => flatItems.value.find((item) => item.to === route.path)?.name ?? 'Ruang Kerja')

let clockTimer = null

onMounted(() => {
  const update = () => {
    const now = new Date()
    const timeLabel = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
    const clock = document.getElementById(props.clockId)
    const mobileClock = document.getElementById(`${props.clockId}-mobile`)
    const date = document.getElementById(`${props.clockId}-date`)
    if (clock) {
      clock.textContent = timeLabel
    }
    if (mobileClock) {
      mobileClock.textContent = timeLabel
    }
    if (date) {
      const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
      date.textContent = `${days[now.getDay()]}, ${now.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
      })}`
    }
  }
  update()
  clockTimer = setInterval(update, 10000)
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  clearInterval(clockTimer)
  document.removeEventListener('keydown', handleEscape)
})

function handleEscape(event) {
  if (event.key === 'Escape' && sidebarOpen.value) {
    sidebarOpen.value = false
  }
}

function closeSidebar() {
  sidebarOpen.value = false
}

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="app-atmosphere relative flex h-dvh overflow-hidden">
    <div class="pointer-events-none fixed -right-24 top-[-10rem] hidden h-[30rem] w-[30rem] liquid-orb opacity-40 lg:block" />
    <div class="pointer-events-none fixed bottom-[-14rem] left-[22rem] hidden h-[22rem] w-[22rem] liquid-orb opacity-20 lg:block" />

    <aside class="glass-dark relative z-20 m-4 mr-0 hidden w-64 shrink-0 flex-col overflow-hidden rounded-[12px] lg:flex">
      <div class="flex shrink-0 items-center gap-3 border-b border-white/10 px-4 py-4">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] border border-white/20 bg-white/10">
          <QrCodeIcon class="h-4 w-4 text-white" />
        </div>
        <div class="min-w-0">
          <span class="font-display block text-base leading-tight tracking-tight text-white">SIAP</span>
          <p class="text-[10px] leading-tight text-slate-400">{{ brandSubtitle }}</p>
        </div>
      </div>

      <nav class="flex-1 overflow-y-auto px-3 py-4">
        <div class="mb-5 border-b border-white/10 px-2 pb-5">
          <p :id="clockId" class="font-display text-[30px] leading-none tracking-tight text-white tabular-nums">--:--</p>
          <p :id="`${clockId}-date`" class="mt-1.5 text-[11px] leading-tight text-slate-400">---</p>
        </div>

        <div v-for="(group, gi) in groups" :key="gi" :class="{ 'mt-5': gi > 0 }">
          <p v-if="group.label" class="eyebrow mb-2 px-2 text-slate-400">{{ group.label }}</p>
          <div class="space-y-1">
            <RouterLink
              v-for="link in group.items"
              :key="link.to"
              :to="link.to"
              class="flex items-center gap-2.5 rounded-[8px] border border-transparent px-3 py-2 text-sm text-slate-300 transition-colors duration-150 hover:bg-white/[0.06] hover:text-white focus-visible:outline-white"
              :class="{ 'border-white/15 bg-white/10 text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.18)]': route.path === link.to }"
            >
              <component :is="link.icon" class="h-[18px] w-[18px] shrink-0" />
              {{ link.name }}
            </RouterLink>
          </div>
        </div>
      </nav>

      <div class="shrink-0 border-t border-white/10 px-3 py-3">
        <div class="flex items-center gap-2.5">
          <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-white/15 bg-white/10">
            <span class="text-xs font-semibold text-white">{{ auth.user?.name?.charAt(0)?.toUpperCase() || '?' }}</span>
          </div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-medium leading-tight text-white">{{ auth.user?.name }}</p>
            <p class="text-[10px] capitalize leading-tight text-slate-400">{{ auth.user?.roles?.[0]?.replace(/_/g, ' ') }}</p>
          </div>
          <button
            class="rounded-[8px] p-1.5 text-slate-400 transition-colors hover:bg-white/10 hover:text-white focus-visible:outline-white"
            aria-label="Keluar"
            @click="handleLogout"
          >
            <ArrowLeftOnRectangleIcon class="h-4 w-4" />
          </button>
        </div>
      </div>
    </aside>

    <Transition name="slide">
      <div v-if="sidebarOpen" class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-primary-strong/50 backdrop-blur-sm" @click="closeSidebar" />
        <aside class="glass-dark absolute inset-y-0 left-0 m-3 flex w-72 max-w-[85vw] flex-col overflow-hidden rounded-[12px]">
          <div class="flex shrink-0 items-center justify-between border-b border-white/10 px-4 py-4">
            <div class="flex items-center gap-2.5">
              <div class="flex h-8 w-8 items-center justify-center rounded-[8px] border border-white/20 bg-white/10">
                <QrCodeIcon class="h-4 w-4 text-white" />
              </div>
              <span class="font-display text-base text-white">SIAP</span>
            </div>
            <button class="rounded-[8px] p-1.5 text-slate-300 hover:bg-white/10 hover:text-white focus-visible:outline-white" aria-label="Tutup menu" @click="closeSidebar">
              <XMarkIcon class="h-5 w-5" />
            </button>
          </div>

          <div class="flex-1 overflow-y-auto px-3 py-4">
            <div class="mb-5 border-b border-white/10 px-2 pb-5">
              <p :id="`${clockId}-mobile`" class="font-display text-[30px] leading-none text-white tabular-nums">--:--</p>
              <p class="mt-1.5 text-[11px] text-slate-400">Ruang kerja absensi</p>
            </div>
            <div v-for="(group, gi) in groups" :key="gi" :class="{ 'mt-5': gi > 0 }">
              <p v-if="group.label" class="eyebrow mb-2 px-2 text-slate-400">{{ group.label }}</p>
              <div class="space-y-1">
                <RouterLink
                  v-for="link in group.items"
                  :key="link.to"
                  :to="link.to"
                  class="flex items-center gap-2.5 rounded-[8px] border border-transparent px-3 py-2.5 text-sm text-slate-300 transition-colors hover:bg-white/[0.06] hover:text-white focus-visible:outline-white"
                  :class="{ 'border-white/15 bg-white/10 text-white': route.path === link.to }"
                  @click="closeSidebar"
                >
                  <component :is="link.icon" class="h-[18px] w-[18px] shrink-0" />
                  {{ link.name }}
                </RouterLink>
              </div>
            </div>
          </div>

          <div class="shrink-0 border-t border-white/10 px-3 py-3">
            <button
              class="flex w-full items-center gap-2.5 rounded-[8px] px-3 py-2 text-sm text-slate-300 transition-colors hover:bg-white/[0.06] hover:text-white focus-visible:outline-white"
              @click="handleLogout"
            >
              <ArrowLeftOnRectangleIcon class="h-[18px] w-[18px]" /> Keluar
            </button>
          </div>
        </aside>
      </div>
    </Transition>

    <div class="relative z-10 flex min-w-0 flex-1 flex-col">
      <header class="glass mx-4 mt-4 flex h-14 shrink-0 items-center gap-3 rounded-[12px] px-3 sm:px-4">
        <button
          class="rounded-[8px] p-1.5 text-slate-500 transition-colors hover:bg-slate-100 hover:text-ink lg:hidden"
          aria-label="Buka menu"
          :aria-expanded="sidebarOpen"
          @click="sidebarOpen = true"
        >
          <Bars3Icon class="h-5 w-5" />
        </button>

        <div class="min-w-0">
          <p class="eyebrow hidden text-slate-500 sm:block">SIAP / {{ currentLabel }}</p>
          <p class="truncate font-display text-sm leading-tight text-ink">{{ currentLabel }}</p>
        </div>

        <div class="ml-auto flex items-center gap-3">
          <div class="hidden text-right sm:block">
            <p class="text-xs font-medium leading-tight text-ink">{{ auth.user?.name }}</p>
            <p class="text-[10px] capitalize leading-tight text-slate-500">{{ auth.user?.roles?.[0]?.replace(/_/g, ' ') }}</p>
          </div>
          <div class="flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white/70">
            <span class="text-[11px] font-semibold text-slate-600">{{ auth.user?.name?.charAt(0)?.toUpperCase() || '?' }}</span>
          </div>
        </div>
      </header>

      <main class="flex-1 overflow-y-auto px-4 pb-[calc(1.5rem+env(safe-area-inset-bottom))] pt-4">
        <div class="mx-auto w-full max-w-[1440px]">
          <slot />
        </div>
      </main>
    </div>
  </div>
</template>

<style scoped>
.slide-enter-active,
.slide-leave-active {
  transition: opacity 0.2s ease;
}

.slide-enter-from,
.slide-leave-to {
  opacity: 0;
}

.slide-enter-active aside,
.slide-leave-active aside {
  transition: transform 0.22s ease;
}

.slide-enter-from aside,
.slide-leave-to aside {
  transform: translateX(-100%);
}
</style>

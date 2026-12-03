<script setup>
import { ref, watch, nextTick, onUnmounted, useId } from 'vue'

const props = defineProps({
  show: Boolean,
  title: { type: String, default: '' },
  maxWidth: {
    type: String,
    default: 'max-w-lg',
    validator: (v) => ['max-w-sm', 'max-w-md', 'max-w-lg', 'max-w-xl', 'max-w-2xl', 'max-w-3xl', 'max-w-full'].includes(v),
  },
})

const emit = defineEmits(['close'])
const panel = ref(null)
const titleId = useId()
let lastActive = null

const focusableSelector = 'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'

function getFocusable() {
  if (!panel.value) return []
  return Array.from(panel.value.querySelectorAll(focusableSelector)).filter((el) => el.offsetParent !== null)
}

function onKeydown(event) {
  if (!props.show) return

  if (event.key === 'Escape') {
    event.preventDefault()
    emit('close')
    return
  }

  if (event.key !== 'Tab' || !panel.value) return

  const items = getFocusable()
  if (!items.length) {
    event.preventDefault()
    panel.value.focus()
    return
  }

  const first = items[0]
  const last = items[items.length - 1]

  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first.focus()
  }
}

watch(
  () => props.show,
  async (open) => {
    if (open) {
      lastActive = document.activeElement
      document.addEventListener('keydown', onKeydown)
      await nextTick()
      panel.value?.focus()
    } else {
      document.removeEventListener('keydown', onKeydown)
      if (lastActive && typeof lastActive.focus === 'function') lastActive.focus()
      lastActive = null
    }
  },
  { immediate: true }
)

onUnmounted(() => document.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        @click.self="$emit('close')"
      >
        <div class="fixed inset-0 bg-primary-strong/55 backdrop-blur-md" />

        <div
          ref="panel"
          :class="['glass-modal modal-content relative w-full rounded-[12px] outline-none', maxWidth]"
          role="dialog"
          aria-modal="true"
          :aria-labelledby="titleId"
          tabindex="-1"
        >
          <div class="flex items-start justify-between gap-4 border-b border-slate-200/70 px-6 py-4">
            <div>
              <p class="eyebrow text-slate-500">Panel</p>
              <h3 :id="titleId" class="font-display mt-1 text-lg leading-tight text-ink">{{ title }}</h3>
            </div>
            <button
              class="rounded-[8px] p-1.5 text-slate-500 transition-colors hover:bg-slate-100 hover:text-ink"
              aria-label="Tutup dialog"
              @click="$emit('close')"
            >
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          <div class="px-6 py-5">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-enter-active { transition: all 0.18s ease; }
.modal-leave-active { transition: all 0.12s ease; }
.modal-enter-from { opacity: 0; }
.modal-enter-from .modal-content { transform: scale(0.97); opacity: 0; }
.modal-leave-to { opacity: 0; }
.modal-leave-to .modal-content { transform: scale(0.97); opacity: 0; }
</style>

<script setup>
defineProps({
  status: { type: String, required: true },
  name: { type: String, default: '' },
  time: { type: String, default: '' },
})

defineEmits(['retry'])
</script>

<template>
  <div v-if="status === 'success'" class="animate-scale-in rounded-[12px] border border-success-200 bg-success-50 p-8 text-center">
    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full border border-success-200 bg-white/70">
      <svg class="h-8 w-8 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
    </div>
    <h2 class="font-display text-xl text-success-600">Absensi Berhasil</h2>
    <p class="mt-1 text-lg font-semibold text-success-600">{{ name }}</p>
    <p class="font-mono mt-1 text-sm text-success-600/80">{{ time }}</p>
    <button
      class="mt-6 rounded-full bg-primary-strong px-6 py-2.5 text-sm font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.16)] transition-all duration-150 hover:bg-primary"
      @click="$emit('retry')"
    >
      Scan Lagi
    </button>
  </div>

  <div v-else-if="status === 'error'" class="animate-scale-in rounded-[12px] border border-danger-200 bg-danger-50 p-8 text-center">
    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full border border-danger-200 bg-white/70">
      <svg class="h-8 w-8 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </div>
    <h2 class="font-display mb-2 text-xl text-danger-600">Gagal</h2>
    <p class="mb-6 text-sm text-danger-600"><slot /></p>
    <button
      class="rounded-full bg-danger-600 px-6 py-2.5 text-sm font-semibold text-white transition-all duration-150 hover:bg-danger-500"
      @click="$emit('retry')"
    >
      Coba Lagi
    </button>
  </div>
</template>

<script setup>
defineProps({
  variant: { type: String, default: 'primary' },
  loading: Boolean,
  disabled: Boolean,
  size: { type: String, default: 'md' },
})
</script>

<template>
  <button
    :disabled="disabled || loading"
    :class="[
      'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-strong focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40',
      size === 'sm' ? 'px-3.5 py-1.5 text-xs' : size === 'lg' ? 'px-6 py-3 text-sm' : 'px-4 py-2 text-xs',
      variant === 'primary' ? 'bg-primary-strong text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.16)] hover:bg-primary' : '',
      variant === 'success' ? 'bg-success-600 text-white hover:bg-success' : '',
      variant === 'danger' ? 'bg-danger-600 text-white hover:bg-danger' : '',
      variant === 'secondary' ? 'border border-slate-200 bg-white/80 text-ink backdrop-blur hover:border-slate-300 hover:bg-white' : '',
      variant === 'ghost' ? 'text-slate-600 hover:bg-slate-100 hover:text-ink' : '',
    ]"
  >
    <svg v-if="loading" class="h-3.5 w-3.5 animate-spin" viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
    </svg>
    <slot />
  </button>
</template>

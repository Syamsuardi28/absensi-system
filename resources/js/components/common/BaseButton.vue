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
      'inline-flex items-center justify-center gap-2 font-medium transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-40 disabled:cursor-not-allowed',
      size === 'sm' ? 'px-3 py-1.5 text-xs' : size === 'lg' ? 'px-5 py-2.5 text-sm' : 'px-4 py-2 text-xs',
      variant === 'primary' ? 'bg-brand text-white hover:bg-brand-600 focus-visible:ring-brand' : '',
      variant === 'success' ? 'bg-success text-white hover:bg-success-600 focus-visible:ring-success' : '',
      variant === 'danger' ? 'bg-brand text-white hover:bg-brand-600 focus-visible:ring-brand' : '',
      variant === 'secondary' ? 'bg-ceramic text-ink border border-hairline hover:bg-chalk focus-visible:ring-brand' : '',
      variant === 'ghost' ? 'text-graphite hover:bg-chalk hover:text-ink focus-visible:ring-brand' : '',
    ]"
  >
    <svg v-if="loading" class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
    </svg>
    <slot />
  </button>
</template>

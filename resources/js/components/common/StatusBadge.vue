<script setup>
defineProps({
  variant: { type: String, default: 'default' },
})
</script>

<template>
  <span
    :class="{
      'bg-success-50 text-success-600': variant === 'hadir' || variant === 'approved' || variant === 'active',
      'bg-warning-50 text-warning-600': variant === 'terlambat' || variant === 'pending',
      'bg-info-50 text-info-600': variant === 'izin',
      'bg-violet-muted-50 text-violet-muted-600': variant === 'sakit' || variant === 'cuti',
      'bg-brand-50 text-brand-600': variant === 'alpa' || variant === 'rejected',
      'bg-chalk text-slate': variant === 'inactive' || variant === 'default',
    }"
    class="inline-flex items-center gap-1.5 px-2 py-1 text-[11px] font-semibold"
  >
    <span
      :class="{
        'bg-success-500': variant === 'hadir' || variant === 'approved' || variant === 'active',
        'bg-warning-500': variant === 'terlambat' || variant === 'pending',
        'bg-info-500': variant === 'izin',
        'bg-violet-muted-500': variant === 'sakit' || variant === 'cuti',
        'bg-brand-500': variant === 'alpa' || variant === 'rejected',
        'bg-slate': variant === 'inactive' || variant === 'default',
      }"
      class="w-1.5 h-1.5 rounded-full shrink-0"
    />
    <slot />
  </span>
</template>

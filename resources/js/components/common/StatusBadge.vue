<script setup>
defineProps({
  variant: { type: String, default: 'default' },
})
</script>

<template>
  <span
    :class="{
      'border-success-200 bg-success-50 text-success-600': variant === 'hadir' || variant === 'approved' || variant === 'active',
      'border-warning-200 bg-warning-50 text-warning-600': variant === 'terlambat' || variant === 'pending',
      'border-slate-200 bg-slate-100 text-slate-600': variant === 'izin' || variant === 'sakit' || variant === 'cuti',
      'border-danger-200 bg-danger-50 text-danger-600': variant === 'alpa' || variant === 'rejected',
      'border-slate-200 bg-slate-100 text-slate-600': variant === 'inactive' || variant === 'default',
    }"
    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
  >
    <span
      :class="{
        'bg-success-500': variant === 'hadir' || variant === 'approved' || variant === 'active',
        'bg-warning-500': variant === 'terlambat' || variant === 'pending',
        'bg-slate-500': variant === 'izin' || variant === 'sakit' || variant === 'cuti',
        'bg-danger-500': variant === 'alpa' || variant === 'rejected',
        'bg-slate-300': variant === 'inactive' || variant === 'default',
      }"
      class="h-1.5 w-1.5 shrink-0 rounded-full"
    />
    <slot />
  </span>
</template>

<script setup>
</script>

<template>
  <div class="min-h-screen flex bg-obsidian-900 p-4 sm:p-6 relative overflow-hidden">
    <div class="absolute inset-0 opacity-[0.015] pointer-events-none" style="background-image: radial-gradient(circle, #FFFFFF 1px, transparent 1px); background-size: 28px 28px;"></div>

    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-brand/4 rounded-full blur-[120px] pointer-events-none" />

    <div class="w-full max-w-sm mx-auto my-auto animate-fade-in-up relative">
      <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-12 h-12 bg-brand rounded-xl mb-5">
          <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
          </svg>
        </div>
        <h1 class="font-display text-[26px] text-white tracking-tight">SIAP</h1>
        <p class="text-obsidian-200 mt-1.5 text-xs tracking-wide">Sistem Informasi Absensi Sekolah</p>
      </div>

      <div class="bg-obsidian-800 border border-white/[0.06] p-7 relative">
        <slot />
      </div>

      <p class="mt-6 text-center text-[11px] text-obsidian-200">
        &copy; {{ new Date().getFullYear() }} SIAP &mdash; Sistem Pencatatan Kehadiran Digital
      </p>
    </div>
  </div>
</template>

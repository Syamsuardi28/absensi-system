<template>
  <div class="app-atmosphere-dark relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
    <div class="liquid-orb animate-float-lens pointer-events-none absolute -right-32 top-[-10rem] h-[34rem] w-[34rem] opacity-70" />
    <div class="liquid-orb pointer-events-none absolute -bottom-48 -left-40 h-[30rem] w-[30rem] opacity-40" />

    <div class="relative w-full max-w-sm animate-fade-in-up">
      <div class="mb-7 text-center">
        <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-[12px] border border-white/20 bg-white/10 shadow-[inset_0_1px_0_rgba(255,255,255,0.2)]">
          <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
          </svg>
        </div>
        <h1 class="font-display text-[30px] leading-none tracking-tight text-white">SIAP</h1>
        <p class="mt-2 text-xs tracking-wide text-slate-300">Sistem Informasi Absensi Sekolah</p>
      </div>

      <div class="glass-auth rounded-[12px] p-6 sm:p-7">
        <slot />
      </div>

      <p class="mt-6 text-center text-[11px] text-slate-400">
        &copy; {{ new Date().getFullYear() }} SIAP &mdash; Sistem Pencatatan Kehadiran Digital
      </p>
    </div>
  </div>
</template>

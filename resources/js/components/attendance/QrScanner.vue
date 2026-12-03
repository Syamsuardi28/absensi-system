<script setup>
import { ref, onUnmounted } from 'vue'
import { Html5Qrcode } from 'html5-qrcode'
import { CameraIcon, ArrowPathIcon, ExclamationCircleIcon } from '@heroicons/vue/24/outline'

const emit = defineEmits(['scan', 'error'])
const scanning = ref(false)
const cameraReady = ref(false)
const scanError = ref(null)
let html5QrCode = null

async function start() {
  scanning.value = true
  scanError.value = null

  try {
    html5QrCode = new Html5Qrcode('qr-reader')
    const cameras = await Html5Qrcode.getCameras()
    if (!cameras.length) {
      scanError.value = 'Kamera tidak ditemukan. Pastikan perangkat memiliki kamera.'
      scanning.value = false
      emit('error', scanError.value)
      return
    }
    const backCamera = cameras.find((c) => c.id.toLowerCase().includes('back')) || cameras[0]
    await html5QrCode.start(
      backCamera.id,
      { fps: 10, qrbox: { width: 250, height: 250 } },
      (decodedText) => {
        stopScanner()
        emit('scan', decodedText)
      },
      () => {}
    )
    cameraReady.value = true
  } catch (err) {
    scanError.value = err.message || 'Gagal mengakses kamera. Periksa izin kamera.'
    scanning.value = false
    emit('error', scanError.value)
  }
}

function stopScanner() {
  if (html5QrCode) {
    html5QrCode.stop().catch(() => {})
    html5QrCode = null
  }
  scanning.value = false
  cameraReady.value = false
}

defineExpose({ start, stopScanner })
onUnmounted(() => { stopScanner() })
</script>

<template>
  <div class="surface-solid overflow-hidden rounded-[12px]">
    <div id="qr-reader" class="w-full [&>video]:w-full" />

    <div v-if="!scanning && !cameraReady && !scanError" class="animate-fade-in p-10 text-center sm:p-12">
      <div class="glass mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full">
        <CameraIcon class="h-8 w-8 text-slate-600" />
      </div>
      <p class="font-display text-lg text-ink">Arahkan QR Code ke Kamera</p>
      <p class="mt-1 text-sm text-slate-500">Pastikan QR Code terlihat jelas dan cukup cahaya</p>
      <button
        class="mt-6 inline-flex items-center gap-2 rounded-full bg-primary-strong px-6 py-3 text-sm font-semibold text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.16)] transition-all duration-150 hover:bg-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-strong focus-visible:ring-offset-2"
        @click="start"
      >
        <CameraIcon class="h-5 w-5" />
        Mulai Scan QR
      </button>
    </div>

    <div v-if="scanError" class="border-t border-warning-200 bg-warning-50 p-6 text-center">
      <div class="mb-3 flex items-center justify-center gap-2 text-warning-600">
        <ExclamationCircleIcon class="h-5 w-5" />
        <span class="text-sm font-semibold">{{ scanError }}</span>
      </div>
      <button class="rounded-full bg-warning-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-warning-500" @click="start">
        Coba Lagi
      </button>
    </div>

    <div v-if="scanning" class="flex justify-center border-t border-slate-200 bg-slate-50 p-3">
      <button
        class="flex items-center gap-2 rounded-full px-4 py-2 text-sm text-slate-500 transition-colors hover:bg-slate-200 hover:text-ink"
        @click="stopScanner"
      >
        <ArrowPathIcon class="h-4 w-4" />
        Hentikan Scanner
      </button>
    </div>
  </div>
</template>

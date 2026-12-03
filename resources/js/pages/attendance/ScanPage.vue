<script setup>
import { ref, computed } from 'vue'
import { useAttendanceStore } from '../../stores/attendance'
import { useAuthStore } from '../../stores/auth'
import AdminLayout from '../../layouts/AdminLayout.vue'
import TeacherLayout from '../../layouts/TeacherLayout.vue'
import StudentLayout from '../../layouts/StudentLayout.vue'
import QrScanner from '../../components/attendance/QrScanner.vue'
import ScanResult from '../../components/attendance/ScanResult.vue'

const attendanceStore = useAttendanceStore()
const auth = useAuthStore()

const layout = computed(() => {
  if (auth.isAdmin) return AdminLayout
  if (auth.isTeacher) return TeacherLayout
  return StudentLayout
})

const phase = ref('scan')
const resultStatus = ref('')
const resultName = ref('')
const resultTime = ref('')
const cameraError = ref('')

async function handleScan(token) {
  try {
    await attendanceStore.scan(token)
    cameraError.value = ''
    resultStatus.value = 'success'
    const res = attendanceStore.scanResult
    const label = [res?.type_label, res?.status_label].filter(Boolean).join(' • ')
    resultName.value = label ? `${res?.user?.name || ''} (${label})` : (res?.user?.name || '')
    resultTime.value = res?.scan_time
      ? new Date(res.scan_time).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
      : ''
    phase.value = 'result'
  } catch (err) {
    resultStatus.value = 'error'
    attendanceStore.scanResult = {
      message: err.response?.data?.message || 'Gagal memproses absensi.',
    }
    phase.value = 'result'
  }
}

function handleScannerError(err) {
  cameraError.value = typeof err === 'string' ? err : 'Gagal mengakses kamera. Pastikan Anda telah memberikan izin kamera.'
}

function handleRetry() {
  phase.value = 'scan'
  attendanceStore.scanResult = null
  cameraError.value = ''
}
</script>

<template>
  <component :is="layout">
    <div class="mb-6">
      <h1 class="font-display text-3xl text-slate-900 tracking-tight">Scan Absensi</h1>
      <p class="text-sm text-slate-500 mt-1">Arahkan QR Code ke kamera</p>
    </div>

    <div class="max-w-lg mx-auto">
      <ScanResult
        v-if="phase === 'result' && resultStatus === 'success'"
        status="success"
        :name="resultName"
        :time="resultTime"
        @retry="handleRetry"
      />

      <ScanResult
        v-else-if="phase === 'result' && resultStatus === 'error'"
        status="error"
        @retry="handleRetry"
      >
        {{ attendanceStore.scanResult?.message || 'Gagal memproses absensi.' }}
      </ScanResult>

      <QrScanner
        v-else
        @scan="handleScan"
        @error="handleScannerError"
      />

      <div v-if="cameraError && phase !== 'result'" class="mt-4 p-3.5 text-sm text-red-700 bg-red-50 border border-red-200 rounded-xl">
        {{ cameraError }}
      </div>
    </div>
  </component>
</template>

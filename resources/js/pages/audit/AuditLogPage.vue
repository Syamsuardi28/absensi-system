<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '../../layouts/AdminLayout.vue'
import auditLogsApi from '../../api/modules/auditLogs'
import { formatDate, formatTime } from '../../utils/date'

const logs = ref([])
const loading = ref(false)
const error = ref('')
const page = ref(1)
const lastPage = ref(1)
const action = ref('')
const modelType = ref('')

onMounted(fetchLogs)

async function fetchLogs(targetPage = page.value) {
  loading.value = true
  error.value = ''
  try {
    const { data } = await auditLogsApi.list({
      page: targetPage,
      action: action.value || undefined,
      model_type: modelType.value || undefined,
    })
    const paginator = data.data
    logs.value = paginator?.data ?? []
    page.value = paginator?.current_page ?? 1
    lastPage.value = paginator?.last_page ?? 1
  } catch {
    logs.value = []
    error.value = 'Gagal memuat audit log.'
  } finally {
    loading.value = false
  }
}

function applyFilter() {
  fetchLogs(1)
}
</script>

<template>
  <AdminLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl text-slate-900">Audit Log</h1>
        <p class="mt-1 text-sm text-slate-500">Jejak aktivitas penting di sistem absensi.</p>
      </div>
      <form class="flex flex-wrap gap-2" @submit.prevent="applyFilter">
        <input v-model="action" placeholder="Filter aksi" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
        <input v-model="modelType" placeholder="Filter model" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
        <button class="rounded-xl bg-primary-strong px-4 py-2 text-sm font-semibold text-white hover:bg-primary">Terapkan</button>
      </form>
    </div>

    <div v-if="error" class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">{{ error }}</div>

    <div class="surface-solid overflow-hidden rounded-[12px]">
      <div v-if="loading" class="flex justify-center py-16">
        <div class="h-8 w-8 animate-spin rounded-full border-2 border-primary-strong border-t-transparent" />
      </div>
      <div v-else-if="!logs.length" class="py-16 text-center text-sm text-slate-500">Belum ada aktivitas.</div>
      <div v-else class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs font-semibold uppercase text-slate-500">
              <th class="px-6 py-3">Waktu</th>
              <th class="px-6 py-3">Pengguna</th>
              <th class="px-6 py-3">Aksi</th>
              <th class="px-6 py-3">Model</th>
              <th class="px-6 py-3">Detail</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="log in logs" :key="log.id" class="align-top hover:bg-slate-50">
              <td class="whitespace-nowrap px-6 py-3 text-sm text-slate-600">
                {{ formatDate(log.created_at) }}<br />
                <span class="text-xs text-slate-400">{{ formatTime(log.created_at) }}</span>
              </td>
              <td class="px-6 py-3 text-sm text-slate-700">{{ log.user?.name || 'Sistem' }}</td>
              <td class="px-6 py-3">
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-mono text-xs text-slate-600">{{ log.action }}</span>
              </td>
              <td class="px-6 py-3 text-sm text-slate-500">
                {{ log.model_type ? log.model_type.split('\\').pop() : '-' }}
                <span v-if="log.model_id" class="text-xs text-slate-400">#{{ log.model_id }}</span>
              </td>
              <td class="max-w-xs px-6 py-3">
                <pre v-if="log.meta" class="overflow-x-auto whitespace-pre-wrap break-words font-mono text-xs text-slate-500">{{ JSON.stringify(log.meta, null, 2) }}</pre>
                <span v-else class="text-xs text-slate-400">-</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="lastPage > 1" class="flex items-center justify-between border-t border-slate-100 px-6 py-3 text-sm text-slate-500">
        <span>Halaman {{ page }} dari {{ lastPage }}</span>
        <div class="flex gap-2">
          <button :disabled="page <= 1" class="rounded-lg border border-slate-200 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40" @click="fetchLogs(page - 1)">Sebelumnya</button>
          <button :disabled="page >= lastPage" class="rounded-lg border border-slate-200 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-40" @click="fetchLogs(page + 1)">Berikutnya</button>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

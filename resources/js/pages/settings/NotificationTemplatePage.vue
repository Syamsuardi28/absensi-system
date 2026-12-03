<script setup>
import { ref, onMounted } from 'vue'
import AdminLayout from '../../layouts/AdminLayout.vue'
import BaseModal from '../../components/common/BaseModal.vue'
import notificationTemplatesApi from '../../api/modules/notificationTemplates'
import { PlusIcon, PencilSquareIcon, TrashIcon } from '@heroicons/vue/24/outline'

const templates = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const showModal = ref(false)
const editing = ref(null)
const form = ref(defaultForm())

function defaultForm() {
  return {
    key: 'alpa_alert',
    channel: 'email',
    subject: '',
    body: '',
    is_active: true,
  }
}

onMounted(fetchTemplates)

async function fetchTemplates() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await notificationTemplatesApi.list({ per_page: 50 })
    templates.value = data.data?.data ?? []
  } catch {
    error.value = 'Gagal memuat template notifikasi.'
    templates.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = defaultForm()
  showModal.value = true
}

function openEdit(template) {
  editing.value = template
  form.value = {
    key: template.key,
    channel: template.channel,
    subject: template.subject ?? '',
    body: template.body,
    is_active: template.is_active,
  }
  showModal.value = true
}

async function saveTemplate() {
  saving.value = true
  error.value = ''
  try {
    if (editing.value) {
      await notificationTemplatesApi.update(editing.value.id, form.value)
    } else {
      await notificationTemplatesApi.store(form.value)
    }
    showModal.value = false
    await fetchTemplates()
  } catch (err) {
    error.value = err.response?.data?.message || 'Gagal menyimpan template.'
  } finally {
    saving.value = false
  }
}

async function deleteTemplate(template) {
  if (!window.confirm(`Hapus template ${template.key}?`)) return
  try {
    await notificationTemplatesApi.delete(template.id)
    await fetchTemplates()
  } catch {
    error.value = 'Gagal menghapus template.'
  }
}
</script>

<template>
  <AdminLayout>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="font-display text-2xl text-slate-900">Template Notifikasi</h1>
        <p class="mt-1 text-sm text-slate-500">Atur isi pesan email dan WhatsApp. Placeholder memakai format kurung kurawal ganda.</p>
      </div>
      <button class="inline-flex items-center gap-2 rounded-full bg-primary-strong px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-primary" @click="openCreate">
        <PlusIcon class="h-4 w-4" /> Tambah Template
      </button>
    </div>

    <div v-if="error" class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">{{ error }}</div>

    <div class="surface-solid overflow-hidden rounded-[12px]">
      <div v-if="loading" class="flex justify-center py-16">
        <div class="h-8 w-8 animate-spin rounded-full border-2 border-primary-strong border-t-transparent" />
      </div>
      <div v-else-if="!templates.length" class="py-16 text-center text-sm text-slate-500">Belum ada template.</div>
      <div v-else class="overflow-x-auto">
        <table class="w-full">
          <thead>
            <tr class="border-b border-slate-200 text-left text-xs font-semibold uppercase text-slate-500">
              <th class="px-6 py-3">Key</th>
              <th class="px-6 py-3">Channel</th>
              <th class="px-6 py-3">Subject</th>
              <th class="px-6 py-3">Status</th>
              <th class="px-6 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="template in templates" :key="template.id" class="hover:bg-slate-50">
              <td class="px-6 py-3 font-mono text-sm text-slate-700">{{ template.key }}</td>
              <td class="px-6 py-3 text-sm capitalize text-slate-500">{{ template.channel }}</td>
              <td class="px-6 py-3 text-sm text-slate-600">{{ template.subject || '-' }}</td>
              <td class="px-6 py-3">
                <span :class="['rounded-full px-2.5 py-1 text-xs font-medium', template.is_active ? 'bg-success-100 text-success-600' : 'bg-slate-100 text-slate-500']">
                  {{ template.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="px-6 py-3 text-right">
                <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-700" aria-label="Edit" @click="openEdit(template)">
                  <PencilSquareIcon class="h-4 w-4" />
                </button>
                <button class="rounded-lg p-2 text-red-500 hover:bg-red-50 hover:text-red-700" aria-label="Hapus" @click="deleteTemplate(template)">
                  <TrashIcon class="h-4 w-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <BaseModal :show="showModal" :title="editing ? 'Edit Template' : 'Tambah Template'" max-width="max-w-xl" @close="showModal = false">
      <form class="space-y-4" @submit.prevent="saveTemplate">
        <div class="grid gap-4 sm:grid-cols-2">
          <label class="block text-sm font-medium text-slate-700">
            Key
            <input v-model="form.key" list="template-keys" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
            <datalist id="template-keys">
              <option value="alpa_alert" />
              <option value="leave_decision" />
            </datalist>
          </label>
          <label class="block text-sm font-medium text-slate-700">
            Channel
            <select v-model="form.channel" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
              <option value="email">Email</option>
              <option value="whatsapp">WhatsApp</option>
            </select>
          </label>
        </div>
        <label class="block text-sm font-medium text-slate-700">
          Subject
          <input v-model="form.subject" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
        </label>
        <label class="block text-sm font-medium text-slate-700">
          Body
          <textarea v-model="form.body" rows="5" required class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-700">
          <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300" />
          Aktif
        </label>
        <div class="flex justify-end gap-3 pt-2">
          <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50" @click="showModal = false">Batal</button>
          <button type="submit" :disabled="saving" class="rounded-xl bg-primary-strong px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary disabled:opacity-50">
            {{ saving ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </BaseModal>
  </AdminLayout>
</template>

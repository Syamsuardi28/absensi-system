<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import GuestLayout from '../../layouts/GuestLayout.vue'
import authApi from '../../api/modules/auth'

const email = ref('')
const loading = ref(false)
const sent = ref(false)
const error = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await authApi.forgotPassword({ email: email.value })
    sent.value = true
  } catch (err) {
    error.value = err.response?.data?.message || 'Gagal mengirim tautan reset password.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <GuestLayout>
    <h2 class="mb-1 font-display text-xl tracking-tight text-slate-900">Lupa Password</h2>
    <p class="mb-6 text-sm text-slate-500">Masukkan email akun untuk menerima tautan reset password.</p>

    <div v-if="sent" class="rounded-xl border border-success-200 bg-success-50 p-4 text-sm text-success-600">
      Jika email terdaftar, tautan reset password telah dikirim. Periksa inbox dan folder spam.
    </div>

    <form v-else class="space-y-4" @submit.prevent="submit">
      <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">{{ error }}</div>
      <label class="block text-sm font-semibold text-slate-700">
        Email
        <input v-model="email" type="email" required autocomplete="email" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition-all hover:border-slate-300 focus:border-brand focus:ring-2 focus:ring-brand/20" placeholder="nama@sekolah.test" />
      </label>
      <button type="submit" :disabled="loading" class="w-full rounded-[8px] bg-primary-strong px-4 py-3 text-sm font-semibold text-white transition-all hover:bg-primary disabled:opacity-60">
        {{ loading ? 'Mengirim...' : 'Kirim Tautan Reset' }}
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
      <RouterLink to="/login" class="font-medium text-brand hover:underline">Kembali ke halaman masuk</RouterLink>
    </p>
  </GuestLayout>
</template>

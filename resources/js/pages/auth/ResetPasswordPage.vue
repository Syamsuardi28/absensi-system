<script setup>
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import GuestLayout from '../../layouts/GuestLayout.vue'
import authApi from '../../api/modules/auth'

const route = useRoute()
const router = useRouter()

const token = ref(String(route.query.token ?? ''))
const email = ref(String(route.query.email ?? ''))
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  loading.value = true
  error.value = ''
  try {
    await authApi.resetPassword({
      token: token.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    router.push({ path: '/login', query: { reset: '1' } })
  } catch (err) {
    error.value = err.response?.data?.message || err.response?.data?.errors?.email?.[0] || 'Gagal mereset password.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <GuestLayout>
    <h2 class="mb-1 font-display text-xl tracking-tight text-slate-900">Reset Password</h2>
    <p class="mb-6 text-sm text-slate-500">Buat password baru untuk akun Anda.</p>

    <form class="space-y-4" @submit.prevent="submit">
      <div v-if="error" class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">{{ error }}</div>
      <div v-if="!token" class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-700">
        Tautan reset password tidak lengkap. Minta tautan baru dari halaman lupa password.
      </div>
      <label class="block text-sm font-semibold text-slate-700">
        Email
        <input v-model="email" type="email" required autocomplete="email" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition-all hover:border-slate-300 focus:border-brand focus:ring-2 focus:ring-brand/20" />
      </label>
      <label class="block text-sm font-semibold text-slate-700">
        Password Baru
        <input v-model="password" type="password" required minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition-all hover:border-slate-300 focus:border-brand focus:ring-2 focus:ring-brand/20" />
      </label>
      <label class="block text-sm font-semibold text-slate-700">
        Konfirmasi Password
        <input v-model="passwordConfirmation" type="password" required minlength="8" autocomplete="new-password" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition-all hover:border-slate-300 focus:border-brand focus:ring-2 focus:ring-brand/20" />
      </label>
      <button type="submit" :disabled="loading || !token" class="w-full rounded-[8px] bg-primary-strong px-4 py-3 text-sm font-semibold text-white transition-all hover:bg-primary disabled:opacity-60">
        {{ loading ? 'Menyimpan...' : 'Simpan Password Baru' }}
      </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
      <RouterLink to="/login" class="font-medium text-brand hover:underline">Kembali ke halaman masuk</RouterLink>
    </p>
  </GuestLayout>
</template>

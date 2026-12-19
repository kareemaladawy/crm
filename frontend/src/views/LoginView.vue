<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const error = ref<string | null>(null)
const submitting = ref(false)

// Only allow same-app paths ("/deals"), never "//host" or absolute URLs.
function redirectTarget(): string {
  const target = route.query.redirect
  if (typeof target === 'string' && target.startsWith('/') && !target.startsWith('//')) {
    return target
  }
  return '/contacts'
}

async function onSubmit() {
  error.value = null
  submitting.value = true
  try {
    await auth.login(email.value, password.value)
    await router.replace(redirectTarget())
  } catch (e: unknown) {
    const response = (e as { response?: { status?: number; data?: { message?: string } } })
      .response
    error.value =
      response?.data?.message ??
      (response ? 'Login failed. Please try again.' : 'Cannot reach the server.')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="login">
    <h1>Sign in</h1>

    <form data-testid="login-form" @submit.prevent="onSubmit">
      <label>
        Email
        <input
          v-model="email"
          data-testid="email"
          type="email"
          autocomplete="username"
          required
        />
      </label>

      <label>
        Password
        <input
          v-model="password"
          data-testid="password"
          type="password"
          autocomplete="current-password"
          required
        />
      </label>

      <p v-if="error" data-testid="login-error" role="alert">{{ error }}</p>

      <button type="submit" :disabled="submitting">
        {{ submitting ? 'Signing in…' : 'Sign in' }}
      </button>
    </form>
  </div>
</template>

<style scoped>
.login {
  max-width: 320px;
  margin: 4rem auto;
}

form {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

label {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

[role='alert'] {
  color: #b00020;
}
</style>

<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function onLogout() {
  try {
    await auth.logout()
  } finally {
    auth.user = null
    await router.replace({ name: 'login' })
  }
}
</script>

<template>
  <header v-if="auth.isAuthenticated" class="app-header">
    <nav>
      <RouterLink to="/contacts">Contacts</RouterLink>
      <RouterLink to="/deals">Deals</RouterLink>
      <RouterLink to="/pipeline">Pipeline</RouterLink>
    </nav>
    <span>{{ auth.user?.name }}</span>
    <button data-testid="logout" @click="onLogout">Log out</button>
  </header>
  <RouterView />
</template>

<style scoped>
.app-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.5rem 1rem;
  border-bottom: 1px solid #ddd;
}

nav {
  display: flex;
  gap: 0.75rem;
  flex: 1;
}
</style>

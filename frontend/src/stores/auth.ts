import { defineStore } from 'pinia'
import client from '@/api/client'
import type { User } from '@/types/user'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as User | null,
    checked: false,
  }),
  getters: {
    isAuthenticated: (state) => state.user !== null,
  },
  actions: {
    async fetchUser() {
      try {
        const { data } = await client.get<User>('/api/v1/user')
        this.user = data
      } catch {
        this.user = null
      } finally {
        this.checked = true
      }
    },
    async login(email: string, password: string) {
      await client.get('/sanctum/csrf-cookie')
      await client.post('/login', { email, password })
      await this.fetchUser()
    },
    async logout() {
      await client.post('/logout')
      this.user = null
    },
  },
})

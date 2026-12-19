import { defineStore } from 'pinia'
import { isAxiosError } from 'axios'
import client from '@/api/client'
import type { Contact, ContactInput, DuplicateWarning, PageMeta } from '@/types/contact'

export const useContactsStore = defineStore('contacts', {
  state: () => ({
    items: [] as Contact[],
    meta: null as PageMeta | null,
    loading: false,
    duplicateWarning: null as DuplicateWarning | null,
  }),
  actions: {
    async fetch(query = '', page = 1) {
      this.loading = true
      try {
        const { data } = await client.get<{ data: Contact[]; meta: PageMeta }>('/api/v1/contacts', {
          params: { q: query || undefined, page },
        })
        this.items = data.data
        this.meta = data.meta
      } finally {
        this.loading = false
      }
    },

    async create(input: ContactInput): Promise<Contact | null> {
      this.duplicateWarning = null
      try {
        const { data } = await client.post<Contact>('/api/v1/contacts', input)
        this.items.unshift(data)
        return data
      } catch (error) {
        if (isAxiosError(error) && error.response?.status === 409) {
          this.duplicateWarning = error.response.data as DuplicateWarning
          return null
        }
        throw error
      }
    },

    async update(id: number, input: ContactInput): Promise<Contact> {
      const { data } = await client.patch<Contact>(`/api/v1/contacts/${id}`, input)
      const index = this.items.findIndex((c) => c.id === id)
      if (index !== -1) this.items[index] = data
      return data
    },

    async remove(id: number) {
      await client.delete(`/api/v1/contacts/${id}`)
      this.items = this.items.filter((c) => c.id !== id)
    },
  },
})

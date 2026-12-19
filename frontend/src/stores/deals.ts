import { defineStore } from 'pinia'
import client from '@/api/client'
import type { Deal, DealDetail, DealInput, DealOutcome, PageMeta } from '@/types/deal'

export const useDealsStore = defineStore('deals', {
  state: () => ({
    items: [] as Deal[],
    meta: null as PageMeta | null,
    loading: false,
  }),
  actions: {
    async fetch(filters: { outcome?: DealOutcome; stageId?: number; page?: number } = {}) {
      this.loading = true
      try {
        const { data } = await client.get<{ data: Deal[]; meta: PageMeta }>('/api/v1/deals', {
          params: {
            outcome: filters.outcome,
            stage_id: filters.stageId,
            page: filters.page ?? 1,
          },
        })
        this.items = data.data
        this.meta = data.meta
      } finally {
        this.loading = false
      }
    },

    async fetchOne(id: number): Promise<DealDetail> {
      const { data } = await client.get<DealDetail>(`/api/v1/deals/${id}`)
      return data
    },

    async create(input: DealInput): Promise<Deal> {
      const { data } = await client.post<Deal>('/api/v1/deals', input)
      this.items.unshift(data)
      return data
    },

    async update(id: number, input: DealInput): Promise<Deal> {
      const { data } = await client.patch<Deal>(`/api/v1/deals/${id}`, input)
      const index = this.items.findIndex((d) => d.id === id)
      if (index !== -1) this.items[index] = data
      return data
    },

    async remove(id: number) {
      await client.delete(`/api/v1/deals/${id}`)
      this.items = this.items.filter((d) => d.id !== id)
    },

    async setOutcome(id: number, outcome: DealOutcome, confirmReopen = false): Promise<Deal> {
      const { data } = await client.post<Deal>(`/api/v1/deals/${id}/outcome`, {
        outcome,
        confirm_reopen: confirmReopen,
      })
      const index = this.items.findIndex((d) => d.id === id)
      if (index !== -1) this.items[index] = data
      return data
    },

    async moveStage(id: number, stageId: number): Promise<Deal> {
      const { data } = await client.post<Deal>(`/api/v1/deals/${id}/stage`, { stage_id: stageId })
      const index = this.items.findIndex((d) => d.id === id)
      if (index !== -1) this.items[index] = data
      return data
    },
  },
})

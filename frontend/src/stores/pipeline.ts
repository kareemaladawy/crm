import { defineStore } from 'pinia'
import client from '@/api/client'
import type { Pipeline, PipelineBoard } from '@/types/pipeline'

export const usePipelineStore = defineStore('pipeline', {
  state: () => ({
    pipelines: [] as Pipeline[],
    board: null as PipelineBoard | null,
    loading: false,
  }),
  actions: {
    async fetchPipelines() {
      const { data } = await client.get<Pipeline[]>('/api/v1/pipelines')
      this.pipelines = data
      return data
    },

    async fetchBoard(pipelineId: number) {
      this.loading = true
      try {
        const { data } = await client.get<PipelineBoard>(`/api/v1/pipelines/${pipelineId}/board`)
        this.board = data
      } finally {
        this.loading = false
      }
    },

    async moveStage(pipelineId: number, dealId: number, stageId: number) {
      await client.post(`/api/v1/deals/${dealId}/stage`, { stage_id: stageId })
      await this.fetchBoard(pipelineId)
    },
  },
})

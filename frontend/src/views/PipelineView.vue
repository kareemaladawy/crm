<script setup lang="ts">
import { onMounted } from 'vue'
import StageColumn from '@/components/StageColumn.vue'
import { usePipelineStore } from '@/stores/pipeline'

const store = usePipelineStore()

onMounted(async () => {
  const pipelines = await store.fetchPipelines()
  if (pipelines[0]) {
    await store.fetchBoard(pipelines[0].id)
  }
})

async function onMoveDeal(dealId: number, stageId: number) {
  if (!store.board) return
  await store.moveStage(store.board.pipeline_id, dealId, stageId)
}
</script>

<template>
  <div>
    <h1>Pipeline</h1>

    <div v-if="store.board" class="board">
      <StageColumn
        v-for="entry in store.board.stages"
        :key="entry.stage.id"
        :entry="entry"
        @move-deal="onMoveDeal"
      />
    </div>
  </div>
</template>

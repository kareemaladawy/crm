<script setup lang="ts">
import type { BoardStageEntry } from '@/types/pipeline'

defineProps<{
  entry: BoardStageEntry
}>()

const emit = defineEmits<{
  'move-deal': [dealId: number, stageId: number]
}>()

function onDrop(event: DragEvent, stageId: number) {
  const dealId = Number(event.dataTransfer?.getData('text/deal-id'))
  if (dealId) emit('move-deal', dealId, stageId)
}

function onDragStart(event: DragEvent, dealId: number) {
  event.dataTransfer?.setData('text/deal-id', String(dealId))
}
</script>

<template>
  <div
    class="stage-column"
    data-testid="stage-column"
    @dragover.prevent
    @drop="onDrop($event, entry.stage.id)"
  >
    <h3>{{ entry.stage.name }}</h3>
    <p data-testid="stage-summary">{{ entry.deal_count }} deals &middot; {{ entry.total_value }}</p>

    <div
      v-for="deal in entry.deals"
      :key="deal.id"
      draggable="true"
      data-testid="board-deal"
      @dragstart="onDragStart($event, deal.id)"
    >
      {{ deal.name }} — {{ deal.value }} {{ deal.currency }}
    </div>
  </div>
</template>

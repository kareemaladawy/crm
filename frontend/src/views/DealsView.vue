<script setup lang="ts">
import { onMounted, ref } from 'vue'
import DealForm from '@/components/DealForm.vue'
import { useDealsStore } from '@/stores/deals'
import type { Deal, DealDetail, DealInput, DealOutcome } from '@/types/deal'

const store = useDealsStore()

const editing = ref<Deal | null>(null)
const showForm = ref(false)
const outcomeFilter = ref<DealOutcome | ''>('')
const historyFor = ref<DealDetail | null>(null)

onMounted(() => store.fetch())

function onFilterChange() {
  store.fetch({ outcome: outcomeFilter.value || undefined })
}

function startCreate() {
  editing.value = null
  showForm.value = true
}

function startEdit(deal: Deal) {
  editing.value = deal
  showForm.value = true
}

async function onSubmit(input: DealInput) {
  if (editing.value) {
    await store.update(editing.value.id, input)
  } else {
    await store.create(input)
  }
  showForm.value = false
  editing.value = null
}

async function markWon(deal: Deal) {
  await store.setOutcome(deal.id, 'won')
}

async function markLost(deal: Deal) {
  await store.setOutcome(deal.id, 'lost')
}

async function reopen(deal: Deal) {
  await store.setOutcome(deal.id, 'open', true)
}

async function viewHistory(deal: Deal) {
  historyFor.value = await store.fetchOne(deal.id)
}
</script>

<template>
  <div>
    <h1>Deals</h1>

    <select v-model="outcomeFilter" data-testid="outcome-filter" @change="onFilterChange">
      <option value="">All</option>
      <option value="open">Open</option>
      <option value="won">Won</option>
      <option value="lost">Lost</option>
    </select>
    <button @click="startCreate">New Deal</button>

    <DealForm v-if="showForm" :deal="editing" @submit="onSubmit" @cancel="showForm = false" />

    <ul>
      <li v-for="deal in store.items" :key="deal.id" data-testid="deal-row">
        <span>{{ deal.name }}</span>
        <span>{{ deal.value }} {{ deal.currency }}</span>
        <span>{{ deal.outcome }}</span>
        <button @click="startEdit(deal)">Edit</button>
        <button v-if="deal.outcome === 'open'" @click="markWon(deal)">Mark Won</button>
        <button v-if="deal.outcome === 'open'" @click="markLost(deal)">Mark Lost</button>
        <button v-else @click="reopen(deal)">Reopen</button>
        <button @click="viewHistory(deal)">History</button>
      </li>
    </ul>

    <div v-if="historyFor" data-testid="stage-history">
      <h2>Stage history for {{ historyFor.name }}</h2>
      <ol>
        <li v-for="transition in historyFor.stage_transitions" :key="transition.id">
          {{ transition.from_stage_id ?? 'start' }} &rarr; {{ transition.to_stage_id }}
          ({{ transition.transitioned_at }})
        </li>
      </ol>
      <button @click="historyFor = null">Close</button>
    </div>
  </div>
</template>

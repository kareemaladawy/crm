<script setup lang="ts">
import { reactive, watch } from 'vue'
import type { Deal, DealInput } from '@/types/deal'

const props = defineProps<{
  deal?: Deal | null
}>()

const emit = defineEmits<{
  submit: [input: DealInput]
  cancel: []
}>()

const form = reactive<DealInput & { contact_ids_text: string }>({
  name: props.deal?.name ?? '',
  value: props.deal?.value ?? 0,
  currency: props.deal?.currency ?? 'USD',
  expected_close_date: props.deal?.expected_close_date ?? '',
  pipeline_id: props.deal?.pipeline_id ?? 0,
  stage_id: props.deal?.stage_id ?? 0,
  contact_ids: props.deal?.contact_ids ?? [],
  contact_ids_text: (props.deal?.contact_ids ?? []).join(','),
})

watch(
  () => props.deal,
  (deal) => {
    if (!deal) return
    form.name = deal.name
    form.value = deal.value
    form.currency = deal.currency
    form.expected_close_date = deal.expected_close_date
    form.pipeline_id = deal.pipeline_id
    form.stage_id = deal.stage_id
    form.contact_ids = deal.contact_ids
    form.contact_ids_text = deal.contact_ids.join(',')
  },
)

function submit() {
  const contact_ids = form.contact_ids_text
    .split(',')
    .map((s) => Number(s.trim()))
    .filter((n) => !Number.isNaN(n) && n > 0)

  emit('submit', {
    name: form.name,
    value: Number(form.value),
    currency: form.currency,
    expected_close_date: form.expected_close_date,
    pipeline_id: Number(form.pipeline_id),
    stage_id: Number(form.stage_id),
    contact_ids,
  })
}
</script>

<template>
  <form data-testid="deal-form" @submit.prevent="submit">
    <label>
      Name
      <input v-model="form.name" required data-testid="name" />
    </label>
    <label>
      Value
      <input v-model.number="form.value" type="number" min="0" step="0.01" required data-testid="value" />
    </label>
    <label>
      Currency
      <input v-model="form.currency" maxlength="3" required data-testid="currency" />
    </label>
    <label>
      Expected close date
      <input v-model="form.expected_close_date" type="date" required data-testid="expected_close_date" />
    </label>
    <label>
      Pipeline ID
      <input v-model.number="form.pipeline_id" type="number" required data-testid="pipeline_id" />
    </label>
    <label>
      Stage ID
      <input v-model.number="form.stage_id" type="number" required data-testid="stage_id" />
    </label>
    <label>
      Contact IDs (comma separated)
      <input v-model="form.contact_ids_text" required data-testid="contact_ids" />
    </label>

    <button type="submit">Save</button>
    <button type="button" @click="emit('cancel')">Cancel</button>
  </form>
</template>

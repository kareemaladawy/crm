<script setup lang="ts">
import { reactive, watch } from 'vue'
import type { Contact, ContactInput } from '@/types/contact'

const props = defineProps<{
  contact?: Contact | null
  ownerId: number
  duplicateWarning?: { message: string; existing_contact_id: number } | null
}>()

const emit = defineEmits<{
  submit: [input: ContactInput]
  cancel: []
}>()

const form = reactive<ContactInput>({
  full_name: props.contact?.full_name ?? '',
  email: props.contact?.email ?? '',
  phone: props.contact?.phone ?? '',
  company_name: props.contact?.company_name ?? '',
  job_title: props.contact?.job_title ?? '',
  notes: props.contact?.notes ?? '',
  owner_id: props.contact?.owner_id ?? props.ownerId,
  confirm_duplicate: false,
})

watch(
  () => props.contact,
  (contact) => {
    if (!contact) return
    form.full_name = contact.full_name
    form.email = contact.email
    form.phone = contact.phone
    form.company_name = contact.company_name
    form.job_title = contact.job_title
    form.notes = contact.notes
    form.owner_id = contact.owner_id
  },
)

function submit() {
  emit('submit', { ...form })
}

function confirmDuplicateAndSubmit() {
  form.confirm_duplicate = true
  emit('submit', { ...form })
}
</script>

<template>
  <form data-testid="contact-form" @submit.prevent="submit">
    <label>
      Full name
      <input v-model="form.full_name" required data-testid="full_name" />
    </label>
    <label>
      Email
      <input v-model="form.email" type="email" required data-testid="email" />
    </label>
    <label>
      Phone
      <input v-model="form.phone" required data-testid="phone" />
    </label>
    <label>
      Company
      <input v-model="form.company_name" required data-testid="company_name" />
    </label>
    <label>
      Job title
      <input v-model="form.job_title" data-testid="job_title" />
    </label>
    <label>
      Notes
      <textarea v-model="form.notes" data-testid="notes" />
    </label>

    <p v-if="duplicateWarning" role="alert" data-testid="duplicate-warning">
      {{ duplicateWarning.message }}
      <button type="button" @click="confirmDuplicateAndSubmit">Save anyway</button>
    </p>

    <button type="submit">Save</button>
    <button type="button" @click="emit('cancel')">Cancel</button>
  </form>
</template>

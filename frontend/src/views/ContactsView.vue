<script setup lang="ts">
import { onMounted, ref } from 'vue'
import ContactForm from '@/components/ContactForm.vue'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import type { Contact, ContactInput } from '@/types/contact'

const auth = useAuthStore()
const store = useContactsStore()

const search = ref('')
const editing = ref<Contact | null>(null)
const showForm = ref(false)

onMounted(() => store.fetch())

function onSearch() {
  store.fetch(search.value)
}

function startCreate() {
  editing.value = null
  showForm.value = true
}

function startEdit(contact: Contact) {
  editing.value = contact
  showForm.value = true
}

async function onSubmit(input: ContactInput) {
  if (editing.value) {
    await store.update(editing.value.id, input)
  } else {
    const created = await store.create(input)
    if (!created) return // duplicate warning shown, wait for explicit confirm
  }
  showForm.value = false
  editing.value = null
}

async function onDelete(contact: Contact) {
  await store.remove(contact.id)
}
</script>

<template>
  <div>
    <h1>Contacts</h1>

    <input v-model="search" placeholder="Search contacts" data-testid="search" @input="onSearch" />
    <button @click="startCreate">New Contact</button>

    <ContactForm
      v-if="showForm"
      :contact="editing"
      :owner-id="auth.user?.id ?? 0"
      :duplicate-warning="store.duplicateWarning"
      @submit="onSubmit"
      @cancel="showForm = false"
    />

    <ul>
      <li v-for="contact in store.items" :key="contact.id" data-testid="contact-row">
        <span>{{ contact.full_name }}</span>
        <span>{{ contact.email }}</span>
        <span>{{ contact.company_name }}</span>
        <button @click="startEdit(contact)">Edit</button>
        <button @click="onDelete(contact)">Delete</button>
      </li>
    </ul>
  </div>
</template>

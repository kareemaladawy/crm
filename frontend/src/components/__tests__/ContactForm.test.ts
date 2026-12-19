import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import ContactForm from '@/components/ContactForm.vue'

describe('ContactForm', () => {
  it('emits submit with the filled-in fields', async () => {
    const wrapper = mount(ContactForm, {
      props: { ownerId: 1 },
    })

    await wrapper.find('[data-testid="full_name"]').setValue('Jane Doe')
    await wrapper.find('[data-testid="email"]').setValue('jane@example.com')
    await wrapper.find('[data-testid="phone"]').setValue('555-0100')
    await wrapper.find('[data-testid="company_name"]').setValue('Acme')
    await wrapper.find('[data-testid="contact-form"]').trigger('submit.prevent')

    const emitted = wrapper.emitted('submit')
    expect(emitted).toBeTruthy()
    expect(emitted![0][0]).toMatchObject({
      full_name: 'Jane Doe',
      email: 'jane@example.com',
      phone: '555-0100',
      company_name: 'Acme',
      owner_id: 1,
    })
  })

  it('shows the duplicate warning and confirms on save-anyway', async () => {
    const wrapper = mount(ContactForm, {
      props: {
        ownerId: 1,
        duplicateWarning: { message: 'Already exists', existing_contact_id: 42 },
      },
    })

    expect(wrapper.find('[data-testid="duplicate-warning"]').text()).toContain('Already exists')

    await wrapper.find('[data-testid="duplicate-warning"] button').trigger('click')

    const emitted = wrapper.emitted('submit')
    expect(emitted![0][0]).toMatchObject({ confirm_duplicate: true })
  })

  it('emits cancel', async () => {
    const wrapper = mount(ContactForm, { props: { ownerId: 1 } })
    await wrapper.findAll('button')
      .find((b) => b.text() === 'Cancel')!
      .trigger('click')

    expect(wrapper.emitted('cancel')).toBeTruthy()
  })
})

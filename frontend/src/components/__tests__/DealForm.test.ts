import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import DealForm from '@/components/DealForm.vue'

describe('DealForm', () => {
  it('emits submit with parsed contact_ids and numeric fields', async () => {
    const wrapper = mount(DealForm)

    await wrapper.find('[data-testid="name"]').setValue('Big Deal')
    await wrapper.find('[data-testid="value"]').setValue('1000')
    await wrapper.find('[data-testid="currency"]').setValue('USD')
    await wrapper.find('[data-testid="expected_close_date"]').setValue('2026-01-01')
    await wrapper.find('[data-testid="pipeline_id"]').setValue('1')
    await wrapper.find('[data-testid="stage_id"]').setValue('2')
    await wrapper.find('[data-testid="contact_ids"]').setValue('3, 4')
    await wrapper.find('[data-testid="deal-form"]').trigger('submit.prevent')

    const emitted = wrapper.emitted('submit')
    expect(emitted![0][0]).toMatchObject({
      name: 'Big Deal',
      value: 1000,
      currency: 'USD',
      pipeline_id: 1,
      stage_id: 2,
      contact_ids: [3, 4],
    })
  })

  it('prefills from an existing deal', () => {
    const wrapper = mount(DealForm, {
      props: {
        deal: {
          id: 1,
          name: 'Existing',
          value: 500,
          currency: 'EUR',
          expected_close_date: '2026-02-01',
          pipeline_id: 5,
          stage_id: 6,
          outcome: 'open',
          owner_id: 1,
          contact_ids: [7],
          created_at: '',
          updated_at: '',
        },
      },
    })

    expect((wrapper.find('[data-testid="name"]').element as HTMLInputElement).value).toBe('Existing')
  })
})

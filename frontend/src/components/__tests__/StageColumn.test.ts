import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import StageColumn from '@/components/StageColumn.vue'
import type { BoardStageEntry } from '@/types/pipeline'

const entry: BoardStageEntry = {
  stage: { id: 1, name: 'Qualified', sort_order: 2 },
  deal_count: 1,
  total_value: 500,
  deals: [{ id: 10, name: 'Deal A', value: 500, currency: 'USD', owner_id: 1 }],
}

describe('StageColumn', () => {
  it('renders the stage name, summary, and deals', () => {
    const wrapper = mount(StageColumn, { props: { entry } })

    expect(wrapper.text()).toContain('Qualified')
    expect(wrapper.find('[data-testid="stage-summary"]').text()).toContain('1 deals')
    expect(wrapper.find('[data-testid="board-deal"]').text()).toContain('Deal A')
  })

  it('emits move-deal on drop with the dragged deal id', async () => {
    const wrapper = mount(StageColumn, { props: { entry } })
    const column = wrapper.find('[data-testid="stage-column"]')

    const dataTransfer = {
      getData: () => '10',
      setData: () => {},
    } as unknown as DataTransfer

    await column.trigger('drop', { dataTransfer })

    expect(wrapper.emitted('move-deal')).toEqual([[10, 1]])
  })
})

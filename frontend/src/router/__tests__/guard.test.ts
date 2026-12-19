import { beforeEach, describe, expect, it, vi } from 'vitest'

const get = vi.fn()

vi.mock('@/api/client', () => ({
  default: { get: (...args: unknown[]) => get(...args), post: vi.fn() },
}))

async function freshRouter() {
  vi.resetModules()
  const { createPinia, setActivePinia } = await import('pinia')
  setActivePinia(createPinia())
  const { default: router } = await import('@/router')
  return router
}

describe('router auth guard', () => {
  beforeEach(() => {
    get.mockReset()
  })

  it('sends unauthenticated visitors to the login page, remembering where they were going', async () => {
    get.mockRejectedValue({ response: { status: 401 } })
    const router = await freshRouter()

    await router.push('/deals')

    expect(router.currentRoute.value.name).toBe('login')
    expect(router.currentRoute.value.query.redirect).toBe('/deals')
  })

  it('lets authenticated users through to protected pages', async () => {
    get.mockResolvedValue({ data: { id: 1, organization_id: 1, name: 'Jane', email: 'j@e.com' } })
    const router = await freshRouter()

    await router.push('/deals')

    expect(router.currentRoute.value.name).toBe('deals')
  })

  it('sends authenticated users away from the login page', async () => {
    get.mockResolvedValue({ data: { id: 1, organization_id: 1, name: 'Jane', email: 'j@e.com' } })
    const router = await freshRouter()

    await router.push('/login')

    expect(router.currentRoute.value.name).toBe('contacts')
  })
})

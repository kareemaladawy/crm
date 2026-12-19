import { beforeEach, describe, expect, it } from 'vitest'
import axios, { AxiosError, type AxiosAdapter, type InternalAxiosRequestConfig } from 'axios'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter, type Router } from 'vue-router'
import { installSessionExpiryHandler } from '@/api/sessionExpiry'
import { useAuthStore } from '@/stores/auth'

const blank = { template: '<div />' }

function failWith(status: number): AxiosAdapter {
  return async (config: InternalAxiosRequestConfig) => {
    const response = { status, statusText: '', data: {}, headers: {}, config }
    throw new AxiosError('fail', String(status), config, null, response)
  }
}

async function setup(startAt = '/deals?stage=2') {
  const pinia = createPinia()
  setActivePinia(pinia)
  const router: Router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/login', name: 'login', component: blank },
      { path: '/deals', name: 'deals', component: blank },
    ],
  })
  await router.push(startAt)
  await router.isReady()

  const client = axios.create()
  installSessionExpiryHandler(client, router, pinia)

  const auth = useAuthStore()
  auth.user = { id: 1, organization_id: 1, name: 'Jane', email: 'jane@example.com' }
  auth.checked = true

  return { client, router, auth }
}

describe('session expiry handling', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it.each([401, 419])(
    'on %i clears the user and redirects to login, remembering the page',
    async (status) => {
      const { client, router, auth } = await setup()

      await expect(client.get('/api/v1/deals', { adapter: failWith(status) })).rejects.toThrow()
      await router.isReady()
      await new Promise((r) => setTimeout(r))

      expect(auth.user).toBeNull()
      expect(router.currentRoute.value.name).toBe('login')
      expect(router.currentRoute.value.query.redirect).toBe('/deals?stage=2')
    },
  )

  it('still rejects so the caller can stop its own work', async () => {
    const { client } = await setup()

    await expect(
      client.get('/api/v1/deals', { adapter: failWith(401) }),
    ).rejects.toMatchObject({ response: { status: 401 } })
  })

  it('does nothing when there was no session to expire (e.g. the initial user check)', async () => {
    const { client, router, auth } = await setup()
    auth.user = null

    await expect(client.get('/api/v1/user', { adapter: failWith(401) })).rejects.toThrow()
    await new Promise((r) => setTimeout(r))

    expect(router.currentRoute.value.name).toBe('deals')
  })

  it('ignores other errors such as validation failures', async () => {
    const { client, router, auth } = await setup()

    await expect(client.post('/api/v1/deals', {}, { adapter: failWith(422) })).rejects.toThrow()
    await new Promise((r) => setTimeout(r))

    expect(auth.user).not.toBeNull()
    expect(router.currentRoute.value.name).toBe('deals')
  })
})

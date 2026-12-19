import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'
import LoginView from '@/views/LoginView.vue'
import { useAuthStore } from '@/stores/auth'

function makeRouter() {
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/login', name: 'login', component: LoginView },
      { path: '/contacts', name: 'contacts', component: { template: '<div>contacts</div>' } },
      { path: '/deals', name: 'deals', component: { template: '<div>deals</div>' } },
    ],
  })
}

async function mountAt(path: string) {
  const router = makeRouter()
  await router.push(path)
  await router.isReady()
  const wrapper = mount(LoginView, { global: { plugins: [router] } })
  return { wrapper, router }
}

describe('LoginView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('logs in with the entered credentials and goes to the redirect target', async () => {
    const auth = useAuthStore()
    const login = vi.spyOn(auth, 'login').mockImplementation(async () => {
      auth.user = { id: 1, organization_id: 1, name: 'Jane', email: 'jane@example.com' }
    })

    const { wrapper, router } = await mountAt('/login?redirect=/deals')

    await wrapper.find('[data-testid="email"]').setValue('jane@example.com')
    await wrapper.find('[data-testid="password"]').setValue('secret')
    await wrapper.find('[data-testid="login-form"]').trigger('submit.prevent')
    await flushPromises()

    expect(login).toHaveBeenCalledWith('jane@example.com', 'secret')
    expect(router.currentRoute.value.fullPath).toBe('/deals')
  })

  it('defaults to /contacts and ignores external redirect targets', async () => {
    const auth = useAuthStore()
    vi.spyOn(auth, 'login').mockResolvedValue()

    const { wrapper, router } = await mountAt('/login?redirect=//evil.example.com')

    await wrapper.find('[data-testid="email"]').setValue('jane@example.com')
    await wrapper.find('[data-testid="password"]').setValue('secret')
    await wrapper.find('[data-testid="login-form"]').trigger('submit.prevent')
    await flushPromises()

    expect(router.currentRoute.value.fullPath).toBe('/contacts')
  })

  it('shows the server error message when login fails', async () => {
    const auth = useAuthStore()
    vi.spyOn(auth, 'login').mockRejectedValue({
      response: { status: 422, data: { message: 'These credentials do not match our records.' } },
    })

    const { wrapper, router } = await mountAt('/login')

    await wrapper.find('[data-testid="email"]').setValue('jane@example.com')
    await wrapper.find('[data-testid="password"]').setValue('wrong')
    await wrapper.find('[data-testid="login-form"]').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.find('[data-testid="login-error"]').text()).toContain(
      'These credentials do not match our records.',
    )
    expect(router.currentRoute.value.name).toBe('login')
  })
})

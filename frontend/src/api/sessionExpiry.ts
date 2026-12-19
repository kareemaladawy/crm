import { isAxiosError, type AxiosInstance } from 'axios'
import type { Pinia } from 'pinia'
import type { Router } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// 401: Sanctum no longer recognises the session.
// 419: Laravel's CSRF check failed, which is what an expired session looks like on a POST/PUT/DELETE.
const SESSION_EXPIRED = new Set([401, 419])

/**
 * When the session expires mid-use, drop the user and send them to the login page,
 * remembering where they were. Lives outside client.ts so the client doesn't
 * import the store/router (which import the client).
 */
export function installSessionExpiryHandler(
  client: AxiosInstance,
  router: Router,
  pinia: Pinia,
): void {
  client.interceptors.response.use(undefined, (error: unknown) => {
    const status = isAxiosError(error) ? error.response?.status : undefined
    const auth = useAuthStore(pinia)

    // Only react if we believed we had a session. A 401 from the initial
    // user check is handled by the router guard; a failed login by LoginView.
    if (status !== undefined && SESSION_EXPIRED.has(status) && auth.user !== null) {
      auth.user = null

      const current = router.currentRoute.value
      if (current.name !== 'login') {
        void router.replace({ name: 'login', query: { redirect: current.fullPath } })
      }
    }

    return Promise.reject(error)
  })
}

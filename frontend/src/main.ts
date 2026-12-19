import { createPinia } from 'pinia'
import { createApp } from 'vue'
import client from './api/client'
import { installSessionExpiryHandler } from './api/sessionExpiry'
import App from './App.vue'
import router from './router'
import './style.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

installSessionExpiryHandler(client, router, pinia)

app.mount('#app')

import { createApp } from 'vue'
import App from './App.vue'
import router from './router/index.js'
import { createPinia } from 'pinia'
import { useUserStore } from './stores/user.js'
import { useCompanyStore } from './stores/company.js'
import { generateFilePath, getRootUrl } from '@nextcloud/router'

__webpack_public_path__ = generateFilePath('hrm', '', 'js/')
__webpack_nonce__ = btoa(getRootUrl() + generateFilePath('hrm', '', 'js/'))

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

app.mount('#app')

const userStore = useUserStore()
userStore.fetchUser()

const companyStore = useCompanyStore()
companyStore.fetchCompanies().catch(err => console.error('Failed to load companies', err))

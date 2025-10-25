import { createApp } from 'vue'
import App from './App-with-auth.vue'
import router from './router.js'
import './style.css'

const app = createApp(App)
app.use(router)
app.mount('#app')
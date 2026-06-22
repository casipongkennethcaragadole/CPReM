import { createApp, nextTick } from 'vue'

import App from '@/App.vue'
import { registerPlugins } from '@core/utils/plugins'

// Styles
import '@core/scss/template/index.scss'
import '@styles/styles.scss'

// Create vue app
const app = createApp(App)

// Register plugins
registerPlugins(app)

// Mount vue app
app.mount('#app')

nextTick(() => {
  const loadingBg = document.getElementById('loading-bg')
  if (loadingBg)
    loadingBg.style.display = 'none'
})

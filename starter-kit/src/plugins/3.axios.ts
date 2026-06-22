import axios from 'axios'

// ─── Default headers ──────────────────────────────────────────────────────────
axios.defaults.headers.common['Accept']       = 'application/json'
axios.defaults.headers.common['Content-Type'] = 'application/json'

// ─── Attach token on every request ───────────────────────────────────────────
axios.interceptors.request.use(config => {
  // Read directly from document.cookie to avoid Vue reactivity loop
  const match = document.cookie.match(/(?:^|;\s*)accessToken=([^;]*)/)
  const token = match ? decodeURIComponent(match[1]) : null

  if (token)
    config.headers.Authorization = `Bearer ${token}`

  return config
})

// ─── Handle 401 — redirect to login ──────────────────────────────────────────
axios.interceptors.response.use(
  response => response,
  error => {
    if (error.response?.status === 401) {
      document.cookie = 'accessToken=; Max-Age=0; path=/'
      document.cookie = 'userData=; Max-Age=0; path=/'
      window.location.href = '/login'
    }

    return Promise.reject(error)
  }
)

export default axios
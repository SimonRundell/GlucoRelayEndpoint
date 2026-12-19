import axios from 'axios'

// Absolute URL, not a relative one: local dev runs Vite and Laragon on different
// ports with no proxy (api/cors.php reflects the Origin instead), and the same
// absolute-URL approach also works in production when VITE_API_BASE_URL is left
// unset and the app is served from the same host as /api.
const baseURL = import.meta.env.VITE_API_BASE_URL || '/api'

/**
 * Shared axios instance for all API calls. Attaches the stored JWT (if any) to
 * every request; 401 responses clear it so the next render redirects to /login.
 */
const apiClient = axios.create({ baseURL })

apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('glucorelay_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('glucorelay_token')
    }
    return Promise.reject(error)
  },
)

export default apiClient

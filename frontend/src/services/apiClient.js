import axios from 'axios';

const rawApiBase = import.meta.env.VITE_API_URL
const baseURL =
  rawApiBase && String(rawApiBase).trim() !== ''
    ? `${String(rawApiBase).replace(/\/$/, '')}/api`
    : '/api'

const apiClient = axios.create({
  baseURL,
  headers: {
    'Content-Type': 'application/json',
  },
})

apiClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    if (error.response?.data?.error) {
      const backendError = error.response.data.error
      return Promise.reject({
        code: backendError.code || 'UNKNOWN_CODE',
        message: backendError.message || 'Server error',
        details: backendError.details || null,
        status: error.response.status,
      })
    }

    return Promise.reject({
      code: 'NETWORK_ERROR',
      message: 'Could not reach the server.',
      details: null,
      status: error.response ? error.response.status : 0,
    })
  }
)

export default apiClient;
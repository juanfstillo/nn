import axios from 'axios';

const rawApiBase = import.meta.env.VITE_API_URL;
const baseURL =
  rawApiBase && String(rawApiBase).trim() !== ''
    ? `${String(rawApiBase).replace(/\/$/, '')}/api`
    : '/api';

const apiClient = axios.create({
  baseURL,
  headers: {
    'Content-Type': 'application/json',
  },
});

// --- INTERCEPTOR DE PETICIONES (REQUEST) ---
apiClient.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('auth_token');
    
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    return config;
  },
  (error) => Promise.reject(error)
);

// --- INTERCEPTOR DE RESPUESTAS (RESPONSE) ---
apiClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
    }

    // 1. Formateo de errores ESTÁNDAR de nuestra API (los que usan el sobre 'error')
    if (error.response?.data?.error) {
      const backendError = error.response.data.error;
      return Promise.reject({
        code: backendError.code || 'UNKNOWN_CODE',
        message: backendError.message || 'Server error',
        details: backendError.details || null,
        status: error.response.status,
      });
    }

    // 2. NUEVO: Formateo de errores del IMPORTADOR (usan 'errors' directo)
    // Esto es lo que permite que PlanImport.jsx lea el motivo real del rechazo
    if (error.response?.data?.errors || error.response?.data?.schema_version) {
      return Promise.reject({
        code: 'IMPORT_ERROR',
        message: error.response.data.message || 'Validation error',
        errors: error.response.data.errors || [], 
        status: error.response.status,
      });
    }

    // 3. Error genérico de red 
    return Promise.reject({
      code: 'NETWORK_ERROR',
      message: 'Could not reach the server.',
      details: null,
      status: error.response ? error.response.status : 0,
    });
  }
);

export default apiClient;
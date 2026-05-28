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
    'Accept': 'application/json', // <-- CRÍTICO PARA LARAVEL SANCTUM
  },
});

apiClient.interceptors.request.use(
  (config) => {
    let token = localStorage.getItem('auth_token');
    
    
    if (token && token !== 'undefined' && token !== 'null') {
      token = token.replace(/['"]+/g, '');
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    return config;
  },
  (error) => Promise.reject(error)
)

// --- INTERCEPTOR DE RESPUESTAS (RESPONSE) ---
apiClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      // Ahora sí devuelve un error claro de autenticación
      return Promise.reject({
        code: 'UNAUTHENTICATED',
        message: 'Tu sesión ha expirado o es inválida. Por favor, vuelve a iniciar sesión.',
        details: null,
        status: 401,
      });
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

    // 2. Formateo de errores del IMPORTADOR
    if (error.response?.data?.errors || error.response?.data?.schema_version) {
      return Promise.reject({
        code: 'IMPORT_ERROR',
        message: error.response.data.message || 'Validation error',
        errors: error.response.data.errors || [], 
        status: error.response.status,
      });
    }

    // 3. NUEVO: Formateo de mensajes nativos de Laravel (Como el Unauthenticated)
    if (error.response?.data?.message) {
      return Promise.reject({
        code: 'LARAVEL_ERROR',
        message: error.response.data.message,
        details: null,
        status: error.response.status,
      });
    }

    // 4. Error genérico de red (Si el servidor está apagado)
    return Promise.reject({
      code: 'NETWORK_ERROR',
      message: 'Could not reach the server.',
      details: null,
      status: error.response ? error.response.status : 0,
    });
  }
);

export default apiClient;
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
// Se ejecuta ANTES de que la petición salga hacia el servidor
apiClient.interceptors.request.use(
  (config) => {
    // Buscamos el token en la bóveda del navegador
    const token = localStorage.getItem('auth_token');
    
    // Si existe, lo agregamos al encabezado Authorization
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    
    return config;
  },
  (error) => Promise.reject(error)
);

// --- INTERCEPTOR DE RESPUESTAS (RESPONSE) ---
// Se ejecuta CUANDO VUELVE la respuesta del servidor
apiClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    
    // Si el servidor nos devuelve un 401 (No Autorizado), 
    // significa que el token expiró o es inválido. Lo limpiamos por seguridad.
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      // Opcional: Podrías forzar una redirección al login aquí si usas React Router
      // window.location.href = '/';
    }

    // Formateo de errores de nuestra API
    if (error.response?.data?.error) {
      const backendError = error.response.data.error;
      return Promise.reject({
        code: backendError.code || 'UNKNOWN_CODE',
        message: backendError.message || 'Server error',
        details: backendError.details || null,
        status: error.response.status,
      });
    }

    // Error genérico de red (si el servidor está caído o hay error 500)
    return Promise.reject({
      code: 'NETWORK_ERROR',
      message: 'Could not reach the server.',
      details: null,
      status: error.response ? error.response.status : 0,
    });
  }
);

export default apiClient;
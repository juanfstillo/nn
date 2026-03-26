import axios from 'axios';

// 1. Configuración Base
const apiClient = axios.create({
  // Todas las rutas de esta API están bajo el prefijo /api [cite: 26]
  baseURL: import.meta.env.VITE_API_URL ? `${import.meta.env.VITE_API_URL}/api` : '/api',
  headers: {
    // Formato obligatorio para request y response [cite: 29]
    'Content-Type': 'application/json', 
  },
});

// 2. Interceptor de Respuestas
apiClient.interceptors.response.use(
  (response) => {
    // Si la petición es exitosa, el backend envía un envelope con 'data' y opcionalmente 'meta'[cite: 32, 33].
    // Devolvemos response.data directamente para que el componente no tenga que hacer res.data.data
    return response.data; 
  },
  (error) => {
    // 3. Manejo de Errores Estandarizado
    // El backend devuelve un envelope 'error' con code, message y details (ej: error 422)[cite: 34, 37].
    if (error.response && error.response.data && error.response.data.error) {
      const backendError = error.response.data.error;
      
      // Rechazamos la promesa solo con el objeto de error limpio [cite: 38]
      return Promise.reject({
        code: backendError.code || 'UNKNOWN_CODE',
        message: backendError.message || 'Error en el servidor',
        details: backendError.details || null,
        status: error.response.status
      });
    }

    // Fallback por si el servidor se cae o no hay internet
    return Promise.reject({
      code: 'NETWORK_ERROR',
      message: 'No se pudo conectar con el servidor.',
      details: null,
      status: error.response ? error.response.status : 0
    });
  }
);

export default apiClient;
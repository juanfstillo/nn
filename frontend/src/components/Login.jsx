import { useState } from 'react';
import apiClient from '../services/apiClient'; 

export const Login = ({ onLoginSuccess }) => {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsLoading(true);
    setError('');

    try {
      // 1. Petición real al endpoint de autenticación del Milestone 2
      const response = await apiClient.post('/auth/token', {
        email,
        password,
      });

      // 2. Extracción del token (según la estructura de tu API)
      // Laravel Sanctum suele devolverlo en response.data.token o directamente response.token
      const token = response.data?.token || response.token;

      if (token) {
        // 3. Persistencia del token para el interceptor de apiClient
        localStorage.setItem('auth_token', token);
        
        // 4. Notificar éxito al estado global de la App
        onLoginSuccess();
      } else {
        throw new Error('No se pudo recuperar el token de acceso.');
      }
    } catch (err) {
      // Manejo de errores basado en la respuesta del servidor
      if (err.status === 401) {
        setError('Credenciales incorrectas. Por favor, revisa tu email y contraseña.');
      } else if (err.status === 422) {
        setError('El formato de los datos es inválido.');
      } else {
        setError(err.message || 'Error de conexión con el servidor.');
      }
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#1c1c1c] flex items-center justify-center p-4 relative overflow-hidden">
      {/* Efecto de fondo */}
      <div className="absolute inset-0 opacity-20 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:24px_24px]"></div>

      <div className="bg-gestiona-green w-full max-w-[400px] rounded-lg shadow-2xl p-8 relative z-10">
        
        {/* --- CABECERA CON EL LOGO --- */}
        <div className="flex flex-col items-center text-center mb-8">
          {/* Asegurate de que el archivo se llame logo.png y esté en la carpeta /public */}
          <img 
            src="/logo.png" 
            alt="Logo F-Check" 
            className="h-16 w-auto mb-3 object-contain drop-shadow-md" 
          />
          <h1 className="text-4xl font-black text-gestiona-dark tracking-widest">CHECK</h1>
          <p className="text-gestiona-dark/70 text-xs font-bold mt-2 uppercase">Sistema de Gestión Operativa</p>
        </div>

        {error && (
          <div className="mb-5 p-3 bg-red-100/90 border-l-4 border-red-500 text-red-700 text-sm font-bold rounded shadow-sm animate-pulse">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-5">
          <div>
            <label className="block text-white font-bold mb-1.5 text-sm uppercase tracking-tight">Email Corporativo</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="w-full px-4 py-3 rounded bg-white text-gray-800 border-none focus:outline-none focus:ring-2 focus:ring-gestiona-dark shadow-inner transition-all"
              placeholder="usuario@dominio.com"
            />
          </div>

          <div>
            <label className="block text-white font-bold mb-1.5 text-sm uppercase tracking-tight">Contraseña</label>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full px-4 py-3 rounded bg-white text-gray-800 border-none focus:outline-none focus:ring-2 focus:ring-gestiona-dark shadow-inner transition-all"
              placeholder="••••••••"
            />
          </div>

          <div className="flex justify-end pt-4">
            <button
              type="submit"
              disabled={isLoading}
              className="px-8 py-2.5 bg-[#2a2929] text-white text-sm font-bold rounded hover:bg-black transition-all disabled:opacity-50 shadow-md tracking-widest flex items-center gap-2"
            >
              {isLoading ? (
                <>
                  <svg className="animate-spin h-4 w-4 text-gestiona-green" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  AUTENTICANDO...
                </>
              ) : 'INGRESAR'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
import { useState } from 'react';

export const Login = ({ onLoginSuccess }) => {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e) => {
    e.preventDefault();
    setIsLoading(true);
    setError('');

    // Aquí iría tu petición real al backend de Laravel
    // ej: await fetch(`${import.meta.env.VITE_API_URL}/api/login`, { ... })

    try {
      // Simulamos el tiempo de respuesta del servidor (1 segundo)
      setTimeout(() => {
        // Validación de prueba: si el mail tiene un "@", lo dejamos pasar
        if (email.includes('@') && password.length > 0) {
          onLoginSuccess();
        } else {
          setError('Credenciales inválidas. Verifica tu email y contraseña.');
          setIsLoading(false);
        }
      }, 1000);
    } catch (err) {
      setError('Error al conectar con el servidor.');
      setIsLoading(false);
    }
  };

  return (
    // Contenedor principal: Fondo oscuro con el efecto de "polvo/estrellas"
    <div className="min-h-screen bg-[#1c1c1c] flex items-center justify-center p-4 relative overflow-hidden">
      {/* Patrón de fondo simulando la V1 */}
      <div className="absolute inset-0 opacity-20 bg-[radial-gradient(#fff_1px,transparent_1px)] [background-size:24px_24px]"></div>

      {/* Tarjeta de Login (Verde Gestiona) */}
      <div className="bg-gestiona-green w-full max-w-[400px] rounded-lg shadow-2xl p-8 relative z-10">

        {/* Logo / Título */}
        <div className="text-center mb-8">
          <h1 className="text-4xl font-black text-gestiona-dark tracking-widest">CHECK</h1>
        </div>

        {/* Mensaje de Error */}
        {error && (
          <div className="mb-5 p-3 bg-red-100/90 border-l-4 border-red-500 text-red-700 text-sm font-bold rounded shadow-sm">
            {error}
          </div>
        )}

        {/* Formulario */}
        <form onSubmit={handleSubmit} className="space-y-5">
          <div>
            <label className="block text-white font-bold mb-1.5 text-sm">Email</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="w-full px-4 py-3 rounded bg-white text-gray-800 border-none focus:outline-none focus:ring-2 focus:ring-gestiona-dark shadow-inner"
              placeholder="admin@admin.com"
            />
          </div>

          <div>
            <label className="block text-white font-bold mb-1.5 text-sm">Contraseña</label>
            <input
              type="password"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              className="w-full px-4 py-3 rounded bg-white text-gray-800 border-none focus:outline-none focus:ring-2 focus:ring-gestiona-dark shadow-inner"
              placeholder="••••••••"
            />
          </div>

          <div className="flex justify-end pt-4">
            <button
              type="submit"
              disabled={isLoading}
              className="px-8 py-2.5 bg-[#2a2929] text-white text-sm font-bold rounded hover:bg-black transition-colors disabled:opacity-70 shadow-md tracking-wide"
            >
              {isLoading ? 'VERIFICANDO...' : 'INGRESAR'}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};
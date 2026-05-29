import { useState, useEffect } from 'react';
import apiClient from '../services/apiClient'; // Importamos tu cliente API real

export const Settings = () => {
  // Estado para los datos del usuario
  const [profile, setProfile] = useState(null);
  const [loadingProfile, setLoadingProfile] = useState(true);

  // Estados para el cambio de contraseña
  const [passwords, setPasswords] = useState({
    current: '',
    new: '',
    confirm: ''
  });
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [feedback, setFeedback] = useState({ type: '', message: '' }); 

  // 1. Cargar datos del perfil REALES desde el backend
  useEffect(() => {
    const fetchProfile = async () => {
      try {
        setLoadingProfile(true);
        // Le pegamos al endpoint que armamos en ProfileController

        const res = await apiClient.get('/me');   
        setProfile(res.data?.data || res.data);
      } catch (error) {
        console.error("Error fetching profile:", error);
        setFeedback({ type: 'error', message: 'Error al cargar el perfil.' });
      } finally {
        setLoadingProfile(false);
      }
    };

    fetchProfile();
  }, []);

  const handlePasswordChange = (e) => {
    setPasswords({ ...passwords, [e.target.name]: e.target.value });
  };

  // 3. Enviar el formulario de cambio de contraseña al backend
  const handlePasswordSubmit = async (e) => {
    e.preventDefault();
    setFeedback({ type: '', message: '' });

    // Validación básica en el frontend
    if (passwords.new !== passwords.confirm) {
      setFeedback({ type: 'error', message: 'Las contraseñas nuevas no coinciden.' });
      return;
    }

    if (passwords.new.length < 6) {
      setFeedback({ type: 'error', message: 'La contraseña debe tener al menos 6 caracteres.' });
      return;
    }

    try {
      setIsSubmitting(true);
      
      // Hacemos el POST real mandando las 3 claves
      await apiClient.post('/me/password', {
        current: passwords.current,
        new: passwords.new,
        confirm: passwords.confirm
      });
      
      // Si pasa de acá, el backend devolvió un 200 OK
      setFeedback({ type: 'success', message: '¡Contraseña actualizada con éxito!' });
      setPasswords({ current: '', new: '', confirm: '' }); 

    } catch (error) {
      // Capturamos los errores de validación del backend (ej: clave actual incorrecta)
      const errorMsg = error.response?.data?.errors?.current?.[0] 
                    || error.response?.data?.errors?.new?.[0]
                    || error.response?.data?.message 
                    || error.message 
                    || 'Hubo un error al actualizar la contraseña.';
      
      setFeedback({ type: 'error', message: errorMsg });
    } finally {
      setIsSubmitting(false);
    }
  };

  if (loadingProfile) {
    return <div className="py-20 text-center font-bold text-gestiona-dark animate-pulse">Cargando configuración...</div>;
  }

  return (
    <div className="max-w-4xl mx-auto space-y-6">
      <div>
        <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Configuración</h2>
        <p className="text-gray-500">Gestiona tu información personal y la seguridad de tu cuenta.</p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        {/* --- COLUMNA IZQUIERDA: Datos Personales --- */}
        <div className="md:col-span-1 space-y-6">
          <div className="bg-white p-6 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center text-center">
            {/* Avatar circular */}
            <div className="w-24 h-24 bg-gestiona-green text-gestiona-dark text-3xl font-black rounded-full flex items-center justify-center mb-4 shadow-inner uppercase">
              {profile?.name ? profile.name.charAt(0) : '?'}
            </div>
            <h3 className="font-bold text-lg text-gestiona-dark">{profile?.name}</h3>
            <span className="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-xs font-bold uppercase tracking-wide mt-2 border border-gray-200">
              {profile?.role}
            </span>
            
            <div className="w-full mt-6 pt-6 border-t border-gray-100 text-left space-y-3">
              <div>
                <p className="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Email</p>
                <p className="text-sm font-medium text-gray-800 break-all">{profile?.email}</p>
              </div>
              <div>
                <p className="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Empresa</p>
                <p className="text-sm font-medium text-gray-800">{profile?.company}</p>
              </div>
              <div>
                <p className="text-xs text-gray-400 font-bold uppercase tracking-wider mb-1">Miembro desde</p>
                <p className="text-sm font-medium text-gray-800">{profile?.joined}</p>
              </div>
            </div>
          </div>
        </div>

        {/* --- COLUMNA DERECHA: Seguridad y Contraseña --- */}
        <div className="md:col-span-2">
          <div className="bg-white p-6 md:p-8 rounded-xl shadow-sm border border-gray-100">
            <h3 className="text-xl font-bold text-gestiona-dark mb-6 flex items-center gap-2">
              <svg className="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
              Cambiar Contraseña
            </h3>

            {/* Mensajes de Feedback */}
            {feedback.message && (
              <div className={`mb-6 p-4 rounded-md text-sm font-bold border-l-4 shadow-sm animate-fade-in-up ${
                feedback.type === 'success' 
                  ? 'bg-green-50 text-green-800 border-green-500' 
                  : 'bg-red-50 text-red-800 border-red-500'
              }`}>
                {feedback.message}
              </div>
            )}

            <form onSubmit={handlePasswordSubmit} className="space-y-5">
              <div>
                <label className="block text-sm font-bold text-gray-700 mb-1">Contraseña Actual</label>
                <input 
                  type="password" 
                  name="current"
                  required
                  value={passwords.current}
                  onChange={handlePasswordChange}
                  className="w-full lg:w-2/3 px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green transition-shadow"
                  placeholder="••••••••"
                />
              </div>
              
              <div className="pt-4 border-t border-gray-50">
                <label className="block text-sm font-bold text-gray-700 mb-1">Nueva Contraseña</label>
                <input 
                  type="password" 
                  name="new"
                  required
                  value={passwords.new}
                  onChange={handlePasswordChange}
                  className="w-full lg:w-2/3 px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green transition-shadow"
                  placeholder="Mínimo 6 caracteres"
                />
              </div>

              <div>
                <label className="block text-sm font-bold text-gray-700 mb-1">Confirmar Nueva Contraseña</label>
                <input 
                  type="password" 
                  name="confirm"
                  required
                  value={passwords.confirm}
                  onChange={handlePasswordChange}
                  className="w-full lg:w-2/3 px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green transition-shadow"
                  placeholder="Repite la contraseña"
                />
              </div>

              <div className="pt-6">
                <button 
                  type="submit"
                  disabled={isSubmitting}
                  className="px-6 py-2.5 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-black transition-colors disabled:opacity-50 shadow-md"
                >
                  {isSubmitting ? 'Actualizando...' : 'Guardar Nueva Contraseña'}
                </button>
              </div>
            </form>
          </div>
        </div>

      </div>
    </div>
  );
};
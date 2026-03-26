import { useState, useEffect } from 'react';

// Agregamos las propiedades currentView y onNavigate
export const Layout = ({ children, currentView, onNavigate }) => {
  // Estado para el health check del sistema
  const [systemStatus, setSystemStatus] = useState('checking'); // 'checking', 'ok', 'error'

  // Efecto para consultar el estado de la API en tiempo real
  useEffect(() => {
    const checkSystem = async () => {
      try {
        // Le pegamos al endpoint de health check
        const res = await fetch(`${import.meta.env.VITE_API_URL}/api/health`);
        if (res.ok) {
          setSystemStatus('ok');
        } else {
          setSystemStatus('error');
        }
      } catch (error) {
        setSystemStatus('error');
      }
    };

    checkSystem(); // Chequeo inicial al cargar la página

    // Configuramos un chequeo automático cada 60 segundos
    const interval = setInterval(checkSystem, 60000);
    return () => clearInterval(interval);
  }, []);

  const menuItems = [
    { id: 'dashboard', label: 'Dashboard' },
    { id: 'indicadores', label: 'Indicadores' },
    { id: 'asignaciones', label: 'Mis Asignaciones' },
    { id: 'empresas', label: 'Empresas' },
    { id: 'usuarios', label: 'Usuarios' },
    { id: 'operarios', label: 'Operarios' },
    { id: 'rutinas', label: 'Rutinas' },
    { id: 'importador', label: 'Importar Plan' },
    { id: 'tareas', label: 'Tareas' },
    { id: 'configuracion', label: 'Configuración' },
  ];

  return (
    <div className="flex h-screen bg-gray-100 font-sans">
      <aside className="w-64 bg-gestiona-dark text-white flex flex-col">
        <div className="p-6 flex items-center justify-center border-b border-gestiona-neutral">
          <h2 className="text-2xl font-bold tracking-widest text-gestiona-green">CHECK</h2>
        </div>

        <nav className="flex-1 p-4 space-y-2 overflow-y-auto">
          {menuItems.map((item) => {
            // Evaluamos si este ítem es el que está seleccionado actualmente
            const isActive = currentView === item.id;

            return (
              <a
                key={item.id}
                href={`#${item.id}`}
                onClick={(e) => {
                  e.preventDefault(); // Evitamos que la página salte
                  onNavigate(item.id); // Le avisamos a App.jsx qué botón tocamos
                }}
                className={`block px-4 py-3 rounded-md transition-colors ${isActive
                    ? 'bg-gestiona-green text-gestiona-dark font-bold shadow-sm'
                    : 'hover:bg-gestiona-neutral text-gray-300 font-medium'
                  }`}
              >
                {item.label}
              </a>
            );
          })}
        </nav>
      </aside>

      {/* Área Principal */}
      <main className="flex-1 flex flex-col overflow-hidden">
        <header className="h-16 bg-white shadow-sm flex items-center justify-between px-8">
          <span className="text-gray-500 text-sm font-medium">Panel de Control</span>

          <div className="flex items-center gap-6">
            {/* --- INDICADOR DE ESTADO DEL SISTEMA --- */}
            <div className="flex items-center gap-2 text-xs font-bold text-gray-500" title={`Estado de la API: ${systemStatus}`}>
              <span className="uppercase tracking-wide">API</span>
              {systemStatus === 'checking' && <span className="w-2.5 h-2.5 bg-yellow-400 rounded-full animate-pulse"></span>}
              {systemStatus === 'ok' && <span className="w-2.5 h-2.5 bg-gestiona-green-dark rounded-full shadow-[0_0_8px_rgba(107,179,50,0.6)]"></span>}
              {systemStatus === 'error' && <span className="w-2.5 h-2.5 bg-gestiona-red rounded-full shadow-[0_0_8px_rgba(204,32,48,0.6)]"></span>}
            </div>

            {/* Perfil del Usuario */}
            <div className="flex items-center gap-3 border-l border-gray-200 pl-6">
              <span className="text-sm font-bold text-gestiona-dark">Admin</span>
              <div className="w-8 h-8 rounded-full bg-gestiona-green flex items-center justify-center text-gestiona-dark font-bold">
                A
              </div>
            </div>
          </div>
        </header>

        <div className="flex-1 overflow-y-auto p-8">
          {children}
        </div>
      </main>
    </div>
  );
};
import { useState, useEffect } from 'react'; // <-- 1. NUEVO: Importar useEffect
import { Layout } from './components/Layout';
import { TaskList } from './components/TaskList';
import { CompanyList } from './components/CompanyList';
import { AssignmentList } from './components/AssignmentList';
import { OperatorList } from './components/OperatorList';
import { Login } from './components/Login';
import { RoutineView } from './components/RoutineView';
import { PlanImport } from './components/PlanImport';
import { Settings } from './components/Settings';
import { Indicators } from './components/Indicators';
import { Tetris } from './components/Tetris';

function App() {
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [isCheckingAuth, setIsCheckingAuth] = useState(true); // <-- 2. NUEVO: Estado de carga
  const [currentView, setCurrentView] = useState('dashboard');

  // <-- 3. NUEVO: Efecto que revisa la caja fuerte (localStorage) apenas arranca la app
  useEffect(() => {
    const token = localStorage.getItem('auth_token');
    if (token) {
      setIsAuthenticated(true);
    }
    setIsCheckingAuth(false); // Ya revisó, sacamos la pantalla de carga
  }, []);

  // <-- 4. NUEVO: Pantalla de espera para que no parpadee el Login por medio segundo
  if (isCheckingAuth) {
    return (
      <div className="h-screen w-screen flex items-center justify-center bg-gray-50">
        <div className="text-gestiona-green font-bold text-xl animate-pulse">Cargando sesión...</div>
      </div>
    );
  }

  if (!isAuthenticated) {
    return <Login onLoginSuccess={() => setIsAuthenticated(true)} />;
  }

  return (
    <Layout currentView={currentView} onNavigate={setCurrentView}>
      <div className="max-w-7xl mx-auto">
        
      {currentView === 'dashboard' && (
                <>
                  <div className="mb-8 flex flex-col sm:flex-row sm:justify-between sm:items-end gap-4">
                    <div>
                      <h1 className="text-3xl font-bold text-gestiona-dark mb-2">Dashboard Operativo</h1>
                      <p className="text-gray-500">Visualización general de las rutinas de limpieza asignadas.</p>
                    </div>
                    
                    {/* --- NUEVO BOTÓN PARA IR AL TETRIS --- */}
                    <button 
                      onClick={() => setCurrentView('tetris')}
                      className="px-6 py-2.5 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-black transition-colors shadow-md flex items-center justify-center gap-2"
                    >
                      <svg className="w-5 h-5 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                      </svg>
                      Programar
                    </button>
                  </div>
                  
                  <TaskList />
                </>
              )}

        {currentView === 'empresas' && <CompanyList />}
        {currentView === 'asignaciones' && <AssignmentList />}
        {currentView === 'operarios' && <OperatorList />}
        {currentView === 'rutinas' && <RoutineView />}
        {currentView === 'importador' && <PlanImport />}
        {currentView === 'configuracion' && <Settings />}
        {currentView === 'indicadores' && <Indicators />}
        {currentView === 'tetris' && <Tetris />}

        {/* 3. Quitamos 'rutinas' del placeholder */}
        {['usuarios', 'tareas'].includes(currentView) && (
          <div className="flex flex-col items-center justify-center h-64 text-gray-500">
            <svg className="w-16 h-16 mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
            <h2 className="text-2xl font-bold mb-2">Módulo en construcción</h2>
            <p>La vista de {currentView} estará disponible pronto.</p>
          </div>
        )}

      </div>
    </Layout>
  );
}

export default App;
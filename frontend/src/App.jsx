import { useState, useEffect } from 'react';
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
import apiClient from './services/apiClient'; 

function App() {
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [isCheckingAuth, setIsCheckingAuth] = useState(true);
  const [currentView, setCurrentView] = useState('dashboard');
  const [companyName, setCompanyName] = useState('');
  const [plannings, setPlannings] = useState([]);
  const [operators, setOperators] = useState([]);
  const [isLoadingDashboard, setIsLoadingDashboard] = useState(false);

  // --- NUEVO: ESTADO PARA SABER QUÉ PLAN SE ABRE EN EL TETRIS ---
  const [activePlanningId, setActivePlanningId] = useState(null);

  // --- ESTADOS PARA MODALES ---
  const [isEditModalOpen, setIsEditModalOpen] = useState(false);
  const [editingPlan, setEditingPlan] = useState(null);
  const [editFormData, setEditFormData] = useState({
    name: '',
    date_from: '',
    date_to: '',
    status: '',
    operator_id: ''
  });

  const [isCreateModalOpen, setIsCreateModalOpen] = useState(false);
  const [createFormData, setCreateFormData] = useState({
    name: '',
    date_from: '',
    date_to: '',
    operator_id: ''
  });

  useEffect(() => {
    const token = localStorage.getItem('auth_token');
    if (token) {
      setIsAuthenticated(true);
    }
    setIsCheckingAuth(false);
  }, []);

  useEffect(() => {
    if (isAuthenticated && currentView === 'dashboard') {
      const fetchDashboardData = async () => {
        setIsLoadingDashboard(true);
        try {
          const [planningsRes, operatorsRes] = await Promise.all([
            apiClient.get('/plannings'),
            apiClient.get('/operators') 
          ]);
          setPlannings(planningsRes.data?.data || planningsRes.data || []);
          setOperators(operatorsRes.data?.data || operatorsRes.data || []);
        } catch (error) {
          console.error("Error cargando plannings/operarios:", error);
        }

        try {
          const companiesRes = await apiClient.get('/companies');
          const companiesData = companiesRes.data?.data || companiesRes.data || [];
          if (companiesData.length > 0) {
            setCompanyName(companiesData[0].name);
          }
        } catch (error) {
          console.warn("Endpoint de empresas no disponible aún.");
        }
        setIsLoadingDashboard(false);
      };
      fetchDashboardData();
    }
  }, [isAuthenticated, currentView]);

  // --- LÓGICA DE CREACIÓN (POST) ---
  const openCreateModal = () => {
    const today = new Date();
    const day = today.getDay();
    const diffToMonday = today.getDate() - day + (day === 0 ? -6 : 1);
    const monday = new Date(today.setDate(diffToMonday));
    const sunday = new Date(today.setDate(diffToMonday + 6));

    const dFrom = monday.toISOString().split('T')[0];
    const dTo = sunday.toISOString().split('T')[0];

    setCreateFormData({
      name: `Semana ${dFrom}`,
      date_from: dFrom,
      date_to: dTo,
      operator_id: ''
    });
    
    setIsCreateModalOpen(true);
  };

  const handleCreatePlanning = async (e) => {
    e.preventDefault();
    try {
      const payload = {
        name: createFormData.name,
        date_from: createFormData.date_from,
        date_to: createFormData.date_to,
        status: 'draft', 
        operator_id: createFormData.operator_id ? parseInt(createFormData.operator_id) : null
      };

      const res = await apiClient.post('/plannings', payload);
      const newPlan = res.data?.data || res.data;
      
      setPlannings(prev => [newPlan, ...prev]);
      setIsCreateModalOpen(false);
      
      // Activamos este plan nuevo y vamos al Tetris
      setActivePlanningId(newPlan.id);
      setCurrentView('tetris');
    } catch (err) {
      alert("Error al crear la planificación. Revisa que las fechas sean válidas.");
      console.error(err);
    }
  };

  // --- LÓGICA DE EDICIÓN (PUT) ---
  const openEditModal = (plan) => {
    setEditingPlan(plan);
    setEditFormData({
      name: plan.name || '',
      date_from: plan.date_from || '',
      date_to: plan.date_to || '',
      status: plan.status || 'draft',
      operator_id: plan.operator_id || ''
    });
    setIsEditModalOpen(true);
  };

  const handleUpdatePlanning = async (e) => {
    e.preventDefault();
    try {
      const res = await apiClient.put(`/plannings/${editingPlan.id}`, editFormData); 
      const updatedPlan = res.data?.data || res.data;
      setPlannings(prev => prev.map(p => p.id === updatedPlan.id ? updatedPlan : p));
      setIsEditModalOpen(false);
    } catch (err) {
      alert("Error al actualizar la planificación.");
      console.error(err);
    }
  };

  const handleAssignPlanningOperator = async (planId, operatorId) => {
    if (!operatorId) return; 
    setPlannings(prev => prev.map(p => p.id === planId ? { ...p, operator_id: parseInt(operatorId) } : p));
    try {
      const res = await apiClient.post(`/plannings/${planId}/assign-operator`, {
        operator_id: parseInt(operatorId)
      });
      const updatedPlan = res.data?.data || res.data;
      setPlannings(prev => prev.map(p => p.id === planId ? updatedPlan : p));
    } catch (err) {
      alert("Error al asignar el operador. Verifica que esté activo.");
      console.error(err);
    }
  };

  const handleDeletePlanning = (id) => {
    if (!window.confirm("¿Seguro que deseas eliminar esta planificación?")) return;
    setPlannings(prev => prev.filter(plan => plan.id !== id));
    apiClient.delete(`/plannings/${id}`).catch((err) => console.warn("Error al borrar", err));
  };

  const handleDuplicatePlanning = async (plan) => {
    try {
      const addDays = (dateStr, days) => {
        const date = new Date(dateStr);
        date.setDate(date.getDate() + days);
        return date.toISOString().split('T')[0];
      };
      const nextWeekFrom = addDays(plan.date_from, 7);
      const nextWeekTo = addDays(plan.date_to, 7);

      const res = await apiClient.post(`/plannings/${plan.id}/duplicate`, { 
        date_from: nextWeekFrom,
        date_to: nextWeekTo
      });
      const newPlan = res.data?.data || res.data;
      setPlannings(prev => [newPlan, ...prev]);
      alert(`¡Plan duplicado! Próxima semana: ${nextWeekFrom}`);
    } catch (err) {
      alert("Error al duplicar.");
    }
  };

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
                <h1 className="text-3xl font-bold text-gestiona-dark mb-2">
                  Dashboard Operativo {companyName ? `- ${companyName}` : ''}
                </h1>
                <p className="text-gray-500">Gestión de planificaciones de la empresa.</p>
              </div>
              
              <button 
                onClick={openCreateModal}
                title="Crear una nueva planificación semanal"
                className="px-6 py-2.5 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-black transition-colors shadow-md flex items-center justify-center gap-2"
              >
                <svg className="w-5 h-5 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                Programar Nueva Semana
              </button>
            </div>

            <div className="mb-10">
              <h2 className="text-xl font-bold text-gestiona-dark mb-4">Mis Planificaciones</h2>
              
              {isLoadingDashboard ? (
                <div className="text-gray-400 font-bold animate-pulse p-4 text-center">Sincronizando...</div>
              ) : (
                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                  {plannings.map(plan => (
                    <div key={plan.id} className="bg-white p-5 rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition-shadow flex flex-col group">
                      
                      <div className="flex justify-between items-start mb-3">
                        <h3 className="font-bold text-lg text-gestiona-dark truncate pr-2" title={`Planificación: ${plan.name}`}>{plan.name}</h3>
                        <div className="flex items-center gap-1 flex-shrink-0">
                          <span className={`px-2 py-0.5 text-[9px] font-black uppercase rounded text-white ${plan.status === 'draft' ? 'bg-gray-400' : 'bg-blue-500'}`} title="Estado actual">
                            {plan.status}
                          </span>
                          
                          <button 
                            onClick={() => openEditModal(plan)}
                            className="text-gray-300 hover:text-blue-500 transition-colors p-1"
                            title="Editar parámetros del plan (Nombre, fechas, estado)"
                          >
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                          </button>

                          <button onClick={() => handleDuplicatePlanning(plan)} className="text-gray-300 hover:text-gestiona-green transition-colors p-1" title="Duplicar para la próxima semana">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                          </button>

                          <button onClick={() => handleDeletePlanning(plan.id)} className="text-gray-300 hover:text-red-500 transition-colors p-1" title="Eliminar definitivamente">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                          </button>
                        </div>
                      </div>

                      <div className="text-xs text-gray-500 mb-3 flex items-center gap-2" title="Vigencia del plan">
                        <svg className="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        {plan.date_from} al {plan.date_to}
                      </div>

                      <div className="mb-4 mt-auto">
                        <select 
                          className="w-full text-xs font-bold p-2 rounded-lg border border-gray-200 text-gray-600 outline-none bg-gray-50 hover:bg-gray-100 cursor-pointer transition-colors"
                          value={plan.operator_id || ''}
                          onChange={(e) => handleAssignPlanningOperator(plan.id, e.target.value)}
                          title="Fijar responsable principal para este plan"
                        >
                          <option value="">👤 Sin responsable asignado</option>
                          {operators.map(op => <option key={op.id} value={op.id}>{op.name}</option>)}
                        </select>
                      </div>
                      
                      <div className="pt-3 border-t border-gray-50 flex justify-between items-center text-[10px] font-bold">
                        <span className="text-gray-400 uppercase tracking-widest" title="Referencia de base de datos">ID: {plan.id}</span>
                        <button 
                          onClick={() => {
                            setActivePlanningId(plan.id);
                            setCurrentView('tetris');
                          }} 
                          className="text-gestiona-green hover:underline flex items-center gap-1" 
                          title="Ver tareas y módulos en el calendario"
                        >
                          Ir al Tetris &rarr;
                        </button>
                      </div>
                    </div>
                  ))}
                </div>
              )}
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
        
        {/* --- EL COMPONENTE TETRIS AHORA RECIBE EL PLAN SELECCIONADO --- */}
        {currentView === 'tetris' && (
          <Tetris 
            activePlanning={
              activePlanningId 
                ? plannings.find(p => p.id === activePlanningId) 
                : (plannings.length > 0 ? plannings[0] : null)
            } 
            onBack={() => setCurrentView('dashboard')} 
          />
        )}

        {['usuarios', 'tareas'].includes(currentView) && (
          <div className="flex flex-col items-center justify-center h-64 text-gray-500">
            <svg className="w-16 h-16 mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
            <h2 className="text-2xl font-bold mb-2">Módulo en construcción</h2>
            <p>La vista de {currentView} estará disponible pronto.</p>
          </div>
        )}

        {/* --- MODAL DE EDICIÓN --- */}
        {isEditModalOpen && (
          <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-[100] p-4 backdrop-blur-sm">
            <div className="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
              <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h2 className="text-xl font-black text-gestiona-dark italic">Editar Planificación</h2>
                <button onClick={() => setIsEditModalOpen(false)} className="text-gray-400 hover:text-black transition-colors">
                  <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
              </div>

              <form onSubmit={handleUpdatePlanning} className="p-6 space-y-4">
                <div>
                  <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Nombre</label>
                  <input 
                    type="text" 
                    className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                    value={editFormData.name}
                    onChange={(e) => setEditFormData({...editFormData, name: e.target.value})}
                    required
                  />
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Desde</label>
                    <input 
                      type="date" 
                      className="w-full p-2 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                      value={editFormData.date_from}
                      onChange={(e) => setEditFormData({...editFormData, date_from: e.target.value})}
                    />
                  </div>
                  <div>
                    <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Hasta</label>
                    <input 
                      type="date" 
                      className="w-full p-2 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                      value={editFormData.date_to}
                      onChange={(e) => setEditFormData({...editFormData, date_to: e.target.value})}
                    />
                  </div>
                </div>

                <div>
                  <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Estado</label>
                  <select 
                    className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold outline-none"
                    value={editFormData.status}
                    onChange={(e) => setEditFormData({...editFormData, status: e.target.value})}
                  >
                    <option value="draft">Borrador (Draft)</option>
                    <option value="published">Publicado</option>
                  </select>
                </div>

                <div>
                  <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Operador Responsable</label>
                  <select 
                    className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold outline-none"
                    value={editFormData.operator_id}
                    onChange={(e) => setEditFormData({...editFormData, operator_id: e.target.value})}
                  >
                    <option value="">Sin asignar</option>
                    {operators.map(op => <option key={op.id} value={op.id}>{op.name}</option>)}
                  </select>
                </div>

                <div className="pt-4 flex gap-3">
                  <button type="button" onClick={() => setIsEditModalOpen(false)} className="flex-1 py-3 font-bold text-gray-400 hover:text-gray-600 transition-colors">Cancelar</button>
                  <button type="submit" className="flex-1 py-3 bg-gestiona-dark text-white font-bold rounded-xl shadow-lg hover:bg-black transition-all">Guardar Cambios</button>
                </div>
              </form>
            </div>
          </div>
        )}

        {/* --- MODAL DE CREACIÓN --- */}
        {isCreateModalOpen && (
          <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-[100] p-4 backdrop-blur-sm">
            <div className="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-200">
              <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h2 className="text-xl font-black text-gestiona-dark">Nueva Planificación</h2>
                <button onClick={() => setIsCreateModalOpen(false)} className="text-gray-400 hover:text-black transition-colors">
                  <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
              </div>

              <form onSubmit={handleCreatePlanning} className="p-6 space-y-4">
                <div>
                  <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Nombre del Plan</label>
                  <input 
                    type="text" 
                    placeholder="Ej. Semana 14-20 Abril"
                    className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                    value={createFormData.name}
                    onChange={(e) => setCreateFormData({...createFormData, name: e.target.value})}
                  />
                </div>

                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Desde</label>
                    <input 
                      type="date" 
                      className="w-full p-2 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                      value={createFormData.date_from}
                      onChange={(e) => setCreateFormData({...createFormData, date_from: e.target.value})}
                      required
                    />
                  </div>
                  <div>
                    <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Hasta</label>
                    <input 
                      type="date" 
                      className="w-full p-2 bg-gray-50 border border-gray-200 rounded-xl font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
                      value={createFormData.date_to}
                      onChange={(e) => setCreateFormData({...createFormData, date_to: e.target.value})}
                      required
                    />
                  </div>
                </div>

                <div>
                  <label className="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1 block">Operador Principal (Opcional)</label>
                  <select 
                    className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold outline-none"
                    value={createFormData.operator_id}
                    onChange={(e) => setCreateFormData({...createFormData, operator_id: e.target.value})}
                  >
                    <option value="">Sin asignar</option>
                    {operators.map(op => <option key={op.id} value={op.id}>{op.name}</option>)}
                  </select>
                  <p className="text-[10px] text-gray-400 mt-1 px-1">Si lo asignás acá, los módulos y tareas que crees heredarán este operador automáticamente.</p>
                </div>

                <div className="pt-4 flex gap-3">
                  <button type="button" onClick={() => setIsCreateModalOpen(false)} className="flex-1 py-3 font-bold text-gray-400 hover:text-gray-600 transition-colors">Cancelar</button>
                  <button type="submit" className="flex-1 py-3 bg-gestiona-dark text-white font-bold rounded-xl shadow-lg hover:bg-black transition-all flex justify-center items-center gap-2">
                    Crear y Programar &rarr;
                  </button>
                </div>
              </form>
            </div>
          </div>
        )}

      </div>
    </Layout>
  );
}

export default App;
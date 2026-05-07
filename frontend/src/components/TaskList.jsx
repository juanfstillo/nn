import { useEffect, useState } from 'react';
import apiClient from '../services/apiClient';

// --- UTILIDAD PARA FORMATEAR FECHA ---
const formatDate = (dateString) => {
  if (!dateString) return '-';
  const parts = dateString.split('-');
  if (parts.length !== 3) return dateString; // Por si viene en otro formato raro
  const [year, month, day] = parts;
  return `${day}/${month}/${year}`;
};

export const TaskList = () => {
  const [plannings, setPlannings] = useState([]);
  const [catalogTasks, setCatalogTasks] = useState([]); 
  const [selectedPlanId, setSelectedPlanId] = useState(null);
  const [tasks, setTasks] = useState([]);
  
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  
  // Estados para el modal de detalle
  const [selectedTask, setSelectedTask] = useState(null);

  // 1. OBTENER LISTADO DE PLANES Y EL CATÁLOGO DE TAREAS JUNTOS
  useEffect(() => {
    const fetchInitialData = async () => {
      try {
        setLoading(true);
        // Traemos los planes y el catálogo de tareas en paralelo
        const [planRes, tasksRes] = await Promise.all([
            apiClient.get('/plannings'),
            apiClient.get('/tasks')
        ]);
        
        const list = planRes.data?.data || planRes.data || [];
        const fetchedTasks = tasksRes.data?.data || tasksRes.data || [];
        
        setPlannings(list);
        setCatalogTasks(fetchedTasks);

        // Si hay planes, seleccionamos el más reciente por defecto
        if (list.length > 0) {
          setSelectedPlanId(list[list.length - 1].id);
        }
      } catch (err) {
        setError("No se pudieron cargar las planificaciones ni las tareas.");
      } finally {
        setLoading(false);
      }
    };
    fetchInitialData();
  }, []);

  // 2. CARGAR VISTA RICA DEL PLAN SELECCIONADO Y CRUZAR LOS DATOS
  useEffect(() => {
    if (!selectedPlanId) return;

    const fetchPlanDetail = async () => {
      try {
        setLoading(true);
        const res = await apiClient.get(`/plannings/${selectedPlanId}/full`);
        const fullData = res.data?.data || res.data || {};

        const allAssignments = [];
        if (fullData.work_modules) {
          fullData.work_modules.forEach(module => {
            if (module.assignments) {
              module.assignments.forEach(assign => {
                
                // CRUCE DE DATOS: Buscamos la tarea en el catálogo usando el task_id
                const taskFromCatalog = catalogTasks.find(t => String(t.id) === String(assign.task_id));

                allAssignments.push({
                  ...assign,
                  // Sacamos la info del catálogo para poblar la tabla visualmente
                  task_name: taskFromCatalog?.name || `Tarea Desconocida (ID: ${assign.task_id})`,
                  sector_name: taskFromCatalog?.sector || '-',
                  subsector_name: taskFromCatalog?.subsector || '-',
                  surface_type: taskFromCatalog?.rubro || '-',
                  surface_area: assign.surface_area || '-', // Este dato suele venir nulo a menos que el backend lo exponga
                  time_per_task: taskFromCatalog?.tiempoPorVez || '-',
                  frequencies: taskFromCatalog?.frecuencia || '-',
                  
                  // Datos propios del módulo/asignación
                  scheduled_date: module.scheduled_date,
                  duration: module.duration_hours,
                  status: assign.status || 'pending',
                  description: assign.description || ''
                });
              });
            }
          });
        }
        setTasks(allAssignments);
      } catch (err) {
        setError("Error al obtener el detalle del plan operativo.");
      } finally {
        setLoading(false);
      }
    };
    
    // Solo ejecutamos esto si ya tenemos el catálogo cargado, sino el cruce falla
    if (catalogTasks.length > 0) {
        fetchPlanDetail();
    }
    
  }, [selectedPlanId, catalogTasks]);

  if (loading && plannings.length === 0) {
    return <div className="p-20 text-center animate-pulse font-bold text-gray-400">Sincronizando con el servidor...</div>;
  }

  return (
    <div className="space-y-6">
      {/* Selector de Planificación Activa */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <div>
          <h2 className="text-xl font-black text-gestiona-dark">Dashboard Operativo</h2>
          <p className="text-xs text-gray-500">Gestión de asignaciones por semana</p>
        </div>
        
        <div className="flex items-center gap-2 w-full md:w-auto">
          <label className="text-xs font-bold text-gray-400 uppercase">Plan Actual:</label>
          <select 
            value={selectedPlanId || ''} 
            onChange={(e) => setSelectedPlanId(e.target.value)}
            className="flex-1 md:w-64 p-2 bg-gray-50 border border-gray-300 rounded-lg text-sm font-bold focus:ring-2 focus:ring-gestiona-green outline-none"
          >
            {plannings.length === 0 && <option>No hay planes creados</option>}
            {plannings.map(p => (
              <option key={p.id} value={p.id}>{p.name} ({formatDate(p.date_from)})</option>
            ))}
          </select>
        </div>
      </div>

      {/* Tabla de Asignaciones Reales */}
      <div className="ck-table-wrapper">
        <div className="ck-table-header">
          <h2 className="ck-table-title">Asignaciones del Plan</h2>
          <span className="px-3 py-1 bg-gestiona-green text-gestiona-dark rounded-full text-xs font-black">
            {tasks.length} TAREAS
          </span>
        </div>

        <div className="ck-table-scroll">
          <table className="ck-table">
            <thead className="ck-thead">
              <tr>
                <th className="ck-th">Sector</th>
                <th className="ck-th">SubSector</th>
                <th className="ck-th">Tarea</th>
                <th className="ck-th">Tipo de superficie</th>
                <th className="ck-th">Superficie aprox (m2)</th>
                <th className="ck-th">Tpo/vez (min)</th>
                <th className="ck-th">Frecuencias</th>
                <th className="ck-th">Programa ejecución</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              {tasks.map((item) => (
                <tr key={item.id} className="ck-tr hover:bg-gray-50 transition-colors">
                  <td className="ck-td">{item.sector_name}</td>
                  <td className="ck-td">{item.subsector_name}</td>
                  <td className="ck-td-primary">
                    <div 
                      className="font-bold text-blue-600 cursor-pointer hover:underline"
                      onClick={() => setSelectedTask(item)}
                      title="Ver ficha técnica"
                    >
                      {item.task_name}
                    </div>
                  </td>
                  <td className="ck-td">{item.surface_type}</td>
                  <td className="ck-td">{item.surface_area}</td>
                  <td className="ck-td">{item.time_per_task}</td>
                  <td className="ck-td">{item.frequencies}</td>
                  <td className="ck-td">{formatDate(item.scheduled_date)}</td>
                </tr>
              ))}
              {tasks.length === 0 && !loading && (
                <tr>
                  <td colSpan="8" className="py-20 text-center text-gray-400 italic">
                    Este plan no tiene tareas asignadas todavía. 
                    <br /> 
                    Usa el módulo de "Rutinas" o "Tetris" para poblarlo.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* Modal Detalle Tarea */}
      {selectedTask && (
        <div className="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden animate-fade-in-up">
            <div className="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
              <div>
                  <h3 className="text-xl font-black text-gray-800">Ficha de Asignación</h3>
                  <p className="text-xs font-bold text-gray-400 uppercase tracking-widest">ID: {selectedTask.id}</p>
              </div>
              <button onClick={() => setSelectedTask(null)} className="p-2 text-gray-400 hover:bg-gray-200 hover:text-gray-800 rounded-full transition-colors">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>
            
            <div className="p-6 space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <div className="p-4 bg-gray-50 border border-gray-100 rounded-xl shadow-sm">
                  <p className="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-1">Tarea a ejecutar</p>
                  <p className="font-bold text-gray-800">{selectedTask.task_name}</p>
                </div>
                <div className="p-4 bg-gray-50 border border-gray-100 rounded-xl shadow-sm">
                  <p className="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-1">Estado Actual</p>
                  <span className={`px-2 py-1 text-xs font-black rounded-md uppercase ${
                      selectedTask.status === 'completed' ? 'bg-green-100 text-green-700' :
                      selectedTask.status === 'in_progress' ? 'bg-blue-100 text-blue-700' :
                      'bg-yellow-100 text-yellow-700'
                  }`}>
                      {selectedTask.status}
                  </span>
                </div>
                
                <div className="p-4 bg-gray-50 border border-gray-100 rounded-xl shadow-sm">
                  <p className="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-1">Sector / Ubicación</p>
                  <p className="font-bold text-gray-800 text-sm">{selectedTask.sector_name} &gt; {selectedTask.subsector_name}</p>
                </div>
                
                <div className="p-4 bg-gray-50 border border-gray-100 rounded-xl shadow-sm">
                  <p className="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-1">Día planificado</p>
                  <p className="font-bold text-gray-800 text-sm">{formatDate(selectedTask.scheduled_date)}</p>
                </div>
              </div>

              <div className="p-4 bg-gray-50 border border-gray-100 rounded-xl shadow-sm">
                <p className="text-[10px] font-black text-gray-400 uppercase tracking-wider mb-2">Descripción / Observaciones técnicas</p>
                <p className="text-sm text-gray-600 leading-relaxed">
                  {selectedTask.description || 'Sin descripción técnica adicional ni observaciones guardadas para esta tarea.'}
                </p>
              </div>
            </div>

            <div className="p-4 bg-white border-t border-gray-100 flex justify-end">
              <button onClick={() => setSelectedTask(null)} className="px-6 py-3 bg-gestiona-dark hover:bg-black transition-colors text-white text-sm font-black tracking-wide rounded-xl shadow-md">
                  Cerrar Ficha
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
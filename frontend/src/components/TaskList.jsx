import { useEffect, useState } from 'react';
import apiClient from '../services/apiClient';

export const TaskList = () => {
  const [plannings, setPlannings] = useState([]);
  const [selectedPlanId, setSelectedPlanId] = useState(null);
  const [tasks, setTasks] = useState([]);
  
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  
  // Estados para el modal de detalle
  const [selectedTask, setSelectedTask] = useState(null);

  // 1. OBTENER LISTADO DE PLANES (Checklist Punto 3)
  useEffect(() => {
    const fetchInitialData = async () => {
      try {
        setLoading(true);
        const res = await apiClient.get('/plannings');
        const list = res.data?.data || res.data || [];
        setPlannings(list);

        // Si hay planes, seleccionamos el más reciente por defecto
        if (list.length > 0) {
          setSelectedPlanId(list[list.length - 1].id);
        }
      } catch (err) {
        setError("No se pudieron cargar las planificaciones.");
      } finally {
        setLoading(false);
      }
    };
    fetchInitialData();
  }, []);

  // 2. CARGAR VISTA RICA DEL PLAN SELECCIONADO (Checklist Punto 4)
  useEffect(() => {
    if (!selectedPlanId) return;

    const fetchPlanDetail = async () => {
      try {
        setLoading(true);
        // GET /api/plannings/{id}/full trae el árbol completo con módulos y asignaciones
        const res = await apiClient.get(`/plannings/${selectedPlanId}/full`);
        const fullData = res.data?.data || res.data || {};

        // Aplanamos: de módulos -> asignaciones
        const allAssignments = [];
        if (fullData.work_modules) {
          fullData.work_modules.forEach(module => {
            if (module.assignments) {
              module.assignments.forEach(assign => {
                allAssignments.push({
                  ...assign,
                  // Guardamos datos del módulo por si los necesitamos
                  scheduled_date: module.scheduled_date,
                  duration: module.duration_hours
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
    fetchPlanDetail();
  }, [selectedPlanId]);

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
              <option key={p.id} value={p.id}>{p.name} ({p.date_from})</option>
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
                <th className="ck-th">Tarea</th>
                <th className="ck-th">Fecha Prog.</th>
                <th className="ck-th">Estado</th>
                <th className="ck-th text-center">Acciones</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              {tasks.map((item) => (
                <tr key={item.id} className="ck-tr">
                  <td className="ck-td-primary">
                    <div className="font-bold">{item.task_name}</div>
                    <div className="text-[10px] text-gray-400 uppercase">{item.location_name} / {item.area_name}</div>
                  </td>
                  <td className="ck-td-secondary font-mono">{item.scheduled_date}</td>
                  <td className="ck-td">
                    <span className={`px-2 py-1 rounded text-[10px] font-black uppercase ${
                      item.status === 'completed' ? 'bg-green-100 text-green-700' : 
                      item.status === 'in_progress' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'
                    }`}>
                      {item.status}
                    </span>
                  </td>
                  <td className="ck-td-actions">
                    <button 
                      onClick={() => setSelectedTask(item)}
                      className="p-2 bg-gestiona-dark text-white rounded hover:bg-black transition-colors mx-auto flex"
                    >
                      <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                    </button>
                  </td>
                </tr>
              ))}
              {tasks.length === 0 && !loading && (
                <tr>
                  <td colSpan="4" className="py-20 text-center text-gray-400 italic">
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

      {/* MODAL DETALLE (Basado en el Snapshot del Plan) */}
      {selectedTask && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden animate-fade-in-up">
            <div className="p-6 border-b border-gray-100 flex justify-between items-center">
              <h3 className="text-xl font-bold">Ficha de Asignación #{selectedTask.id}</h3>
              <button onClick={() => setSelectedTask(null)} className="text-gray-400 hover:text-red-500">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>
            <div className="p-6 space-y-4">
              <div className="grid grid-cols-2 gap-4">
                <div className="p-3 bg-gray-50 rounded">
                  <p className="text-[10px] font-bold text-gray-400 uppercase">Tarea</p>
                  <p className="font-bold">{selectedTask.task_name}</p>
                </div>
                <div className="p-3 bg-gray-50 rounded">
                  <p className="text-[10px] font-bold text-gray-400 uppercase">Estado Actual</p>
                  <p className="font-bold text-gestiona-green-dark uppercase">{selectedTask.status}</p>
                </div>
              </div>
              <div className="p-3 bg-gray-50 rounded">
                <p className="text-[10px] font-bold text-gray-400 uppercase">Descripción / Observaciones</p>
                <p className="text-sm">{selectedTask.description || 'Sin descripción técnica adicional.'}</p>
              </div>
            </div>
            <div className="p-4 bg-gray-50 border-t flex justify-end">
              <button onClick={() => setSelectedTask(null)} className="px-6 py-2 bg-gestiona-dark text-white font-bold rounded-lg">Cerrar</button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
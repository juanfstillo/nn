import { useEffect, useState } from 'react';
import apiClient from '../services/apiClient';

export const AssignmentList = () => {
  const [assignments, setAssignments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Fecha seleccionada (por defecto hoy, en formato YYYY-MM-DD para la API)
  const [selectedDate, setSelectedDate] = useState(new Date().toISOString().split('T')[0]);

  // Estados para el Modal de Detalle
  const [selectedAssignment, setSelectedAssignment] = useState(null);
  const [actionLoading, setActionLoading] = useState(false);

  // 1. CARGAR ASIGNACIONES (GET /api/me/assignments)
  const fetchAssignments = async () => {
    try {
      setLoading(true);
      setError(null);
      
      const response = await apiClient.get('/me/assignments', {
        params: { date: selectedDate }
      });
      
      // La API devuelve un objeto con "data" y "meta"
      setAssignments(response.data?.data || response.data || []); 
    } catch (err) {
      setError(err.message || "Error al obtener tus asignaciones");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchAssignments();
  }, [selectedDate]); // Se recarga automáticamente si el operario cambia la fecha

  // --- 2. ACCIONES DE EJECUCIÓN (POST /start y POST /complete) ---
  const handleAction = async (actionType, id) => {
    try {
      setActionLoading(true);
      
      const endpoint = actionType === 'start' 
        ? `/assignments/${id}/start` 
        : `/assignments/${id}/complete`;

      const response = await apiClient.post(endpoint);
      const updatedData = response.data?.data || response.data;

      // Actualizamos la lista local al instante sin volver a llamar a la API
      setAssignments(prev => prev.map(a => 
        a.id === id ? { ...a, status: updatedData.status } : a
      ));
      
      // Actualizamos el estado dentro del modal para que la UI reaccione
      if (actionType === 'complete') {
        setSelectedAssignment(null); // Cerramos el modal al terminar
        alert("¡Excelente! Tarea marcada como completada.");
      } else {
        setSelectedAssignment(prev => ({ ...prev, status: updatedData.status }));
      }

    } catch (err) {
      // Manejo de errores 422 documentados (ej: intentar iniciar algo ya iniciado)
      const errorMsg = err.details?.status?.[0] || err.message || `Error al ${actionType} la asignación`;
      alert(`⚠️ Regla del sistema: ${errorMsg}`);
    } finally {
      setActionLoading(false);
    }
  };

  // Helper visual para las etiquetas
  const getStatusBadge = (status) => {
    switch(status) {
      case 'in_progress':
        return <span className="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-[10px] font-black uppercase tracking-wide border border-blue-200 shadow-sm">En Progreso</span>;
      case 'completed':
        return <span className="px-3 py-1 bg-green-100 text-gestiona-green-dark rounded-full text-[10px] font-black uppercase tracking-wide border border-green-200 shadow-sm">Completada</span>;
      default:
        return <span className="px-3 py-1 bg-gray-100 text-gray-500 rounded-full text-[10px] font-black uppercase tracking-wide border border-gray-200 shadow-sm">Pendiente</span>;
    }
  };

  return (
    <>
      <div className="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-end gap-4">
        <div>
          <h2 className="text-3xl font-bold text-gestiona-dark mb-2">Mi Turno</h2>
          <p className="text-gray-500 text-sm">Tareas operativas asignadas para tu jornada.</p>
        </div>
        
        <div className="flex gap-2">
          <input 
            type="date"
            value={selectedDate}
            onChange={(e) => setSelectedDate(e.target.value)}
            className="px-4 py-2 bg-white border border-gray-200 text-gray-700 font-bold rounded-lg focus:outline-none focus:border-gestiona-green shadow-sm"
          />
          <button 
            onClick={fetchAssignments}
            className="px-4 py-2 bg-white border border-gray-200 text-gestiona-dark font-bold rounded-lg hover:bg-gray-50 shadow-sm transition-colors"
          >
            Refrescar
          </button>
        </div>
      </div>

      {error && (
        <div className="mb-6 p-4 bg-red-50 text-gestiona-red rounded-lg border border-red-200 font-bold text-sm">
          {error}
        </div>
      )}

      {/* --- VISTA TIPO TARJETAS (Optimizada para móviles) --- */}
      {loading ? (
        <div className="py-20 text-center font-bold text-gray-400 animate-pulse border-2 border-dashed border-gray-200 rounded-xl">
          Descargando tu hoja de ruta...
        </div>
      ) : assignments.length === 0 ? (
        <div className="col-span-full py-16 text-center bg-white rounded-xl border border-dashed border-gray-300 shadow-sm">
          <div className="w-16 h-16 bg-green-50 text-gestiona-green rounded-full flex items-center justify-center mx-auto mb-4">
            <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
          </div>
          <h3 className="text-xl font-bold text-gestiona-dark mb-1">Día libre o sin carga</h3>
          <p className="text-gray-500 text-sm">No tienes tareas programadas para la fecha seleccionada.</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {assignments.map((assignment) => (
            <div key={assignment.id} className="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow flex flex-col group">
              
              <div className={`p-4 border-b ${assignment.status === 'in_progress' ? 'bg-blue-50 border-blue-100' : 'bg-gray-50 border-gray-100'} flex justify-between items-start`}>
                <div className="pr-4">
                  <p className="text-[10px] text-gray-400 font-black mb-1 uppercase tracking-widest">
                    {assignment.location_name || 'Ubicación General'}
                  </p>
                  <h3 className="font-bold text-lg text-gestiona-dark leading-tight group-hover:text-gestiona-green transition-colors">
                    {assignment.task_name || 'Rutina de Limpieza'}
                  </h3>
                  <p className="text-xs text-gray-400 font-bold mt-1">
                    ID: {assignment.id} | Fecha: {assignment.scheduled_date}
                  </p>
                </div>
                <div className="flex-shrink-0">
                  {getStatusBadge(assignment.status)}
                </div>
              </div>

              <div className="p-5 flex-1 flex flex-col justify-between gap-4">
                <div>
                  <p className="text-sm text-gray-600 mb-3 line-clamp-3">
                    {assignment.description || 'Completar los pasos indicados en la rutina correspondiente al área.'}
                  </p>
                </div>

                {assignment.status === 'completed' ? (
                  <div className="w-full py-3 bg-gray-100 text-gray-400 text-sm font-bold rounded-xl text-center flex items-center justify-center gap-2 cursor-not-allowed">
                    <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
                    Finalizada
                  </div>
                ) : (
                  <button 
                    onClick={() => setSelectedAssignment(assignment)}
                    className="w-full py-3 bg-gestiona-dark text-white font-bold rounded-xl hover:bg-black transition-colors shadow-sm text-sm"
                  >
                    Ver y Ejecutar
                  </button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      {/* --- MODAL DE EJECUCIÓN DE TAREA --- */}
      {selectedAssignment && (
        <div className="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-gestiona-dark/90 backdrop-blur-sm">
          <div className="bg-white sm:rounded-3xl rounded-t-3xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col animate-fade-in-up">
            
            <div className="p-6 border-b border-gray-100 flex justify-between items-start bg-gray-50">
              <div>
                {getStatusBadge(selectedAssignment.status)}
                <h2 className="text-2xl font-black text-gestiona-dark mt-3">{selectedAssignment.task_name || 'Rutina de Limpieza'}</h2>
                <p className="text-sm text-gray-500 font-bold mt-1 uppercase tracking-wider">{selectedAssignment.location_name || 'Ubicación General'}</p>
              </div>
              <button onClick={() => setSelectedAssignment(null)} className="p-2 text-gray-400 hover:text-black bg-white rounded-full shadow-sm transition-colors">
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            <div className="p-6 bg-white flex-1">
              <h4 className="font-bold text-[10px] text-gray-400 uppercase tracking-widest mb-2">Instrucciones de la tarea</h4>
              <p className="text-gray-700 text-sm bg-gray-50 p-4 rounded-xl border border-gray-100 mb-8 leading-relaxed">
                {selectedAssignment.description || 'Sin descripción detallada. Siga el protocolo estándar.'}
              </p>

              {/* Controles de Acción Restrictivos según Documentación */}
              <div className="flex flex-col gap-3">
                {(!selectedAssignment.status || selectedAssignment.status === 'pending' || selectedAssignment.status === 'draft') && (
                  <button 
                    onClick={() => handleAction('start', selectedAssignment.id)}
                    disabled={actionLoading}
                    className="w-full py-4 bg-blue-600 text-white text-lg font-black tracking-tight rounded-xl hover:bg-blue-700 transition-colors shadow-lg flex justify-center items-center gap-2 disabled:opacity-50"
                  >
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    {actionLoading ? 'INICIANDO...' : 'EMPEZAR AHORA'}
                  </button>
                )}

                {selectedAssignment.status === 'in_progress' && (
                  <button
                    onClick={() => handleAction('complete', selectedAssignment.id)}
                    disabled={actionLoading}
                    className="w-full py-4 bg-gestiona-dark text-gestiona-green text-lg font-black tracking-tight rounded-xl hover:bg-black transition-colors shadow-lg flex justify-center items-center gap-2 disabled:opacity-50"
                  >
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
                    {actionLoading ? 'PROCESANDO...' : 'FINALIZAR TAREA'}
                  </button>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
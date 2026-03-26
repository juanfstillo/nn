import { useEffect, useState } from 'react';
import { formatUTCTime } from '../utils/dateFormatter';

export const AssignmentList = () => {
  const [assignments, setAssignments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Estados para el Modal de Detalle
  const [selectedAssignment, setSelectedAssignment] = useState(null);
  const [actionLoading, setActionLoading] = useState(false);

  // 1. Cargar las asignaciones del usuario (operario)
  const fetchAssignments = async () => {
    try {
      setLoading(true);
      const response = await fetch(`${import.meta.env.VITE_API_URL}/api/me/assignments`);
      if (!response.ok) throw new Error('Error al obtener tus asignaciones');
      
      const json = await response.json();
      setAssignments(json.data || json); 
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchAssignments();
  }, []);

  // --- ACCIONES DEL OPERARIO ---

  const handleAction = async (actionType, id) => {
    try {
      setActionLoading(true);
      
      // Mapeamos la acción a la URL correcta
      let url = `${import.meta.env.VITE_API_URL}/api/assignments/${id}`;
      let method = 'POST';

      if (actionType === 'start') url += '/start';
      if (actionType === 'complete') url += '/complete';
      if (actionType === 'pause') {
          url += '/status';
          method = 'PATCH';
      }

      const response = await fetch(url, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: actionType === 'pause' ? JSON.stringify({ status: 'paused' }) : null
      });

      if (!response.ok) throw new Error(`Error al ${actionType} la asignación`);

      // Refrescamos la lista para ver el nuevo estado
      await fetchAssignments();
      
      // Si el modal está abierto, lo actualizamos o lo cerramos si se completó
      if (actionType === 'complete') {
        setSelectedAssignment(null);
      } else {
        // Simulamos la actualización local del modal
        setSelectedAssignment(prev => ({ 
            ...prev, 
            status: actionType === 'start' ? 'in_progress' : 'paused' 
        }));
      }

    } catch (err) {
      alert(err.message); // En una app real usaríamos un toast/snackbar
    } finally {
      setActionLoading(false);
    }
  };

  // Helper para pintar el estado de la tarjeta
  const getStatusBadge = (status) => {
    switch(status) {
      case 'in_progress':
        return <span className="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-bold uppercase tracking-wide border border-blue-200">En Progreso</span>;
      case 'completed':
        return <span className="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-bold uppercase tracking-wide border border-green-200">Completada</span>;
      default:
        return <span className="px-3 py-1 bg-gray-100 text-gray-800 rounded-full text-xs font-bold uppercase tracking-wide border border-gray-200">Pendiente</span>;
    }
  };

  if (loading && assignments.length === 0) {
    return <div className="py-20 text-center font-bold text-gestiona-dark animate-pulse">Cargando tus asignaciones de hoy...</div>;
  }

  return (
    <>
      <div className="mb-6 flex justify-between items-end">
        <div>
          <h2 className="text-3xl font-bold text-gestiona-dark mb-2">Mi Turno</h2>
          <p className="text-gray-500">Tareas de limpieza asignadas para el día de hoy.</p>
        </div>
        <button 
          onClick={fetchAssignments}
          className="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 flex items-center gap-2 shadow-sm"
        >
          <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
          Actualizar
        </button>
      </div>

      {error && (
        <div className="mb-6 p-4 bg-red-50 text-gestiona-red rounded-lg border border-red-200">
          {error}
        </div>
      )}

      {/* --- VISTA TIPO TARJETAS (Ideal para el operario) --- */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {assignments.map((assignment) => (
          <div key={assignment.id} className="bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden hover:shadow-lg transition-shadow flex flex-col">
            
            <div className={`p-4 border-b ${assignment.status === 'in_progress' ? 'bg-blue-50 border-blue-100' : 'bg-gray-50 border-gray-100'} flex justify-between items-start`}>
              <div>
                <p className="text-xs text-gray-500 font-bold mb-1 uppercase tracking-wider">
                  {assignment.location_name || 'Edificio Principal'}
                </p>
                <h3 className="font-bold text-lg text-gestiona-dark leading-tight">
                  {assignment.task_name || 'Rutina General'}
                </h3>
                {/* --- NUEVA LÍNEA: Mostramos la fecha convertida --- */}
                <p className="text-sm text-gestiona-green-dark font-medium mt-1 flex items-center gap-1">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                  {formatUTCTime(assignment.scheduled_date)}
                </p>
              </div>
              {getStatusBadge(assignment.status)}
            </div>

            <div className="p-5 flex-1 flex flex-col justify-between gap-4">
              <div>
                <p className="text-sm text-gray-600 mb-3 line-clamp-2">
                  {assignment.description || 'Limpieza programada para el sector indicado según la rutina establecida.'}
                </p>
                <div className="flex items-center gap-2 text-sm text-gray-500 font-medium">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                  Est: {assignment.estimated_time || '60'} min
                </div>
              </div>

              {/* Botón principal de la tarjeta */}
              <button 
                onClick={() => setSelectedAssignment(assignment)}
                className="w-full py-2.5 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-gestiona-neutral transition-colors shadow-sm"
              >
                Abrir Tarea
              </button>
            </div>
          </div>
        ))}

        {assignments.length === 0 && !error && (
          <div className="col-span-full py-16 text-center bg-white rounded-xl border border-dashed border-gray-300">
            <div className="w-16 h-16 bg-green-50 text-gestiona-green-dark rounded-full flex items-center justify-center mx-auto mb-4">
              <svg className="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
            </div>
            <h3 className="text-xl font-bold text-gestiona-dark mb-1">¡Todo limpio!</h3>
            <p className="text-gray-500">No tienes tareas pendientes por el momento.</p>
          </div>
        )}
      </div>

      {/* --- MODAL DE EJECUCIÓN DE TAREA --- */}
      {selectedAssignment && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/90 backdrop-blur-sm">
          <div className="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col animate-fade-in-up">
            
            <div className="p-6 border-b border-gray-100 flex justify-between items-start">
              <div>
                {getStatusBadge(selectedAssignment.status)}
                <h2 className="text-2xl font-bold text-gestiona-dark mt-3">{selectedAssignment.task_name || 'Rutina General'}</h2>
                <p className="text-sm text-gray-500 mt-1">{selectedAssignment.location_name || 'Edificio Principal'}</p>
              </div>
              <button onClick={() => setSelectedAssignment(null)} className="p-2 text-gray-400 hover:bg-gray-100 rounded-full transition-colors">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            <div className="p-6 bg-gray-50 flex-1">
              <h4 className="font-bold text-sm text-gray-500 uppercase tracking-wide mb-3">Instrucciones</h4>
              <p className="text-gray-700 bg-white p-4 rounded-lg border border-gray-200 mb-6">
                {selectedAssignment.description || 'Por favor, asegúrese de completar todos los pasos de la rutina en el área asignada. Utilice los insumos correspondientes.'}
              </p>

              {/* Controles de Acción (Start / Pause / Complete) */}
              <div className="flex flex-col gap-3">
                {(!selectedAssignment.status || selectedAssignment.status === 'pending') && (
                  <button 
                    onClick={() => handleAction('start', selectedAssignment.id)}
                    disabled={actionLoading}
                    className="w-full py-4 bg-gestiona-green text-gestiona-dark text-lg font-bold rounded-xl hover:bg-gestiona-green-dark transition-colors shadow-md flex justify-center items-center gap-2 disabled:opacity-50"
                  >
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    {actionLoading ? 'Iniciando...' : 'Iniciar Tarea'}
                  </button>
                )}

                {selectedAssignment.status === 'in_progress' && (
                  <>
                    <button 
                      onClick={() => handleAction('complete', selectedAssignment.id)}
                      disabled={actionLoading}
                      className="w-full py-4 bg-gestiona-dark text-white text-lg font-bold rounded-xl hover:bg-black transition-colors shadow-md flex justify-center items-center gap-2 disabled:opacity-50"
                    >
                      <svg className="w-6 h-6 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" /></svg>
                      {actionLoading ? 'Guardando...' : 'Marcar como Completada'}
                    </button>
                    
                    <button 
                      onClick={() => handleAction('pause', selectedAssignment.id)}
                      disabled={actionLoading}
                      className="w-full py-3 bg-white text-gray-700 font-bold rounded-xl border-2 border-gray-200 hover:bg-gray-50 transition-colors flex justify-center items-center gap-2 disabled:opacity-50"
                    >
                      Pausar Tarea
                    </button>
                  </>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
import { useEffect, useState } from 'react';

export const TaskList = () => {
  const [tasks, setTasks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  
  // --- NUEVOS ESTADOS PARA EL DETALLE INDIVIDUAL ---
  const [selectedTaskId, setSelectedTaskId] = useState(null); // Guardamos solo el ID al hacer clic
  const [taskDetail, setTaskDetail] = useState(null);         // Aquí guardaremos la data fresca del backend
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [detailError, setDetailError] = useState(null);

  const documentId = 'doc-12345'; // Fixture base

  // 1. Cargar la lista general de tareas al entrar a la pantalla
  useEffect(() => {
    const fetchTasks = async () => {
      try {
        setLoading(true);
        const response = await fetch(`${import.meta.env.VITE_API_URL}/api/planner/documents/${documentId}/tasks`);
        if (!response.ok) throw new Error('Error al conectar con la API');
        const json = await response.json();
        setTasks(json.data || json); 
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    };
    fetchTasks();
  }, []);

  // 2. NUEVO EFECTO: Buscar el detalle específico cuando se abre el modal
  useEffect(() => {
    if (!selectedTaskId) {
      setTaskDetail(null);
      return;
    }

    const fetchTaskDetail = async () => {
      try {
        setLoadingDetail(true);
        setDetailError(null);
        // Le pegamos al endpoint individual que dicta el manual
        const response = await fetch(`${import.meta.env.VITE_API_URL}/api/planner/documents/${documentId}/tasks/${selectedTaskId}`);
        
        if (!response.ok) throw new Error('Error al obtener los detalles de la tarea');
        
        const json = await response.json();
        setTaskDetail(json.data || json);
      } catch (err) {
        setDetailError(err.message);
      } finally {
        setLoadingDetail(false);
      }
    };

    fetchTaskDetail();
  }, [selectedTaskId]);

  if (loading) {
    return (
      <div className="flex justify-center items-center h-64 text-gestiona-dark font-bold animate-pulse text-xl">
        Cargando tareas de limpieza...
      </div>
    );
  }

  if (error) {
    return (
      <div className="p-6 bg-red-50 border-l-4 border-gestiona-red text-gestiona-red rounded-md shadow-sm">
        <strong className="block mb-1 text-lg">Error de conexión</strong>
        {error}
      </div>
    );
  }

  return (
    <>
      {/* --- TABLA PRINCIPAL --- */}
      <div className="ck-table-wrapper">
        <div className="ck-table-header">
          <h2 className="ck-table-title">Plan de Tareas</h2>
          <div className="flex items-center gap-3">
            <span className="px-4 py-1.5 bg-gestiona-green text-gestiona-dark text-sm font-bold rounded-full shadow-sm">
              Total Registros: {tasks.length}
            </span>
          </div>
        </div>

        <div className="ck-table-scroll">
          <table className="ck-table">
            <thead className="ck-thead">
              <tr>
                <th scope="col" className="ck-th">Tarea</th>
                <th scope="col" className="ck-th">Sector / Subsector</th>
                <th scope="col" className="ck-th">Superficie</th>
                <th scope="col" className="ck-th">Intensidad</th>
                <th scope="col" className="ck-th text-center">Acciones</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              {tasks.map((task) => (
                <tr key={task.planner_task_id || task.id} className="ck-tr">
                  <td className="ck-td-primary">{task.name}</td>
                  <td className="ck-td-secondary">{task.subsector_name || 'PB - Hall'}</td>
                  {/* Ajustamos a los nombres de campos de la API */}
                  <td className="ck-td-secondary">{task.surface_size || '0'} m²</td>
                  <td className="ck-td">
                    <span className="px-3 py-1 bg-gestiona-green/20 text-gestiona-dark rounded-md text-xs font-bold uppercase tracking-wide">
                      {task.intensity || 'MEDIA'}
                    </span>
                  </td>
                  <td className="ck-td-actions">
                    {/* Al hacer clic, solo guardamos el ID para disparar el useEffect */}
                    <button 
                      onClick={() => setSelectedTaskId(task.planner_task_id || task.id)}
                      className="px-3 py-1.5 bg-gestiona-dark text-white text-xs font-bold rounded hover:bg-gestiona-neutral transition-colors flex items-center justify-center gap-2 mx-auto"
                      title="Ver Detalle"
                    >
                      <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                      Ver
                    </button>
                  </td>
                </tr>
              ))}
              
              {tasks.length === 0 && (
                <tr>
                  <td colSpan="5" className="ck-td-empty">
                    No hay tareas programadas.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* --- MODAL DE DETALLE INDIVIDUAL --- */}
      {selectedTaskId && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm transition-opacity">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col max-h-[90vh]">
            
            {/* Cabecera del Modal */}
            <div className="flex justify-between items-center p-6 border-b border-gray-200 bg-white">
              <div>
                <h3 className="text-2xl font-bold text-gestiona-dark">Detalle de la Tarea</h3>
                <p className="text-sm text-gray-500 mt-1 font-medium">ID de Referencia: #{selectedTaskId}</p>
              </div>
              <button
                onClick={() => setSelectedTaskId(null)}
                className="text-gray-400 hover:text-gestiona-red transition-colors p-2 rounded-full hover:bg-red-50"
              >
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            {/* Contenido Dinámico del Modal */}
            <div className="p-6 overflow-y-auto bg-gray-50/30 flex-1">
              
              {loadingDetail ? (
                // Pantalla de Carga (Skeleton/Spinner) mientras viaja la petición
                <div className="py-20 flex flex-col items-center justify-center text-gray-400 animate-pulse">
                  <svg className="w-12 h-12 mb-4 animate-spin text-gestiona-green" fill="none" viewBox="0 0 24 24">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"></circle>
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <p className="font-bold text-lg">Descargando especificaciones...</p>
                </div>
              ) : detailError ? (
                // Error si falla la petición individual
                <div className="p-4 bg-red-50 text-gestiona-red rounded-lg border border-red-200 text-center py-10">
                  <p className="font-bold text-lg">No se pudo cargar el detalle</p>
                  <p className="text-sm mt-2">{detailError}</p>
                </div>
              ) : taskDetail ? (
                // Data renderizada usando los nombres exactos de la API
                <div className="animate-fade-in">
                  
                  {/* Bloque: Sector y Subsector */}
                  <div className="bg-white p-5 rounded-lg border border-gray-200 mb-6 shadow-sm">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                      <div>
                        <p className="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Sector</p>
                        <p className="font-bold text-gestiona-dark text-lg">{taskDetail.sector_name || 'Edificio Principal'}</p>
                      </div>
                      <div>
                        <p className="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">SubSector</p>
                        <p className="font-bold text-gestiona-dark text-lg">{taskDetail.subsector_name || 'Área General'}</p>
                      </div>
                    </div>
                  </div>

                  {/* Bloque: Especificaciones de Tarea */}
                  <div className="bg-white p-5 rounded-lg border border-gray-200 shadow-sm">
                    <h4 className="text-base font-bold text-gestiona-dark border-b border-gray-100 pb-3 mb-4 flex items-center gap-2">
                      <span className="w-2 h-2 rounded-full bg-gestiona-green"></span>
                      Especificaciones: <span className="text-gestiona-green-dark ml-1">{taskDetail.name}</span>
                    </h4>
                    
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-6">
                      <div className="col-span-2 md:col-span-1">
                        <p className="text-xs text-gray-500 mb-1 font-bold uppercase">Superficie a tratar</p>
                        <p className="font-medium text-sm text-gray-800">
                          {taskDetail.surface || 'Pisos generales'}
                        </p>
                      </div>
                      <div>
                        <p className="text-xs text-gray-500 mb-1 font-bold uppercase">Metros Cuadrados</p>
                        <p className="font-bold text-xl text-gestiona-dark">
                          {taskDetail.surface_size || '0'} <span className="text-sm font-normal text-gray-500">m²</span>
                        </p>
                      </div>
                      <div>
                        <p className="text-xs text-gray-500 mb-1 font-bold uppercase">Tpo. Estimado</p>
                        <p className="font-bold text-xl text-gestiona-dark">
                          {taskDetail.estimated_seconds ? Math.round(taskDetail.estimated_seconds / 60) : '0'} <span className="text-sm font-normal text-gray-500">min</span>
                        </p>
                      </div>
                      <div>
                        <p className="text-xs text-gray-500 mb-1 font-bold uppercase">Frecuencia (Ref)</p>
                        <span className="px-3 py-1.5 bg-gray-100 text-gestiona-dark rounded-md text-sm font-bold tracking-wide border border-gray-200 inline-block mt-1">
                          {taskDetail.frequency_code || 'N/A'}
                        </span>
                      </div>
                    </div>
                  </div>
                </div>
              ) : null}
            </div>

            {/* Footer del Modal */}
            <div className="p-5 border-t border-gray-200 bg-white flex justify-end gap-3">
              <button
                onClick={() => setSelectedTaskId(null)}
                className="px-6 py-2.5 bg-white text-gray-700 font-bold rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors"
              >
                Cerrar
              </button>
              <button className="px-6 py-2.5 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-gestiona-neutral transition-colors shadow-md flex items-center gap-2">
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                Editar Tarea
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
import { useEffect, useState } from 'react';

export const RoutineView = () => {
  const [summary, setSummary] = useState(null);
  const [tree, setTree] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  
  // Estado para controlar qué sectores/subsectores están expandidos
  const [expandedNodes, setExpandedNodes] = useState({});

  const documentId = 'doc-12345'; // Fixture base

  useEffect(() => {
    const fetchRoutineData = async () => {
      try {
        setLoading(true);
        
        // Hacemos ambas peticiones en paralelo para que cargue más rápido
        const [summaryRes, treeRes] = await Promise.all([
          fetch(`${import.meta.env.VITE_API_URL}/api/planner/documents/${documentId}/summary`),
          fetch(`${import.meta.env.VITE_API_URL}/api/planner/documents/${documentId}/tree`)
        ]);

        if (!summaryRes.ok || !treeRes.ok) throw new Error('Error al obtener la rutina del backend');
        
        const summaryJson = await summaryRes.json();
        const treeJson = await treeRes.json();

        setSummary(summaryJson.data || summaryJson);
        setTree(treeJson.data || treeJson);
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    };

    fetchRoutineData();
  }, []);

  // Función para abrir/cerrar ramas del árbol
  const toggleNode = (id) => {
    setExpandedNodes(prev => ({
      ...prev,
      [id]: !prev[id]
    }));
  };

  if (loading) return <div className="py-20 text-center font-bold text-gestiona-dark animate-pulse">Cargando estructura del plan...</div>;
  
  if (error) return <div className="p-4 bg-red-50 text-gestiona-red rounded-md">Error: {error}</div>;

  return (
    <div className="space-y-6">
      <div className="flex justify-between items-end">
        <div>
          <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Detalle de Rutina</h2>
          <p className="text-gray-500">Documento base para la generación de asignaciones.</p>
        </div>
        <button className="px-4 py-2 bg-gestiona-dark text-white font-bold rounded hover:bg-black transition-colors">
          Editar Plan
        </button>
      </div>

      {/* --- TARJETAS DE RESUMEN (Endpoint /summary) --- */}
      {summary && (
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
          <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-blue-500">
            <p className="text-xs text-gray-500 font-bold uppercase tracking-wide">Empresa</p>
            <p className="text-lg font-bold text-gestiona-dark mt-1 truncate" title={summary.company_name}>{summary.company_name}</p>
            <p className="text-xs text-gray-400 mt-1">Contacto: {summary.contact_name}</p>
          </div>
          <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-purple-500">
            <p className="text-xs text-gray-500 font-bold uppercase tracking-wide">Estructura</p>
            <p className="text-lg font-bold text-gestiona-dark mt-1">{summary.sector_count} Sectores</p>
            <p className="text-xs text-gray-400 mt-1">{summary.subsector_count} Subsectores</p>
          </div>
          <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-gestiona-green-dark">
            <p className="text-xs text-gray-500 font-bold uppercase tracking-wide">Volumen de Tareas</p>
            <p className="text-2xl font-black text-gestiona-dark mt-1">{summary.task_count}</p>
          </div>
          <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 border-l-4 border-l-orange-500">
            <p className="text-xs text-gray-500 font-bold uppercase tracking-wide">Tiempo Estimado</p>
            <p className="text-2xl font-black text-gestiona-dark mt-1">
              {Math.round(summary.total_estimated_seconds / 60)} <span className="text-sm font-normal">min</span>
            </p>
          </div>
        </div>
      )}

      {/* --- ÁRBOL JERÁRQUICO (Endpoint /tree) --- */}
      <div className="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
        <div className="bg-gray-50 p-4 border-b border-gray-200">
          <h3 className="font-bold text-gestiona-dark">Estructura de Limpieza</h3>
        </div>
        
        <div className="p-2">
          {tree.map(sector => (
            <div key={sector.id} className="mb-2">
              {/* Nivel 1: Sector */}
              <button 
                onClick={() => toggleNode(sector.id)}
                className="w-full flex items-center justify-between p-3 bg-gray-100 hover:bg-gray-200 rounded text-left transition-colors"
              >
                <div className="flex items-center gap-2">
                  <span className="text-gray-500">{expandedNodes[sector.id] ? '▼' : '▶'}</span>
                  <span className="font-bold text-gestiona-dark">{sector.name}</span>
                </div>
                <span className="text-xs font-bold px-2 py-1 bg-white rounded-full text-gray-600">Sector</span>
              </button>

              {/* Nivel 2: Subsector (Solo si el sector está expandido) */}
              {expandedNodes[sector.id] && sector.children?.map(subsector => (
                <div key={subsector.id} className="ml-6 mt-2 border-l-2 border-gray-200 pl-4">
                  <button 
                    onClick={() => toggleNode(subsector.id)}
                    className="w-full flex items-center justify-between p-2 bg-white hover:bg-gray-50 border border-gray-100 rounded text-left transition-colors"
                  >
                    <div className="flex items-center gap-2">
                      <span className="text-gray-400 text-sm">{expandedNodes[subsector.id] ? '▼' : '▶'}</span>
                      <span className="font-bold text-gray-700">{subsector.name}</span>
                    </div>
                    <span className="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded">{subsector.task_count} tareas</span>
                  </button>

                  {/* Nivel 3: Tareas (Solo si el subsector está expandido) */}
                  {expandedNodes[subsector.id] && (
                    <div className="ml-6 mt-2 grid grid-cols-1 gap-2">
                      {subsector.children?.map(task => (
                        <div key={task.id} className="p-3 bg-white border border-gray-200 rounded flex justify-between items-center hover:border-gestiona-green transition-colors">
                          <div>
                            <p className="font-bold text-gestiona-dark text-sm">{task.name}</p>
                            <p className="text-xs text-gray-500 mt-1 truncate max-w-md">{task.surface}</p>
                          </div>
                          <div className="flex items-center gap-3 text-xs">
                            <span className="px-2 py-1 bg-gestiona-green/20 text-gestiona-dark font-bold uppercase rounded">
                              {task.intensity}
                            </span>
                            <span className="text-gray-500 font-medium">
                              {task.estimated_seconds / 60} min
                            </span>
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              ))}
            </div>
          ))}
          {tree.length === 0 && <p className="p-4 text-center text-gray-500">No hay datos en el árbol.</p>}
        </div>
      </div>
    </div>
  );
};
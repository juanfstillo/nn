import { useState, useMemo } from 'react';

// Datos estáticos extraídos de la captura
const ROLES_DATA = [
  { id: 1, name: 'Encargado De Servicio (EL)', description: 'Gestiona las tareas diarias en el predio, carga sectores, subsectores y planifica actividades. Supervisa la ejecución operativa directa.' },
  { id: 2, name: 'Gerente De Compras', description: 'Responsable de autorizar pagos, recibir facturas y gestionar la contratación de servicios de limpieza. Administra el acceso al Planner y Check.' },
  { id: 3, name: 'Gerente De Servicio (EL)', description: 'Gerencia el servicio de limpieza de la empresa contratada. Planifica, asigna y supervisa tareas preventivas y correctivas.' },
  { id: 4, name: 'Operario (EL)', description: 'Ejecuta las tareas de limpieza asignadas, registra actividades y reporta correctivos en la aplicación.' },
  { id: 5, name: 'Responsable De Control', description: 'Supervisa y controla la ejecución del servicio, carga correctivos y visualiza reportes de gestión diaria, semanal y mensual.' },
  { id: 6, name: 'Responsable De RRHH (EL)', description: 'Encargado de cargar la nómina de operarios de limpieza y gestionar hasta 2 usuarios de recursos humanos en la plataforma.' },
  { id: 7, name: 'Superadmin', description: 'Acceso total al sistema. Puede administrar usuarios, roles, configuraciones y supervisar todas las operaciones.' },
  { id: 8, name: 'Supervisor De Servicio (EL)', description: 'Apoya al gerente de servicio en la planificación, asignación de tareas y supervisión de operarios. Puede reprogramar y reasignar actividades.' }
];

export const Roles = () => {
  const [searchTerm, setSearchTerm] = useState('');
  const [entriesPerPage, setEntriesPerPage] = useState(25);
  const [currentPage, setCurrentPage] = useState(1);

  // Filtrar datos según la búsqueda
  const filteredData = useMemo(() => {
    return ROLES_DATA.filter(role => 
      role.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
      role.description.toLowerCase().includes(searchTerm.toLowerCase())
    );
  }, [searchTerm]);

  // Lógica de Paginación
  const totalPages = Math.ceil(filteredData.length / entriesPerPage);
  const indexOfLastEntry = currentPage * entriesPerPage;
  const indexOfFirstEntry = indexOfLastEntry - entriesPerPage;
  const currentEntries = filteredData.slice(indexOfFirstEntry, indexOfLastEntry);

  return (
    <div className="max-w-7xl mx-auto p-4 md:p-6 space-y-6">
      
      {/* Título de la sección (Opcional, pero recomendado para contexto) */}
      <div>
        <h2 className="text-3xl font-bold text-gray-800 mb-1">Gestión de Roles</h2>
        <p className="text-gray-500 text-sm">Administra los roles y permisos del sistema.</p>
      </div>

      <div className="bg-white rounded border border-gray-200 shadow-sm p-4">
        
        {/* Controles Superiores: Mostrar registros y Buscar */}
        <div className="flex flex-col md:flex-row justify-between items-center mb-4 gap-4 text-sm text-gray-700">
          <div className="flex items-center gap-2">
            <span>Mostrar</span>
            <select 
              value={entriesPerPage} 
              onChange={(e) => { setEntriesPerPage(Number(e.target.value)); setCurrentPage(1); }}
              className="border border-gray-300 rounded px-2 py-1 outline-none focus:border-blue-500"
            >
              <option value={10}>10</option>
              <option value={25}>25</option>
              <option value={50}>50</option>
              <option value={100}>100</option>
            </select>
            <span>registros</span>
          </div>

          <div className="flex items-center gap-2">
            <span>Buscar:</span>
            <input 
              type="text" 
              value={searchTerm}
              onChange={(e) => { setSearchTerm(e.target.value); setCurrentPage(1); }}
              className="border border-gray-300 rounded px-2 py-1 outline-none focus:border-blue-500 w-48"
            />
          </div>
        </div>

        {/* Tabla */}
        <div className="overflow-x-auto border border-gray-200 rounded">
          <table className="w-full text-sm text-left">
            <thead className="bg-[#4a4a4a] text-[#7eb338]">
              <tr>
                <th className="px-4 py-3 font-bold border-r border-gray-600/30 cursor-pointer hover:bg-gray-700 transition-colors w-1/3">
                  <div className="flex justify-between items-center">
                    Nombre
                    <span className="opacity-50 text-xs">↑↓</span>
                  </div>
                </th>
                <th className="px-4 py-3 font-bold cursor-pointer hover:bg-gray-700 transition-colors w-2/3">
                  <div className="flex justify-between items-center">
                    Descripción
                    <span className="opacity-50 text-xs">↑↓</span>
                  </div>
                </th>
              </tr>
            </thead>
            <tbody>
              {currentEntries.length > 0 ? (
                currentEntries.map((role, index) => (
                  <tr 
                    key={role.id} 
                    className={`border-b border-gray-100 last:border-0 ${index % 2 === 0 ? 'bg-gray-50' : 'bg-white'} hover:bg-blue-50/50 transition-colors`}
                  >
                    <td className="px-4 py-3 text-gray-800 font-medium">{role.name}</td>
                    <td className="px-4 py-3 text-gray-600">{role.description}</td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan="2" className="px-4 py-8 text-center text-gray-500">
                    No se encontraron registros coincidentes
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>

        {/* Controles Inferiores: Paginación e Información */}
        <div className="flex flex-col md:flex-row justify-between items-center mt-4 text-sm text-gray-700 gap-4">
          <div>
            Mostrando {filteredData.length > 0 ? indexOfFirstEntry + 1 : 0} a {Math.min(indexOfLastEntry, filteredData.length)} de {filteredData.length} registros
          </div>
          
          <div className="flex border border-gray-300 rounded overflow-hidden">
            <button 
              onClick={() => setCurrentPage(p => Math.max(1, p - 1))}
              disabled={currentPage === 1}
              className="px-3 py-1.5 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:hover:bg-white border-r border-gray-300 transition-colors"
            >
              Anterior
            </button>
            
            {/* Páginas (Simplificado para la demo) */}
            <button className="px-3 py-1.5 bg-[#5cb85c] text-white font-medium">
              {currentPage}
            </button>

            <button 
              onClick={() => setCurrentPage(p => Math.min(totalPages, p + 1))}
              disabled={currentPage === totalPages || totalPages === 0}
              className="px-3 py-1.5 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:hover:bg-white border-l border-gray-300 transition-colors"
            >
              Siguiente
            </button>
          </div>
        </div>

      </div>
    </div>
  );
};
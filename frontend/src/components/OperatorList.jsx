import { useEffect, useState, useRef } from 'react';

export const OperatorList = () => {
  const [operators, setOperators] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Estados para el Modal de Alta
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [formData, setFormData] = useState({
    nombre: '',
    apellido: '',
    email: '',
    dni: '',
    observaciones: ''
  });

  // Referencia para el input oculto de Excel
  const fileInputRef = useRef(null);

  const fetchOperators = async () => {
    try {
      setLoading(true);
      // Suponiendo que este será tu endpoint. El backend filtrará según el rol.
      const response = await fetch(`${import.meta.env.VITE_API_URL}/api/operators`);
      
      if (!response.ok) {
        // Si el endpoint no existe aún, simulamos datos vacíos para no romper la UI
        if (response.status === 404) {
          setOperators([]);
          return;
        }
        throw new Error('Error al obtener el listado de operarios');
      }
      
      const json = await response.json();
      setOperators(json.data || json); 
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchOperators();
  }, []);

  // Manejo del formulario de Alta
  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setIsSubmitting(true);
      // Aquí iría el POST a tu API:
      /*
      const response = await fetch(`${import.meta.env.VITE_API_URL}/api/operators`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(formData)
      });
      if (!response.ok) throw new Error('Error al crear operario');
      */
      
      // Simulamos éxito por ahora
      setTimeout(() => {
        setIsModalOpen(false);
        setFormData({ nombre: '', apellido: '', email: '', dni: '', observaciones: '' });
        // En la vida real, aquí haríamos un fetchOperators() para recargar la tabla
        alert("Operario creado con éxito (Simulado)");
      }, 1000);

    } catch (err) {
      alert(err.message);
    } finally {
      setIsSubmitting(false);
    }
  };

  // Manejo de la subida de Excel
  const handleExcelUpload = (e) => {
    const file = e.target.files[0];
    if (file) {
      alert(`Archivo "${file.name}" seleccionado. Aquí se enviaría al backend para procesar.`);
      // Limpiamos el input por si quiere volver a subir el mismo
      e.target.value = null; 
    }
  };

  return (
    <>
      <div className="ck-table-wrapper">
        
        {/* Cabecera idéntica a tu V1 */}
        <div className="ck-table-header">
          <h2 className="ck-table-title">Operarios</h2>
          
          <div className="flex gap-3">
            {/* Botón Alta */}
            <button 
              onClick={() => setIsModalOpen(true)}
              className="px-4 py-2 bg-gestiona-green text-gestiona-dark font-bold rounded-md hover:bg-gestiona-green-dark transition-colors flex items-center gap-2 shadow-sm"
            >
              <span>+</span> Agregar operario
            </button>

            {/* Botón Importar Excel */}
            <input 
              type="file" 
              accept=".xlsx, .xls, .csv" 
              className="hidden" 
              ref={fileInputRef}
              onChange={handleExcelUpload}
            />
            <button 
              onClick={() => fileInputRef.current.click()}
              className="px-4 py-2 bg-white border border-green-500 text-green-700 font-bold rounded-md hover:bg-green-50 transition-colors flex items-center gap-2 shadow-sm"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
              Importar Excel
            </button>
          </div>
        </div>

        {/* Barra de Controles (Mostrar X registros y Buscar) */}
        <div className="p-4 border-b border-gray-100 flex justify-between items-center bg-white text-sm">
          <div className="flex items-center gap-2 text-gray-600">
            <span>Mostrar</span>
            <select className="border border-gray-300 rounded px-2 py-1 focus:outline-none focus:border-gestiona-green">
              <option>25</option>
              <option>50</option>
              <option>100</option>
            </select>
            <span>registros</span>
          </div>
          <div className="flex items-center gap-2">
            <span className="text-gray-600">Buscar:</span>
            <input 
              type="text" 
              className="border border-gray-300 rounded px-3 py-1.5 focus:outline-none focus:border-gestiona-green focus:ring-1 focus:ring-gestiona-green"
            />
          </div>
        </div>

        {/* Tabla Operarios */}
        <div className="overflow-x-auto">
          <table className="ck-table">
            <thead className="ck-thead">
              <tr>
                <th scope="col" className="ck-th">Nombre</th>
                <th scope="col" className="ck-th">Apellido</th>
                <th scope="col" className="ck-th">Email</th>
                <th scope="col" className="ck-th">DNI</th>
                <th scope="col" className="ck-th">Observaciones</th>
                <th scope="col" className="ck-th text-center">Acciones</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              
              {/* Simulamos las filas de tu V1 si la API no devuelve nada aún */}
              {(operators.length > 0 ? operators : [
                { id: 1, nombre: 'Carlos', apellido: 'rodriguez', email: 'operario2@empresa.com', dni: 'No ingresado', obs: 'Sin Observaciones' },
                { id: 2, nombre: 'JUAN', apellido: 'perez', email: 'operario-planner@empresa.com', dni: '1143234341212', obs: 'Sin Observaciones' },
                { id: 3, nombre: 'Juan', apellido: 'garcia', email: 'operario@empresa.com', dni: 'No ingresado', obs: 'Sin Observaciones' },
              ]).map((op) => (
                <tr key={op.id} className="ck-tr">
                  <td className="ck-td-primary">{op.nombre}</td>
                  <td className="ck-td-secondary">{op.apellido}</td>
                  <td className="ck-td-secondary">{op.email}</td>
                  <td className="ck-td-secondary">{op.dni}</td>
                  <td className="ck-td-secondary">{op.obs || op.observaciones}</td>
                  <td className="ck-td-actions">
                    <div className="flex items-center justify-center gap-1.5">
                      <button className="ck-btn-view" title="Ver">
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                      </button>
                      <button className="ck-btn-edit" title="Editar">
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                      </button>
                      <button className="ck-btn-delete" title="Eliminar">
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {/* Footer (Paginación) */}
        <div className="ck-table-footer">
          <span>Mostrando 1 a 3 de 3 registros</span>
          <div className="flex shadow-sm">
            <button className="px-3 py-1.5 border border-gray-300 rounded-l hover:bg-gray-50">Anterior</button>
            <button className="px-3 py-1.5 bg-gestiona-green text-gestiona-dark font-bold border-y border-gestiona-green-dark">1</button>
            <button className="px-3 py-1.5 border border-gray-300 rounded-r hover:bg-gray-50">Siguiente</button>
          </div>
        </div>
      </div>

      {/* --- MODAL DE ALTA DE OPERARIO --- */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col animate-fade-in-up">
            
            <div className="flex justify-between items-center p-5 border-b border-gray-200 bg-gray-50">
              <h3 className="text-xl font-bold text-gestiona-dark">Alta de Operario</h3>
              <button onClick={() => setIsModalOpen(false)} className="text-gray-400 hover:text-gestiona-red">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-6 overflow-y-auto">
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                    <input required type="text" name="nombre" value={formData.nombre} onChange={handleChange} className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green" />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Apellido *</label>
                    <input required type="text" name="apellido" value={formData.apellido} onChange={handleChange} className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green" />
                  </div>
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                  <input required type="email" name="email" value={formData.email} onChange={handleChange} className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green" />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">DNI</label>
                  <input type="text" name="dni" value={formData.dni} onChange={handleChange} className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green" />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Observaciones</label>
                  <textarea name="observaciones" value={formData.observaciones} onChange={handleChange} rows="3" className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-1 focus:ring-gestiona-green focus:border-gestiona-green"></textarea>
                </div>
              </div>

              <div className="mt-8 flex justify-end gap-3">
                <button type="button" onClick={() => setIsModalOpen(false)} className="px-4 py-2 text-gray-700 border border-gray-300 rounded-md hover:bg-gray-50 font-medium">
                  Cancelar
                </button>
                <button type="submit" disabled={isSubmitting} className="px-6 py-2 bg-gestiona-dark text-white rounded-md hover:bg-black font-bold disabled:opacity-50">
                  {isSubmitting ? 'Guardando...' : 'Guardar Operario'}
                </button>
              </div>
            </form>

          </div>
        </div>
      )}
    </>
  );
};
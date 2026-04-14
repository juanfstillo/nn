import { useEffect, useState, useRef } from 'react';
import apiClient from '../services/apiClient';

export const OperatorList = () => {
  const [operators, setOperators] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Estados para el Modal
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  
  // NUEVO: Estado para saber si estamos editando (guarda el ID) o creando (null)
  const [editingId, setEditingId] = useState(null); 

  const [formData, setFormData] = useState({
    nombre: '',
    apellido: '',
    email: '',
    dni: '',
    observaciones: ''
  });

  const fileInputRef = useRef(null);

  // 1. OBTENER OPERARIOS (GET)
  const fetchOperators = async () => {
    try {
      setLoading(true);
      setError(null);
      const response = await apiClient.get('/operators');
      setOperators(response.data || response || []); 
    } catch (err) {
      if (err.status === 404) {
        setOperators([]);
      } else {
        setError(err.message || 'Error al obtener el listado de operarios');
      }
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchOperators();
  }, []);

  // Manejo de inputs
  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  // 2. CREAR O ACTUALIZAR OPERARIO (POST / PUT)
  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setIsSubmitting(true);
      
      // Empaquetamos para Laravel
      const payloadAlBackend = {
        name: `${formData.nombre} ${formData.apellido}`.trim(),
        email: formData.email,
        dni: formData.dni,
        role: 'operario',      
        observations: formData.observaciones
      };
      
      if (editingId) {
        // Si hay un ID en el estado, estamos EDITANDO
        await apiClient.put(`/operators/${editingId}`, payloadAlBackend);
      } else {
        // Si no hay ID, estamos CREANDO
        await apiClient.post('/operators', payloadAlBackend);
      }
      
      closeModal();
      fetchOperators();
      
    } catch (err) {
      if (err.status === 422) {
        alert("Revisa los datos. El email ya existe o falta algún campo.");
      } else {
        alert(err.message || "Ocurrió un error al guardar el operario");
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  // 3. ELIMINAR OPERARIO (DELETE)
  const handleDelete = async (id) => {
    const isConfirmed = window.confirm("¿Estás seguro de que querés eliminar este operario? Esta acción no se puede deshacer.");
    if (!isConfirmed) return;

    try {
      await apiClient.delete(`/operators/${id}`);
      fetchOperators(); // Recargamos para que desaparezca la fila
    } catch (err) {
      alert("Error al eliminar el operario. Puede que tenga tareas asignadas.");
    }
  };

  // 4. PREPARAR MODAL PARA EDITAR
  const handleEdit = (op) => {
    // Laravel nos devuelve "name" todo junto, lo separamos rústicamente para tu formulario
    const fullName = op.name || op.nombre || '';
    const nameParts = fullName.split(' ');
    const nombre = nameParts[0] || '';
    const apellido = nameParts.slice(1).join(' ') || op.apellido || '';

    setFormData({
      nombre: nombre,
      apellido: apellido,
      email: op.email || '',
      dni: op.dni || op.contact || '',
      observaciones: op.observaciones || op.obs || ''
    });
    
    setEditingId(op.id);
    setIsModalOpen(true);
  };

  // Cerrar y limpiar modal
  const closeModal = () => {
    setIsModalOpen(false);
    setEditingId(null);
    setFormData({ nombre: '', apellido: '', email: '', dni: '', observaciones: '' });
  };

  // Importar Excel (Igual que antes)
  const handleExcelUpload = async (e) => { /* ... (queda igual) ... */ };

  return (
    <>
      <div className="ck-table-wrapper">
        <div className="ck-table-header">
          <h2 className="ck-table-title">Operarios</h2>
          <div className="flex gap-3">
            <button 
              onClick={() => { setEditingId(null); setIsModalOpen(true); }} // Limpiamos ID por las dudas
              className="px-4 py-2 bg-gestiona-green text-gestiona-dark font-bold rounded-md hover:bg-gestiona-green-dark transition-colors flex items-center gap-2 shadow-sm"
            >
              <span>+</span> Agregar operario
            </button>
            {/* ... input oculto y botón excel igual que antes ... */}
          </div>
        </div>

        {/* ... (Barra de búsqueda igual que antes) ... */}

        <div className="overflow-x-auto">
          {loading ? (
             <div className="p-8 text-center text-gray-500">Cargando operarios...</div>
          ) : error ? (
             <div className="p-8 text-center text-red-500">{error}</div>
          ) : (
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
                {operators.length > 0 ? (
                  operators.map((op) => (
                    <tr key={op.id} className="ck-tr">
                      <td className="ck-td-primary">{op.nombre || op.name}</td>
                      <td className="ck-td-secondary">{op.apellido || '-'}</td>
                      <td className="ck-td-secondary">{op.email}</td>
                      <td className="ck-td-secondary">{op.dni || op.contact || '-'}</td>
                      <td className="ck-td-secondary">{op.obs || op.observaciones || '-'}</td>
                      <td className="ck-td-actions">
                        <div className="flex items-center justify-center gap-1.5">
                          {/* Botón Ver (Lo dejamos estético por ahora) */}
                          <button className="ck-btn-view" title="Ver">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                          </button>
                          
                          {/* Botón EDITAR */}
                          <button onClick={() => handleEdit(op)} className="ck-btn-edit" title="Editar">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                          </button>
                          
                          {/* Botón ELIMINAR */}
                          <button onClick={() => handleDelete(op.id)} className="ck-btn-delete" title="Eliminar">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))
                ) : (
                  <tr>
                    <td colSpan="6" className="p-4 text-center text-gray-500">
                      No hay operarios registrados.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          )}
        </div>
      </div>

      {/* --- MODAL --- */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col animate-fade-in-up">
            
            <div className="flex justify-between items-center p-5 border-b border-gray-200 bg-gray-50">
              {/* Cambiamos el título dependiendo de si editamos o creamos */}
              <h3 className="text-xl font-bold text-gestiona-dark">
                {editingId ? 'Editar Operario' : 'Alta de Operario'}
              </h3>
              <button onClick={closeModal} className="text-gray-400 hover:text-gestiona-red">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            <form onSubmit={handleSubmit} className="p-6 overflow-y-auto">
              {/* ... (Todo el interior de tu form queda EXACTAMENTE IGUAL) ... */}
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
                <button type="button" onClick={closeModal} className="px-4 py-2 text-gray-700 border border-gray-300 rounded-md hover:bg-gray-50 font-medium">
                  Cancelar
                </button>
                <button type="submit" disabled={isSubmitting} className="px-6 py-2 bg-gestiona-dark text-white rounded-md hover:bg-black font-bold disabled:opacity-50">
                  {isSubmitting ? 'Guardando...' : (editingId ? 'Guardar Cambios' : 'Guardar Operario')}
                </button>
              </div>
            </form>

          </div>
        </div>
      )}
    </>
  );
};
import { useEffect, useState, useRef } from 'react';
import apiClient from '../services/apiClient';

export const OperatorList = () => {
  const [operators, setOperators] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Estados para los Modales
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [editingId, setEditingId] = useState(null); 
  const [viewingOperator, setViewingOperator] = useState(null);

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
      // Ajuste para manejar diferentes formatos de respuesta del backend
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

  // Manejo de inputs del formulario
  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  // 2. GUARDAR: CREAR O ACTUALIZAR (POST / PUT)
  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setIsSubmitting(true);
      
      // Traductor para el Backend (Mapeo de campos)
      const payloadAlBackend = {
        name: `${formData.nombre} ${formData.apellido}`.trim(),
        email: formData.email,
        dni: formData.dni,
        role: 'operario',      
        observations: formData.observaciones
      };
      
      if (editingId) {
        await apiClient.put(`/operators/${editingId}`, payloadAlBackend);
      } else {
        await apiClient.post('/operators', payloadAlBackend);
      }
      
      closeModal();
      fetchOperators();
      
    } catch (err) {
      if (err.status === 422) {
        alert("Error de validación: Revisa si el email ya existe o faltan campos obligatorios.");
      } else {
        alert(err.message || "Ocurrió un error al guardar.");
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  // 3. ELIMINAR (DELETE)
  const handleDelete = async (id) => {
    const isConfirmed = window.confirm("¿Estás seguro de eliminar este operario?");
    if (!isConfirmed) return;

    try {
      await apiClient.delete(`/operators/${id}`);
      fetchOperators();
    } catch (err) {
      alert("Error al eliminar. Es posible que el operario tenga registros vinculados.");
    }
  };

  // 4. PREPARAR EDICIÓN
  const handleEdit = (op) => {
    const fullName = op.name || op.nombre || '';
    const nameParts = fullName.split(' ');
    
    setFormData({
      nombre: nameParts[0] || '',
      apellido: nameParts.slice(1).join(' ') || op.apellido || '',
      email: op.email || '',
      dni: op.dni || op.contact || '',
      observaciones: op.observaciones || op.obs || ''
    });
    
    setEditingId(op.id);
    setIsModalOpen(true);
  };

  const closeModal = () => {
    setIsModalOpen(false);
    setEditingId(null);
    setFormData({ nombre: '', apellido: '', email: '', dni: '', observaciones: '' });
  };

  // 5. IMPORTACIÓN EXCEL
  const handleExcelUpload = async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    try {
      const uploadData = new FormData();
      uploadData.append('file', file);
      await apiClient.post('/operators/import', uploadData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      alert("Importación exitosa.");
      fetchOperators();
    } catch (err) {
      alert("Error al importar el archivo.");
    } finally {
      e.target.value = null; 
    }
  };

  return (
    <>
      <div className="ck-table-wrapper">
        <div className="ck-table-header">
          <h2 className="ck-table-title">Operarios</h2>
          <div className="flex gap-3">
            <button 
              onClick={() => { setEditingId(null); setIsModalOpen(true); }}
              className="px-4 py-2 bg-gestiona-green text-gestiona-dark font-bold rounded-md hover:bg-gestiona-green-dark transition-colors flex items-center gap-2 shadow-sm"
            >
              <span>+</span> Agregar operario
            </button>
            <input type="file" className="hidden" ref={fileInputRef} onChange={handleExcelUpload} />
            <button 
              onClick={() => fileInputRef.current.click()}
              className="px-4 py-2 bg-white border border-green-500 text-green-700 font-bold rounded-md hover:bg-green-50 transition-colors flex items-center gap-2 shadow-sm"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
              Importar Excel
            </button>
          </div>
        </div>

        <div className="overflow-x-auto">
          {loading ? (
             <div className="p-8 text-center text-gray-500 font-medium">Cargando operarios...</div>
          ) : error ? (
             <div className="p-8 text-center text-red-500 font-bold">{error}</div>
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
                      <td className="ck-td-primary font-bold">{op.nombre || op.name}</td>
                      <td className="ck-td-secondary">{op.apellido || '-'}</td>
                      <td className="ck-td-secondary">{op.email}</td>
                      <td className="ck-td-secondary">{op.dni || op.contact || '-'}</td>
                      <td className="ck-td-secondary truncate max-w-[200px]">{op.obs || op.observaciones || '-'}</td>
                      <td className="ck-td-actions">
                        <div className="flex items-center justify-center gap-1.5">
                          <button onClick={() => setViewingOperator(op)} className="ck-btn-view" title="Ver detalle">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                          </button>
                          <button onClick={() => handleEdit(op)} className="ck-btn-edit" title="Editar">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                          </button>
                          <button onClick={() => handleDelete(op.id)} className="ck-btn-delete" title="Eliminar">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))
                ) : (
                  <tr><td colSpan="6" className="p-4 text-center text-gray-500">No hay registros.</td></tr>
                )}
              </tbody>
            </table>
          )}
        </div>
      </div>

      {/* --- MODAL ALTA / EDICIÓN --- */}
      {isModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col">
            <div className="flex justify-between items-center p-5 border-b border-gray-200 bg-gray-50">
              <h3 className="text-xl font-bold text-gestiona-dark">
                {editingId ? 'Editar Operario' : 'Nuevo Operario'}
              </h3>
              <button onClick={closeModal} className="text-gray-400 hover:text-gestiona-red">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>
            <form onSubmit={handleSubmit} className="p-6">
              <div className="space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <input required placeholder="Nombre" name="nombre" value={formData.nombre} onChange={handleChange} className="border p-2 rounded w-full" />
                  <input required placeholder="Apellido" name="apellido" value={formData.apellido} onChange={handleChange} className="border p-2 rounded w-full" />
                </div>
                <input required placeholder="Email" type="email" name="email" value={formData.email} onChange={handleChange} className="border p-2 rounded w-full" />
                <input placeholder="DNI" name="dni" value={formData.dni} onChange={handleChange} className="border p-2 rounded w-full" />
                <textarea placeholder="Observaciones" name="observaciones" value={formData.observaciones} onChange={handleChange} className="border p-2 rounded w-full" rows="3" />
              </div>
              <div className="mt-6 flex justify-end gap-3">
                <button type="button" onClick={closeModal} className="px-4 py-2 border rounded">Cancelar</button>
                <button type="submit" disabled={isSubmitting} className="px-6 py-2 bg-gestiona-dark text-white rounded font-bold">
                  {isSubmitting ? 'Guardando...' : 'Guardar'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* --- MODAL VISTA (SOLO LECTURA) --- */}
      {viewingOperator && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
            <div className="p-5 border-b bg-gray-50 flex justify-between items-center">
              <h3 className="text-xl font-bold">Detalle del Operario</h3>
              <button onClick={() => setViewingOperator(null)} className="text-gray-400">×</button>
            </div>
            <div className="p-6 space-y-4">
              <div className="flex items-center gap-3">
                <div className="w-12 h-12 rounded-full bg-gestiona-green/20 flex items-center justify-center text-gestiona-green font-bold text-xl uppercase">
                  {(viewingOperator.nombre || viewingOperator.name || 'O').charAt(0)}
                </div>
                <div>
                  <p className="font-bold text-lg">{viewingOperator.nombre || viewingOperator.name} {viewingOperator.apellido || ''}</p>
                  <p className="text-sm text-gray-500">ID: {viewingOperator.id}</p>
                </div>
              </div>
              <div className="grid grid-cols-2 gap-y-4 text-sm">
                <div><p className="font-bold text-gray-400 uppercase text-xs">Email</p><p>{viewingOperator.email}</p></div>
                <div><p className="font-bold text-gray-400 uppercase text-xs">DNI</p><p>{viewingOperator.dni || viewingOperator.contact || '-'}</p></div>
                <div className="col-span-2"><p className="font-bold text-gray-400 uppercase text-xs">Observaciones</p>
                  <p className="bg-gray-50 p-2 rounded mt-1">{viewingOperator.observaciones || viewingOperator.obs || 'Sin observaciones.'}</p>
                </div>
              </div>
            </div>
            <div className="p-4 bg-gray-50 text-right"><button onClick={() => setViewingOperator(null)} className="px-6 py-2 border rounded font-bold">Cerrar</button></div>
          </div>
        </div>
      )}
    </>
  );
};
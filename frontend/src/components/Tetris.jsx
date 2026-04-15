import { useState, useEffect } from 'react';
import apiClient from '../services/apiClient';

export const Tetris = () => {
  // --- ESTADOS DE DATOS REALES ---
  const [modules, setModules] = useState([]);
  const [operators, setOperators] = useState([]);
  const [loading, setLoading] = useState(true);

  // --- ESTADOS SIMULADOS (Para el Banco de Tareas de la izquierda) ---
  const [selectedTask, setSelectedTask] = useState('1');
  const [unassignedTasks] = useState([
    { id: 1, rep: 'R-1', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
    { id: 2, rep: 'R-2', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
    { id: 3, rep: 'R-3', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
  ]);

  const dias = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];

  // 1. CARGA INICIAL DE DATOS
  const fetchData = async () => {
    try {
      setLoading(true);
      // Lanzamos ambas peticiones en paralelo
      const [modulesRes, operatorsRes] = await Promise.all([
        apiClient.get('/work-modules'),
        apiClient.get('/operators')
      ]);

      // Mapeamos los módulos del servidor a nuestra estructura visual
      const serverModules = (modulesRes.data || modulesRes || []).map(mod => ({
        id: mod.id,
        type: mod.duration_hours || 8, // Usamos el nombre de campo del PDF
        name: `Módulo de ${mod.duration_hours || 8}h`,
        operator_id: mod.operator_id,
        assignedOperator: mod.operator ? mod.operator.name : 'Sin Asignar',
        stats: { used: 0, total: (mod.duration_hours || 8) * 6, percentage: 0 },
        schedule: { 'Lu': [], 'Ma': [], 'Mi': [], 'Ju': [], 'Vi': [], 'Sa': [], 'Do': [] }
      }));

      setModules(serverModules);
      setOperators(operatorsRes.data?.data || operatorsRes.data || operatorsRes || []);
    } catch (err) {
      console.error("Error al sincronizar el Tetris:", err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  // 2. CREAR MÓDULO (POST)
  const createModule = async (hours) => {
    try {
      const today = new Date().toISOString().split('T')[0];
      await apiClient.post('/work-modules', { 
        scheduled_date: today,
        duration_hours: hours,
        position: 1
      });
      fetchData();
    } catch (err) {
      alert("Error al crear el módulo.");
    }
  };

  // 3. ASIGNAR OPERARIO (PATCH)
  const handleAssignOperator = async (moduleId, operatorId) => {
    try {
      await apiClient.patch(`/work-modules/${moduleId}`, {
        operator_id: operatorId || null
      });
      fetchData(); // Recargamos para actualizar nombres en la UI
    } catch (err) {
      alert("No se pudo asignar el operario.");
    }
  };

  // 4. ELIMINAR MÓDULO (DELETE)
  const deleteModule = async (id) => {
    if (!window.confirm("¿Eliminar este bloque horario?")) return;
    try {
      await apiClient.delete(`/work-modules/${id}`);
      fetchData();
    } catch (err) {
      alert("Error al borrar.");
    }
  };

  return (
    <div className="h-[calc(100vh-8rem)] flex flex-col animate-fade-in">
      {/* Cabecera */}
      <div className="flex justify-between items-center mb-4">
        <div>
          <h2 className="text-2xl font-bold text-gestiona-dark flex items-center gap-2">
            <svg className="w-6 h-6 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" /></svg>
            Expendedor Operativo (Tetris)
          </h2>
          <p className="text-sm text-gray-500">Administra los bloques horarios y asigna personal.</p>
        </div>
        <div className="flex items-center gap-3">
          <span className="font-bold text-sm text-gray-600">Nuevo:</span>
          <button onClick={() => createModule(8)} className="px-3 py-1.5 bg-blue-600 text-white font-bold rounded shadow-sm hover:bg-blue-700 transition-colors">+8h</button>
          <button onClick={() => createModule(4)} className="px-3 py-1.5 bg-gray-500 text-white font-bold rounded shadow-sm hover:bg-gray-600 transition-colors">+4h</button>
        </div>
      </div>

      <div className="flex flex-1 gap-4 overflow-hidden">
        
        {/* --- COLUMNA IZQUIERDA: Banco de Tareas --- */}
        <div className="w-1/3 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-col overflow-hidden">
          <div className="p-4 border-b border-gray-100 bg-gray-50">
            <label className="block text-xs font-bold text-gray-500 uppercase mb-1">Tarea del Plan</label>
            <select 
              value={selectedTask}
              onChange={(e) => setSelectedTask(e.target.value)}
              className="w-full px-3 py-2 border border-gray-300 rounded text-sm font-bold text-gestiona-dark"
            >
              <option value="1">1 - Barrido General (PB - Hall)</option>
              <option value="2">2 - Trapeado (PB - Hall)</option>
            </select>
          </div>
          <div className="p-4 flex-1 overflow-y-auto">
            <div className="border-2 border-dashed border-gray-200 rounded-lg p-4 bg-gray-50 min-h-[200px] flex flex-wrap gap-2 content-start">
              {unassignedTasks.map((task) => (
                <div 
                  key={task.id} 
                  className="w-16 h-16 rounded cursor-grab shadow-sm text-white flex flex-col items-center justify-center hover:scale-105 transition-transform"
                  style={{ backgroundColor: task.color }}
                >
                  <span className="text-[10px] font-black">{task.rep}</span>
                  <span className="text-sm font-bold">{task.name}</span>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* --- COLUMNA DERECHA: Módulos --- */}
        <div className="w-2/3 overflow-y-auto pr-2 space-y-4">
          {loading ? (
            <div className="p-12 text-center text-gray-400 font-bold animate-pulse">Sincronizando con el servidor...</div>
          ) : modules.map((module) => (
            <div key={module.id} className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-fade-in-up">
              
              <div className="p-3 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <div className="flex items-center gap-2">
                  <span className="px-3 py-1 bg-blue-600 text-white text-sm font-bold rounded-full">{module.name}</span>
                  <span className="text-xs font-bold text-gray-400 uppercase tracking-widest ml-2">ID: {module.id}</span>
                </div>
                <button onClick={() => deleteModule(module.id)} className="text-gray-300 hover:text-gestiona-red transition-colors">
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>

              {/* Selector de Operario Real */}
              <div className="px-4 py-2 border-b border-gray-100 flex items-center gap-3 text-sm">
                <span className="font-bold text-gray-400 uppercase text-[10px]">Asignar a:</span>
                <select 
                  value={module.operator_id || ''}
                  onChange={(e) => handleAssignOperator(module.id, e.target.value)}
                  className="px-2 py-1 bg-gestiona-green/10 text-gestiona-dark font-bold rounded text-xs border border-gestiona-green/30 focus:outline-none"
                >
                  <option value="">-- Seleccionar Operario --</option>
                  {operators.map(op => (
                    <option key={op.id} value={op.id}>{op.name || op.nombre}</option>
                  ))}
                </select>
              </div>

              {/* Calendario del módulo */}
              <div className="grid grid-cols-7 divide-x divide-gray-100">
                {dias.map(dia => (
                  <div key={dia} className={`min-h-[100px] p-1 ${dia === 'Do' ? 'bg-gray-100' : 'bg-white'}`}>
                    <div className="text-[10px] font-black text-gray-300 text-center mb-1">{dia}</div>
                    <div className="flex-1"></div>
                    {dia !== 'Do' && (
                      <div className="text-[9px] text-center text-gray-300 border-t border-gray-50 pt-1">
                        {module.type * 60} min
                      </div>
                    )}
                  </div>
                ))}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};
import { useState, useEffect } from 'react';
import apiClient from '../services/apiClient';

export const Tetris = () => {
  // --- ESTADOS DE MÓDULOS Y OPERARIOS (Derecha) ---
  const [modules, setModules] = useState([]);
  const [operators, setOperators] = useState([]);
  const [loading, setLoading] = useState(true);

  // --- ESTADOS DEL BANCO DE TAREAS (Izquierda) ---
  const [catalogTasks, setCatalogTasks] = useState([]);
  const [selectedTaskId, setSelectedTaskId] = useState('');
  const [draggableBricks, setDraggableBricks] = useState([]);

  const dias = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];

  // 1. CARGA INICIAL DE DATOS
  const fetchData = async () => {
    try {
      setLoading(true);
      const [modulesRes, operatorsRes, tasksRes] = await Promise.all([
        apiClient.get('/work-modules'),
        apiClient.get('/operators'),
        apiClient.get('/tasks')
      ]);

      const serverModules = (modulesRes.data?.data || modulesRes.data || modulesRes || []).map(mod => ({
        id: mod.id,
        type: mod.duration_hours || 8,
        name: `Módulo de ${mod.duration_hours || 8}h`,
        operator_id: mod.operator_id,
        assignedOperator: mod.operator ? mod.operator.name : 'Sin Asignar',
        stats: { used: 0, total: (mod.duration_hours || 8) * 60, percentage: 0 }, // Convertido a minutos
        schedule: { 'Lu': [], 'Ma': [], 'Mi': [], 'Ju': [], 'Vi': [], 'Sa': [], 'Do': [] }
      }));

      setModules(serverModules);
      setOperators(operatorsRes.data?.data || operatorsRes.data || operatorsRes || []);

      const fetchedTasks = tasksRes.data?.data || tasksRes.data || tasksRes || [];
      setCatalogTasks(fetchedTasks);
      
      if (fetchedTasks.length > 0) {
        setSelectedTaskId(fetchedTasks[0].id.toString());
      }

    } catch (err) {
      console.error("Error al sincronizar el Tetris:", err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  // 2. GENERADOR DINÁMICO DE BLOQUES
  useEffect(() => {
    if (!selectedTaskId || catalogTasks.length === 0) {
      setDraggableBricks([]);
      return;
    }

    const currentTask = catalogTasks.find(t => t.id.toString() === selectedTaskId);
    if (!currentTask) return;

    const frequency = parseInt(currentTask.frecuencia || currentTask.frequency_code) || 3;
    const bricksToGenerate = frequency > 7 ? Math.ceil(frequency / 4) : frequency; 

    const newBricks = [];
    for (let i = 1; i <= bricksToGenerate; i++) {
      newBricks.push({
        id: `${currentTask.id}-R${i}`,
        originalTaskId: currentTask.id,
        rep: `R-${i}`,
        name: (currentTask.task_name || currentTask.name || 'TASK').substring(0, 4).toUpperCase(),
        time: currentTask.tiempoPorVez || 60,
        color: '#3b82f6', 
        fullName: currentTask.task_name || currentTask.name
      });
    }
    setDraggableBricks(newBricks);

  }, [selectedTaskId, catalogTasks]);

  // 3. LÓGICA DE ARRASTRAR Y SOLTAR (Drag & Drop)

  // A) Cuando empezamos a arrastrar un bloque
  const handleDragStart = (e, brick) => {
    // Guardamos la información del bloque como un texto JSON en el evento
    e.dataTransfer.setData('application/json', JSON.stringify(brick));
    e.dataTransfer.effectAllowed = 'copyMove';
  };

  // B) Cuando arrastramos por encima de una zona válida (un día)
  const handleDragOver = (e) => {
    e.preventDefault(); // Necesario para permitir que se suelte algo
    e.dataTransfer.dropEffect = 'copy';
  };

  // C) Cuando soltamos el bloque en un día específico de un módulo específico
  const handleDrop = (e, moduleId, day) => {
    e.preventDefault();
    const brickDataString = e.dataTransfer.getData('application/json');
    
    if (!brickDataString) return;
    
    const brick = JSON.parse(brickDataString);

    // Actualizamos el estado local (modules) para agregar la tarea al día correspondiente
    setModules(prevModules => prevModules.map(mod => {
      if (mod.id === moduleId) {
        
        // Verificamos si la tarea ya existe en ese día para evitar duplicados exactos
        const taskExists = mod.schedule[day].some(t => t.id === brick.id);
        if (taskExists) return mod;

        const newSchedule = {
          ...mod.schedule,
          [day]: [...mod.schedule[day], brick]
        };

        // Recalculamos el tiempo usado en ese módulo
        const newUsedTime = Object.values(newSchedule).flat().reduce((acc, curr) => acc + (curr.time || 60), 0);
        const newPercentage = Math.min(Math.round((newUsedTime / mod.stats.total) * 100), 100);

        return {
          ...mod,
          schedule: newSchedule,
          stats: {
            ...mod.stats,
            used: newUsedTime,
            percentage: newPercentage
          }
        };
      }
      return mod;
    }));

    // TODO: Aquí llamaríamos al endpoint POST /api/work-modules/{id}/assignments para persistirlo en el backend
    console.log(`Asignando tarea ${brick.originalTaskId} al módulo ${moduleId} el día ${day}`);
  };

  // D) Remover una tarea asignada de un día
  const removeAssignedTask = (moduleId, day, taskIdToRemove) => {
    setModules(prevModules => prevModules.map(mod => {
      if (mod.id === moduleId) {
        const newSchedule = {
          ...mod.schedule,
          [day]: mod.schedule[day].filter(t => t.id !== taskIdToRemove)
        };

        const newUsedTime = Object.values(newSchedule).flat().reduce((acc, curr) => acc + (curr.time || 60), 0);
        const newPercentage = Math.min(Math.round((newUsedTime / mod.stats.total) * 100), 100);

        return {
          ...mod,
          schedule: newSchedule,
          stats: {
            ...mod.stats,
            used: newUsedTime,
            percentage: newPercentage
          }
        };
      }
      return mod;
    }));
  };

  // 4. ACCIONES BÁSICAS DE MÓDULOS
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

  const handleAssignOperator = async (moduleId, operatorId) => {
    try {
      await apiClient.patch(`/work-modules/${moduleId}`, {
        operator_id: operatorId || null
      });
      fetchData();
    } catch (err) {
      alert("No se pudo asignar el operario.");
    }
  };

  const deleteModule = async (id) => {
    if (!window.confirm("¿Eliminar este bloque horario?")) return;
    try {
      await apiClient.delete(`/work-modules/${id}`);
      fetchData();
    } catch (err) {
      alert("Error al borrar el módulo.");
    }
  };

  return (
    <div className="h-[calc(100vh-8rem)] flex flex-col animate-fade-in">
      <div className="flex justify-between items-center mb-4">
        <div>
          <h2 className="text-2xl font-bold text-gestiona-dark flex items-center gap-2">
            <svg className="w-6 h-6 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" /></svg>
            Expendedor Operativo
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
            <label className="block text-xs font-bold text-gray-500 uppercase mb-1">Tarea del Plan Maestro</label>
            <select 
              value={selectedTaskId}
              onChange={(e) => setSelectedTaskId(e.target.value)}
              className="w-full px-3 py-2 border border-gray-300 rounded text-sm font-bold text-gestiona-dark focus:ring-2 focus:ring-gestiona-green outline-none"
              disabled={loading || catalogTasks.length === 0}
            >
              {catalogTasks.length === 0 && <option value="">No hay tareas importadas</option>}
              {catalogTasks.map(task => (
                <option key={task.id} value={task.id}>
                  {task.task_name || task.name} ({task.subsector || task.area_name || 'General'})
                </option>
              ))}
            </select>
          </div>
          <div className="p-4 flex-1 overflow-y-auto">
            <p className="text-[10px] text-gray-400 font-bold uppercase mb-2">Bloques Disponibles (Según Frecuencia)</p>
            <div className="border-2 border-dashed border-gray-200 rounded-lg p-4 bg-gray-50 min-h-[200px] flex flex-wrap gap-2 content-start">
              
              {draggableBricks.length === 0 && !loading && (
                <div className="text-sm text-gray-400 italic text-center w-full mt-4">
                  Selecciona una tarea para generar los bloques.
                </div>
              )}

              {/* BLOQUES ARRASTRABLES */}
              {draggableBricks.map((brick) => (
                <div 
                  key={brick.id}
                  draggable="true" // Propiedad clave para HTML5 Drag & Drop
                  onDragStart={(e) => handleDragStart(e, brick)} // Evento al empezar a arrastrar
                  className="w-16 h-16 rounded cursor-grab active:cursor-grabbing shadow-sm text-white flex flex-col items-center justify-center hover:scale-105 transition-transform"
                  style={{ backgroundColor: brick.color }}
                  title={`${brick.fullName} - ${brick.time} min`}
                >
                  <span className="text-[10px] font-black">{brick.rep}</span>
                  <span className="text-sm font-bold">{brick.name}</span>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* --- COLUMNA DERECHA: Módulos Operativos --- */}
        <div className="w-2/3 overflow-y-auto pr-2 space-y-4">
          {loading && modules.length === 0 ? (
            <div className="p-12 text-center text-gray-400 font-bold animate-pulse">Sincronizando con el servidor...</div>
          ) : modules.map((module) => (
            <div key={module.id} className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden animate-fade-in-up">
              
              {/* Cabecera del módulo */}
              <div className="p-3 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <div className="flex items-center gap-2">
                  <span className="px-3 py-1 bg-blue-600 text-white text-sm font-bold rounded-full">{module.name}</span>
                  <span className="text-xs font-bold text-gray-400 uppercase tracking-widest ml-2">ID: {module.id}</span>
                </div>
                
                {/* Barra de progreso visual (Simulada para ver cuánto tiempo ocupamos) */}
                <div className="flex-1 mx-6 max-w-xs">
                    <div className="flex justify-between text-[10px] font-bold text-gray-400 mb-1">
                        <span>{module.stats.used}m asig.</span>
                        <span>{module.stats.total}m disp.</span>
                    </div>
                    <div className="w-full h-1.5 bg-gray-200 rounded-full overflow-hidden">
                        <div 
                            className={`h-full transition-all duration-300 ${module.stats.percentage > 100 ? 'bg-red-500' : 'bg-gestiona-green'}`} 
                            style={{ width: `${Math.min(module.stats.percentage, 100)}%` }}
                        ></div>
                    </div>
                </div>

                <button onClick={() => deleteModule(module.id)} className="text-gray-300 hover:text-gestiona-red transition-colors">
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>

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

              {/* CALENDARIO DEL MÓDULO (Zonas de Drop) */}
              <div className="grid grid-cols-7 divide-x divide-gray-100 min-h-[120px]">
                {dias.map(dia => (
                  <div 
                    key={dia} 
                    onDragOver={handleDragOver} // Habilita soltar aquí
                    onDrop={(e) => handleDrop(e, module.id, dia)} // Evento al soltar
                    className={`flex flex-col p-1 transition-colors ${dia === 'Do' ? 'bg-gray-100' : 'bg-white hover:bg-blue-50/50'}`}
                  >
                    <div className="text-[10px] font-black text-gray-300 text-center mb-2 pb-1 border-b border-gray-50">{dia}</div>
                    
                    {/* Lista de tareas asignadas a este día */}
                    <div className="flex-1 flex flex-col gap-1 overflow-y-auto">
                        {module.schedule[dia].map(assignedTask => (
                            <div 
                                key={assignedTask.id}
                                className="group relative text-[9px] font-bold text-white rounded p-1 text-center shadow-sm flex items-center justify-between"
                                style={{ backgroundColor: assignedTask.color }}
                                title={`${assignedTask.fullName} (${assignedTask.time}m)`}
                            >
                                <span className="truncate flex-1">{assignedTask.name}</span>
                                <button 
                                    onClick={() => removeAssignedTask(module.id, dia, assignedTask.id)}
                                    className="opacity-0 group-hover:opacity-100 text-white hover:text-red-200 transition-opacity ml-1"
                                >
                                    <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        ))}
                    </div>

                    {dia !== 'Do' && (
                      <div className="text-[9px] text-center text-gray-300 pt-1 mt-auto">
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
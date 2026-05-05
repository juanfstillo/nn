import { useState, useEffect } from 'react';
import apiClient from '../services/apiClient';

// --- UTILIDADES DE FECHA ---
const getDateForDayIndex = (dateFromStr, dayIndexOffset) => {
  if (!dateFromStr) return '';
  const date = new Date(dateFromStr);
  date.setDate(date.getDate() + dayIndexOffset); 
  return date.toISOString().split('T')[0];
};

const dias = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];

// --- PALETA DE COLORES FIJOS ---
const TASK_COLORS = [
  '#ef4444', '#3b82f6', '#10b981', '#f59e0b', '#8b5cf6', 
  '#ec4899', '#6366f1', '#14b8a6', '#f97316', '#06b6d4'
];

const getColorForTask = (taskId) => {
  if (!taskId) return '#9ca3af'; 
  const hash = String(taskId).split('').reduce((acc, char) => acc + char.charCodeAt(0), 0);
  return TASK_COLORS[hash % TASK_COLORS.length];
};

// --- ESCALA VISUAL ---
const PIXELS_PER_MINUTE = 1.5; 

// --- SELECTOR ESTILO SELECT2 ---
const SearchableSelect = ({ options, value, onChange, placeholder = "Buscar..." }) => {
  const [isOpen, setIsOpen] = useState(false);
  const [search, setSearch] = useState('');
  const filteredOptions = options.filter(opt => opt.label.toLowerCase().includes(search.toLowerCase()));
  const selectedOption = options.find(opt => String(opt.value) === String(value));

  return (
    <div className="relative">
      <div 
        className="w-full px-3 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 flex justify-between items-center cursor-pointer shadow-sm hover:border-gray-400 transition-colors"
        onClick={() => setIsOpen(!isOpen)}
      >
        <span className="truncate">{selectedOption ? selectedOption.label : placeholder}</span>
        <svg className={`w-4 h-4 transition-transform ${isOpen ? 'rotate-180' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
      </div>
      {isOpen && (
        <>
          <div className="fixed inset-0 z-40" onClick={() => setIsOpen(false)}></div>
          <div className="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl overflow-hidden flex flex-col">
            <div className="p-2 bg-gray-50 border-b">
              <input type="text" className="w-full p-2 border border-gray-300 rounded text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500" placeholder="Filtrar tareas..." value={search} onChange={(e) => setSearch(e.target.value)} autoFocus />
            </div>
            <div className="max-h-60 overflow-y-auto">
              {filteredOptions.length === 0 ? <div className="p-4 text-center text-sm text-gray-400 italic">No hay coincidencias</div> : null}
              {filteredOptions.map(opt => (
                <div key={opt.value} className="px-4 py-2 text-sm hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-0 text-gray-700 font-medium" onClick={() => { onChange(opt.value); setIsOpen(false); }}>{opt.label}</div>
              ))}
            </div>
          </div>
        </>
      )}
    </div>
  );
};

export const Tetris = ({ activePlanning, onBack }) => {
  const [modules, setModules] = useState([]);
  const [operators, setOperators] = useState([]);
  const [catalogTasks, setCatalogTasks] = useState([]);
  const [selectedTaskId, setSelectedTaskId] = useState('');
  const [draggableBricks, setDraggableBricks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [creatingMod, setCreatingMod] = useState(null); 
  const [zoomedModule, setZoomedModule] = useState(null);
  const [isSavingOrder, setIsSavingOrder] = useState(false); // Estado para el botón de guardado

  const fetchData = async (preserveSelection = false) => {
    if (!activePlanning) return;
    try {
      setLoading(true);
      const [opsRes, tasksRes, planRes] = await Promise.all([
        apiClient.get('/operators'),
        apiClient.get('/tasks'),
        apiClient.get(`/plannings/${activePlanning.id}/full`)
      ]);
      const fetchedTasks = tasksRes.data?.data || tasksRes.data || [];
      setCatalogTasks(fetchedTasks);
      setOperators(opsRes.data?.data || opsRes.data || []);
      
      const fullData = planRes.data?.data || planRes.data || {};
      const serverModules = (fullData.work_modules || []).map(mod => ({
        ...mod,
        assignments: (mod.assignments || []).map(a => {
          const p = fetchedTasks.find(t => String(t.id) === String(a.task_id));
          
          const rawTime = p?.tiempoPorVez;
          const taskTime = (rawTime && rawTime > 0) ? rawTime : 60; 

          return { 
            ...a, 
            task_name: p?.task_name || p?.name || 'Tarea', 
            name: (p?.task_name || p?.name || 'TASK').substring(0, 4).toUpperCase(),
            time: taskTime, 
            color: getColorForTask(a.task_id) 
          };
        })
      }));
      setModules(serverModules);
      
      if (fetchedTasks.length > 0 && (!selectedTaskId || !preserveSelection)) {
         setSelectedTaskId(fetchedTasks[0].id.toString());
      }
    } catch (err) { console.error(err); } finally { setLoading(false); }
  };

  useEffect(() => { fetchData(); }, [activePlanning]);

  useEffect(() => {
    const currentTask = catalogTasks.find(t => String(t.id) === String(selectedTaskId));
    if (!currentTask) return setDraggableBricks([]);
    
    const rawFreq = parseInt(currentTask.frecuencia || currentTask.frequency_code);
    const freq = rawFreq > 0 ? rawFreq : 3;
    
    let assigned = 0;
    modules.forEach(m => m.assignments.forEach(a => { 
        if (String(a.task_id) === String(selectedTaskId) || String(a.originalTaskId) === String(selectedTaskId)) {
            assigned++; 
        }
    }));
    
    const remaining = Math.max(0, freq - assigned);
    
    if (remaining === 0) {
        setDraggableBricks([]);
        return;
    }

    const taskColor = getColorForTask(currentTask.id);
    const rawTime = currentTask.tiempoPorVez;
    const taskTime = (rawTime && rawTime > 0) ? rawTime : 60;

    setDraggableBricks(Array.from({ length: remaining }, (_, i) => ({
      id: `${currentTask.id}-R${i+1}`,
      originalTaskId: currentTask.id,
      rep: `R-${assigned + i + 1}`,
      name: (currentTask.task_name || currentTask.name).substring(0, 4).toUpperCase(),
      fullName: currentTask.task_name || currentTask.name,
      time: taskTime,
      color: taskColor
    })));
  }, [selectedTaskId, catalogTasks, modules]);

  const handleDragStart = (e, brick) => {
    e.dataTransfer.setData('application/json', JSON.stringify(brick));
  };

 const deleteModule = async (id) => {
    if (!window.confirm("¿Eliminar este turno completo? Las tareas volverán al banco de origen.")) return;
    
    const moduleToDelete = modules.find(m => m.id === id);
    setModules(prev => prev.filter(m => m.id !== id)); 
    
    try {
      if (moduleToDelete && moduleToDelete.assignments && moduleToDelete.assignments.length > 0) {
        const deletionPromises = moduleToDelete.assignments.map(assignment => 
          apiClient.delete(`/assignments/${assignment.id}`)
        );
        await Promise.all(deletionPromises);
      }
      await apiClient.delete(`/work-modules/${id}`);
      fetchData(true); 
    } catch (err) {
      alert("Error al borrar el módulo o sus tareas asociadas.");
      fetchData(true);
    }
  };

  const handleAssignOperator = async (moduleId, operatorId) => {
    setModules(prev => prev.map(m => m.id === moduleId ? { ...m, operator_id: parseInt(operatorId) || null } : m));
    try {
      await apiClient.patch(`/work-modules/${moduleId}`, { operator_id: operatorId ? parseInt(operatorId) : null });
    } catch (err) {
      alert("Error asignando operario al módulo.");
      fetchData(true); 
    }
  };

  const handleCreateModule = async () => {
      if (!creatingMod?.operator_id) return alert("Elegí un operario obligatoriamente.");
      try {
        await apiClient.post(`/work-modules`, {
          planning_id: activePlanning.id,
          scheduled_date: getDateForDayIndex(activePlanning.date_from, creatingMod.dayIndex),
          duration_hours: parseInt(creatingMod.hours),
          operator_id: parseInt(creatingMod.operator_id)
        });
        setCreatingMod(null);
        fetchData(true); 
      } catch (err) { alert("Error al crear módulo."); }
  };

  const moveTask = (moduleId, assignmentId, direction) => {
    setModules(prev => prev.map(m => {
      if (m.id !== moduleId) return m;
      const index = m.assignments.findIndex(a => a.id === assignmentId);
      const newAssignments = [...m.assignments];
      const moveToIndex = direction === 'up' ? index - 1 : index + 1;
      if (moveToIndex >= 0 && moveToIndex < newAssignments.length) {
        [newAssignments[index], newAssignments[moveToIndex]] = [newAssignments[moveToIndex], newAssignments[index]];
      }
      return { ...m, assignments: newAssignments };
    }));
  };

  // --- NUEVA FUNCIÓN: SIMULACIÓN DE GUARDADO DE ORDEN ---
  const handleSaveOrder = async (moduleId) => {
    const liveModule = modules.find(m => m.id === moduleId);
    if (!liveModule) return;

    // Extraemos los IDs de las asignaciones en el orden que el usuario las dejó visualmente
    const orderedIds = liveModule.assignments.map(a => a.id);
    
    setIsSavingOrder(true);

    try {
        // 1. MOCK DE LA API (Consola para que veas qué se mandaría)
        console.log("SIMULACIÓN DE BACKEND: Guardando nuevo orden", {
            endpoint: `PUT /api/work-modules/${moduleId}/reorder`,
            payload: { ordered_assignment_ids: orderedIds }
        });

        // 2. Simulamos tiempo de espera de internet (500 milisegundos)
        await new Promise(resolve => setTimeout(resolve, 500));

        // --- CUANDO EL BACKEND TE CONFIRME QUE EL ENDPOINT EXISTE, 
        // --- DESCOMENTÁ ESTAS 3 LÍNEAS DE ABAJO:
        /*
        await apiClient.put(`/work-modules/${moduleId}/reorder`, {
            ordered_assignment_ids: orderedIds
        });
        */

        setZoomedModule(null); // Cerramos el modal
    } catch (err) {
        alert("Error al guardar el nuevo orden de tareas.");
    } finally {
        setIsSavingOrder(false);
    }
  };

  const handleDrop = async (e, targetModuleId) => {
    e.preventDefault();
    const brickDataString = e.dataTransfer.getData('application/json');
    if (!brickDataString) return;
    const brick = JSON.parse(brickDataString);
    const target = modules.find(m => m.id === targetModuleId);

    const finalOperatorId = target.operator_id || activePlanning.operator_id;

    if (!finalOperatorId) {
        alert("⚠️ Asigna un operador al módulo antes de agregarle tareas.");
        return;
    }

    const tempId = `temp-${Date.now()}`;
    const tempTask = {
        id: tempId,
        task_id: brick.originalTaskId, 
        originalTaskId: brick.originalTaskId,
        task_name: brick.fullName,
        name: brick.name,
        time: brick.time,
        color: brick.color 
    };

    setModules(prev => prev.map(mod => mod.id === targetModuleId ? { ...mod, assignments: [...mod.assignments, tempTask] } : mod));

    try {
      const res = await apiClient.post(`/work-modules/${targetModuleId}/assignments`, {
        task_id: brick.originalTaskId,
        operator_id: parseInt(finalOperatorId)
      });
      
      const dbAssignment = res.data?.data || res.data;
      setModules(prev => prev.map(mod => {
          if (mod.id === targetModuleId) {
              return {
                  ...mod,
                  assignments: mod.assignments.map(a => a.id === tempId ? { 
                      ...a, 
                      id: dbAssignment.id, 
                      task_id: brick.originalTaskId, 
                      color: getColorForTask(brick.originalTaskId) 
                  } : a)
              };
          }
          return mod;
      }));
    } catch (err) { 
      const errorMsg = err.response?.data?.details?.operator_id?.[0] || err.details?.task_id?.[0] || err.message || "Error al asignar";
      alert(`❌ Rechazado por el servidor: ${errorMsg}`); 
      fetchData(true); 
    }
  };

  const removeAssignedTask = async (moduleId, assignmentId) => {
    setModules(prev => prev.map(mod => mod.id === moduleId ? { ...mod, assignments: mod.assignments.filter(a => a.id !== assignmentId) } : mod));
    try {
      await apiClient.delete(`/assignments/${assignmentId}`); 
    } catch (err) { fetchData(true); }
  };

  if (!activePlanning) {
      return (
        <div className="h-[calc(100vh-8rem)] flex items-center justify-center">
            <div className="bg-white p-8 rounded-xl shadow-sm text-center"><p className="mb-4 text-gray-500">No hay ninguna planificación seleccionada.</p><button onClick={onBack} className="text-blue-500 font-bold hover:underline">← Volver</button></div>
        </div>
      );
  }

  return (
    <div className="h-[calc(100vh-8rem)] flex flex-col p-4 bg-gray-50 overflow-hidden">
      <div className="flex justify-between items-center mb-6">
        <div><h2 className="text-2xl font-black text-gray-800 flex items-center gap-2"><button onClick={onBack} className="text-gray-300 hover:text-black">←</button> Tetris Operativo</h2><p className="text-xs font-bold text-gray-400 uppercase tracking-widest">{activePlanning.name}</p></div>
        <div className="flex gap-2">
            <button onClick={() => setCreatingMod({ hours: 8, dayIndex: 0 })} className="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl font-black shadow-md transition-all">+ Módulo de 8hs</button>
            <button onClick={() => setCreatingMod({ hours: 4, dayIndex: 0 })} className="bg-gray-800 hover:bg-black text-white px-5 py-2.5 rounded-xl font-black shadow-md transition-all">+ Módulo de 4hs</button>
        </div>
      </div>

      {creatingMod && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
            <div className="bg-white p-6 rounded-2xl shadow-2xl w-full max-w-sm border border-gray-100 animate-in fade-in zoom-in duration-200">
                <h3 className="text-lg font-black text-gray-800 mb-4">Configurar Módulo de {creatingMod.hours}h</h3>
                <div className="space-y-4">
                    <div><label className="text-[10px] font-black text-gray-400 uppercase block mb-1">Día de la Semana</label>
                    <select className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold outline-none" value={creatingMod.dayIndex} onChange={(e) => setCreatingMod({...creatingMod, dayIndex: parseInt(e.target.value)})}>
                        {dias.map((d, i) => <option key={d} value={i}>{d} ({getDateForDayIndex(activePlanning.date_from, i).slice(-5)})</option>)}
                    </select></div>
                    <div><label className="text-[10px] font-black text-gray-400 uppercase block mb-1">Operario Responsable</label>
                    <select className="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl font-bold outline-none" value={creatingMod.operator_id || ''} onChange={(e) => setCreatingMod({...creatingMod, operator_id: e.target.value})} required>
                        <option value="">-- Seleccionar Operario --</option>
                        {operators.map(op => <option key={op.id} value={op.id}>{op.name}</option>)}
                    </select></div>
                </div>
                <div className="flex gap-2 mt-6">
                    <button onClick={() => setCreatingMod(null)} className="flex-1 py-3 text-gray-400 hover:text-gray-600 font-bold transition-colors">Cancelar</button>
                    <button onClick={handleCreateModule} className="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg transition-all">Generar Módulo</button>
                </div>
            </div>
        </div>
      )}

      <div className="flex flex-1 gap-6 overflow-hidden">
        <aside className="w-80 bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col overflow-hidden shrink-0">
          <div className="p-5 bg-gray-50 border-b border-gray-200 z-30">
            <label className="text-[10px] font-black text-gray-500 uppercase mb-2 block tracking-widest">Catálogo de Tareas</label>
            <SearchableSelect options={catalogTasks.map(t => ({ value: t.id, label: t.task_name || t.name }))} value={selectedTaskId} onChange={setSelectedTaskId} />
          </div>
          <div className="p-5 flex-1 overflow-y-auto">
            <p className="text-[10px] text-gray-400 font-black uppercase mb-4 tracking-widest">Bloques Semanales Pendientes</p>
            <div className="grid grid-cols-2 gap-3">
                {draggableBricks.length === 0 ? (
                    <div className="col-span-2 text-center py-4">
                        <span className="text-2xl mb-2 block">✅</span>
                        <p className="text-xs font-bold text-gray-400">Todas las repeticiones de esta tarea ya fueron asignadas.</p>
                    </div>
                ) : (
                    draggableBricks.map(b => (
                        <div 
                            key={b.id} 
                            draggable 
                            onDragStart={(e) => handleDragStart(e, b)} 
                            className="rounded-xl shadow-md cursor-grab active:cursor-grabbing text-white flex flex-col items-center justify-center hover:brightness-110 transition-all hover:scale-105 border border-black/10"
                            style={{ backgroundColor: b.color, height: '70px' }}
                            title={`${b.fullName} (${b.time} min)`}
                        >
                            <span className="text-[10px] font-black opacity-75">{b.rep}</span>
                            <span className="text-sm font-black tracking-tight drop-shadow-md">{b.name}</span>
                            <span className="text-[8px] font-bold opacity-80 mt-1">⏱ {b.time}m</span>
                        </div>
                    ))
                )}
            </div>
          </div>
        </aside>

        <main className="flex-1 overflow-auto bg-gray-100/50 rounded-2xl border border-gray-200 shadow-inner">
            <div className="grid grid-cols-7 divide-x divide-gray-200 min-w-[1200px]">
                {dias.map((dia, idx) => {
                    const dayModules = modules.filter(m => m.scheduled_date === getDateForDayIndex(activePlanning.date_from, idx));
                    return (
                    <div key={dia} className="flex flex-col min-h-full">
                        <div className="p-3 border-b border-gray-200 text-center bg-white sticky top-0 z-20 shadow-sm">
                            <h4 className="font-black text-gray-800 text-lg">{dia}</h4>
                            <span className="text-[10px] font-bold text-gray-400">{getDateForDayIndex(activePlanning.date_from, idx).slice(-5)}</span>
                        </div>
                        <div className="p-3 space-y-4 flex-1 pb-10">
                            {dayModules.length === 0 && <p className="text-center text-xs font-bold text-gray-300 uppercase mt-4 italic">Libre</p>}
                            
                            {dayModules.map(mod => {
                                const moduleHeightPixels = (mod.duration_hours * 60) * PIXELS_PER_MINUTE;
                                const usedMinutes = mod.assignments.reduce((acc, a) => acc + (a.time || 60), 0);
                                const isOverbooked = usedMinutes > (mod.duration_hours * 60);

                                return (
                                <div key={mod.id} onDragOver={e => e.preventDefault()} onDrop={e => handleDrop(e, mod.id)} className={`bg-white border-2 rounded-2xl shadow-sm overflow-hidden group flex flex-col ${isOverbooked ? 'border-red-400' : 'border-gray-200'}`}>
                                    
                                    {/* ENCABEZADO OSCURO */}
                                    <div className={`p-2 flex justify-between items-center text-white ${isOverbooked ? 'bg-red-500' : 'bg-gestiona-dark'}`}>
                                        <div className="flex flex-col w-full pr-2">
                                            <span className="text-xs font-black uppercase tracking-wider">Turno {mod.duration_hours}Hs</span>
                                            <span className="text-[9px] font-bold text-white/80">⏱ {usedMinutes} / {mod.duration_hours * 60} min</span>
                                        </div>
                                        <button onClick={() => setZoomedModule(mod)} className="opacity-0 group-hover:opacity-100 transition-opacity p-1 hover:bg-white/20 rounded shrink-0" title="Ver detalle y reordenar">
                                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                        </button>
                                    </div>

                                    {/* BARRA SELECTORA DE OPERARIO */}
                                    <div className="px-2 py-1.5 border-b border-gray-100 bg-blue-50/60 flex items-center shadow-sm">
                                        <span className="text-[10px] mr-1.5">👤</span>
                                        <select
                                            value={mod.operator_id || ''}
                                            onChange={(e) => handleAssignOperator(mod.id, e.target.value)}
                                            className="w-full text-[11px] font-black text-blue-700 bg-transparent outline-none cursor-pointer truncate appearance-none hover:text-blue-900 transition-colors"
                                            title="Cambiar Responsable"
                                        >
                                            <option value="" disabled className="text-gray-500 font-normal">-- Elegir Operario --</option>
                                            {operators.map(op => (
                                                <option key={op.id} value={op.id} className="text-gray-800 font-bold">
                                                    {op.name}
                                                </option>
                                            ))}
                                        </select>
                                        <svg className="w-3 h-3 text-blue-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
                                    </div>
                                    
                                    {/* CONTENEDOR DE TAREAS */}
                                    <div 
                                        className="p-1.5 flex flex-col gap-1.5 bg-gray-50/50 overflow-y-auto relative"
                                        style={{ minHeight: `${moduleHeightPixels}px` }}
                                    >
                                        {mod.assignments.map(a => (
                                            <div 
                                                key={a.id} 
                                                className="group/task relative text-white rounded-lg shadow-sm flex flex-col justify-center px-2 border border-black/10 hover:brightness-110 transition-all overflow-hidden shrink-0"
                                                style={{ 
                                                    backgroundColor: a.color || '#3b82f6', 
                                                    height: `${(a.time || 60) * PIXELS_PER_MINUTE}px`, 
                                                    minHeight: '24px' 
                                                }}
                                                title={`${a.task_name} (${a.time} min)`}
                                            >
                                                <div className="flex justify-between items-center w-full">
                                                    <span className="text-[10px] font-black truncate drop-shadow-md leading-tight">{a.name}</span>
                                                    <button onClick={() => removeAssignedTask(mod.id, a.id)} className="opacity-0 group-hover/task:opacity-100 text-white hover:text-red-200 transition-opacity ml-1 bg-black/20 rounded-full p-0.5 shrink-0"><svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                                                </div>
                                                {(a.time * PIXELS_PER_MINUTE) > 40 && (
                                                    <span className="text-[9px] font-bold opacity-80 mt-0.5">⏱ {a.time} min</span>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                    <button onClick={() => deleteModule(mod.id)} className="w-full p-1 bg-red-50 text-red-500 text-[9px] font-black uppercase hover:bg-red-500 hover:text-white transition-colors border-t border-red-100">
                                        Eliminar Turno
                                    </button>
                                </div>
                            )})}
                        </div>
                    </div>
                )})}
            </div>
        </main>
      </div>

      {/* MODAL ZOOM / REORDENAR */}
      {zoomedModule && (() => {
        const liveModule = modules.find(m => m.id === zoomedModule.id) || zoomedModule;

        return (
        <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-[110] flex items-center justify-center p-4">
            <div className="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
                <div className="p-6 border-b bg-gray-50 flex justify-between items-center">
                    <div>
                        <h3 className="text-2xl font-black text-gray-800">Turno de {operators.find(o => String(o.id) === String(liveModule.operator_id))?.name}</h3>
                        <p className="text-sm font-bold text-gray-500 uppercase tracking-widest">{liveModule.scheduled_date} • {liveModule.duration_hours} Horas</p>
                    </div>
                    <button onClick={() => setZoomedModule(null)} className="p-3 bg-white hover:bg-gray-200 rounded-full shadow-sm transition-colors text-gray-500">✕</button>
                </div>
                <div className="p-6 overflow-y-auto space-y-3 flex-1 bg-gray-100/50">
                    {liveModule.assignments.map((a, i) => (
                        <div key={a.id} className="flex items-center justify-between p-4 bg-white border border-gray-200 shadow-sm rounded-2xl group hover:border-blue-300 transition-colors">
                            <div className="flex items-center gap-4">
                                <span className="w-8 h-8 text-white text-xs font-black flex items-center justify-center rounded-xl shadow-sm" style={{ backgroundColor: a.color || '#3b82f6' }}>{i+1}</span>
                                <div>
                                    <span className="font-black text-gray-800 block text-lg leading-none">{a.task_name}</span>
                                    <span className="text-xs font-bold text-gray-400">Duración: {a.time} minutos</span>
                                </div>
                            </div>
                            <div className="flex gap-2 opacity-30 group-hover:opacity-100 transition-opacity">
                                <button onClick={() => moveTask(liveModule.id, a.id, 'up')} className="p-2 hover:bg-gray-200 text-gray-600 rounded-xl transition-colors disabled:opacity-20" disabled={i === 0}>▲</button>
                                <button onClick={() => moveTask(liveModule.id, a.id, 'down')} className="p-2 hover:bg-gray-200 text-gray-600 rounded-xl transition-colors disabled:opacity-20" disabled={i === liveModule.assignments.length - 1}>▼</button>
                            </div>
                        </div>
                    ))}
                    {liveModule.assignments.length === 0 && <p className="text-center text-gray-400 py-10 font-bold italic">No hay tareas asignadas en este módulo.</p>}
                </div>
                <div className="p-6 border-t bg-white">
                    <button 
                        onClick={() => handleSaveOrder(liveModule.id)} 
                        disabled={isSavingOrder}
                        className={`w-full py-4 text-white text-lg font-black tracking-wide rounded-2xl shadow-lg transition-colors flex justify-center items-center ${isSavingOrder ? 'bg-gray-400 cursor-not-allowed' : 'bg-gestiona-dark hover:bg-black'}`}
                    >
                        {isSavingOrder ? 'Guardando...' : 'Confirmar Orden'}
                    </button>
                </div>
            </div>
        </div>
        );
      })()}
    </div>
  );
};
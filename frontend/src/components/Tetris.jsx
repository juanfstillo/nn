import { useState, useEffect, useMemo } from 'react';
import apiClient from '../services/apiClient';

// --- UTILIDADES DE FECHA ---
const getDateForDayIndex = (dateFromStr, dayIndexOffset) => {
  if (!dateFromStr) return '';
  const startStr = dateFromStr.split('T')[0].split(' ')[0];
  const date = new Date(`${startStr}T00:00:00`);
  date.setDate(date.getDate() + dayIndexOffset); 
  return date.toISOString().split('T')[0];
};

const getDayIndexFromDate = (planDateStr, targetDateStr) => {
  if (!planDateStr || !targetDateStr) return -1;
  const startStr = planDateStr.split('T')[0].split(' ')[0];
  const targetStr = targetDateStr.split('T')[0].split(' ')[0];
  
  const start = new Date(`${startStr}T00:00:00`);
  const target = new Date(`${targetStr}T00:00:00`);
  return Math.round((target - start) / (1000 * 60 * 60 * 24));
};

const dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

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

// --- AJUSTE VISUAL (4hs son exactamente la mitad de 8hs) ---
const PIXELS_PER_MINUTE = 0.5; // 8hs (480m) = 240px | 4hs (240m) = 120px

// --- SELECTOR ESTILO SELECT2 ---
const SearchableSelect = ({ options, value, onChange, placeholder = "Buscar..." }) => {
  const [isOpen, setIsOpen] = useState(false);
  const [search, setSearch] = useState('');
  const filteredOptions = options.filter(opt => opt.label.toLowerCase().includes(search.toLowerCase()));
  const selectedOption = options.find(opt => String(opt.value) === String(value));

  return (
    <div className="relative">
      <div 
        className="w-full px-2 py-1.5 bg-white border border-gray-300 rounded text-xs font-bold text-gray-700 flex justify-between items-center cursor-pointer shadow-sm hover:border-gray-400 transition-colors"
        onClick={() => setIsOpen(!isOpen)}
      >
        <span className="truncate">{selectedOption ? selectedOption.label : placeholder}</span>
        <svg className={`w-3 h-3 transition-transform ${isOpen ? 'rotate-180' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
      </div>
      {isOpen && (
        <>
          <div className="fixed inset-0 z-40" onClick={() => setIsOpen(false)}></div>
          <div className="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded shadow-xl overflow-hidden flex flex-col">
            <div className="p-1.5 bg-gray-50 border-b">
              <input type="text" className="w-full p-1.5 border border-gray-300 rounded text-xs outline-none focus:border-blue-500" placeholder="Filtrar tareas..." value={search} onChange={(e) => setSearch(e.target.value)} autoFocus />
            </div>
            <div className="max-h-48 overflow-y-auto">
              {filteredOptions.length === 0 ? <div className="p-3 text-center text-xs text-gray-400 italic">No hay coincidencias</div> : null}
              {filteredOptions.map(opt => (
                <div key={opt.value} className="px-3 py-1.5 text-xs hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-0 text-gray-700 font-medium" onClick={() => { onChange(opt.value); setIsOpen(false); }}>{opt.label}</div>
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
  const [isSavingOrder, setIsSavingOrder] = useState(false);
  const [collapsedRows, setCollapsedRows] = useState({});

  const fetchData = async (preserveSelection = false) => {
    if (!activePlanning) return;
    try {
      setLoading(true);
      
      const [opsRes, planRes, tasksRes] = await Promise.all([
        apiClient.get('/operators'),
        apiClient.get(`/plannings/${activePlanning.id}/full`),
        apiClient.get('/tasks') 
      ]);
      setOperators(opsRes.data?.data || opsRes.data || []);
      
      // TAREAS DEL CATÁLOGO (sub_tasks con sector/subsector)
      const rawTasks = tasksRes.data?.data || tasksRes.data || [];
      const flatTasks = rawTasks.map(t => ({
        ...t,
        task_name: `${t.name} - ${t.sector} ${t.subsector}`.trim()
      }));
      setCatalogTasks(flatTasks);

      const fullData = planRes.data?.data || planRes.data || {};
      const serverModules = (fullData.work_modules || []).map(mod => ({
        ...mod,
        assignments: (mod.assignments || []).map(a => {
          const matchedId = a.sub_task_id || a.task_id;
          const p = flatTasks.find(t => String(t.id) === String(matchedId));
          const taskTime = p?.tiempoPorVez || 0;

          return { 
            ...a, 
            task_name: p?.task_name || p?.name || 'Tarea', 
            name: (p?.task_name || p?.name || 'TASK').substring(0, 4).toUpperCase(),
            time: taskTime, 
            color: getColorForTask(matchedId) 
          };
        })
      }));
      setModules(serverModules);
      
      if (flatTasks.length > 0 && (!selectedTaskId || !preserveSelection)) {
        setSelectedTaskId(flatTasks[0].id.toString());
      }
    } catch (err) { console.error(err); } finally { setLoading(false); }
  };

  useEffect(() => { fetchData(); }, [activePlanning]);

  useEffect(() => {
    const currentTask = catalogTasks.find(t => String(t.id) === String(selectedTaskId));
    if (!currentTask) return setDraggableBricks([]);
    
    const rawFreq = parseInt(currentTask.frecuencia || 0);
    const freq = rawFreq > 0 ? rawFreq : 0;
    
    let assigned = 0;
    modules.forEach(m => m.assignments.forEach(a => { 
        if (String(a.sub_task_id || a.task_id) === String(selectedTaskId) || String(a.originalTaskId) === String(selectedTaskId)) {
            assigned++; 
        }
    }));
    
    const remaining = Math.max(0, freq - assigned);
    
    if (remaining === 0) {
        setDraggableBricks([]);
        return;
    }

    const taskColor = getColorForTask(currentTask.id);
    const taskTime = currentTask.tiempoPorVez || 0;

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

  const weeklyRows = useMemo(() => {
    if (!activePlanning) return [];
    const groups = {};
    
    modules.forEach(mod => {
      const moduleName = mod.functional_name || mod.name; 
      const key = moduleName ? `named-${moduleName}` : `unnamed-${mod.id}`; 
      
      if (!groups[key]) {
        groups[key] = {
          id: key,
          name: moduleName || 'Sin Nombre',
          duration_hours: mod.duration_hours,
          operator_id: mod.operator_id,
          modulesByDay: Array(7).fill(null),
          originalModules: [] 
        };
      }

      groups[key].originalModules.push(mod);
      
      const dayIndex = getDayIndexFromDate(activePlanning.date_from, mod.scheduled_date);
      if (dayIndex >= 0 && dayIndex <= 6) {
        groups[key].modulesByDay[dayIndex] = mod;
      }
    });
    
    return Object.values(groups);
  }, [modules, activePlanning]);

  const toggleRowCollapse = (rowId) => {
    setCollapsedRows(prev => ({ ...prev, [rowId]: !prev[rowId] }));
  };

  const handleDragStart = (e, brick) => {
    e.dataTransfer.setData('application/json', JSON.stringify(brick));
  };

  const handleCreateWeeklyRow = async () => {
      if (!creatingMod?.name?.trim()) return alert("Por favor, ingresá un nombre para la semana (Ej: Turno Mañana).");
      
      try {
        const promises = dias.map((_, i) => 
            apiClient.post(`/work-modules`, {
                planning_id: activePlanning.id,
                functional_name: creatingMod.name.trim(), 
                scheduled_date: getDateForDayIndex(activePlanning.date_from, i),
                duration_hours: parseInt(creatingMod.hours),
                operator_id: creatingMod.operator_id ? parseInt(creatingMod.operator_id) : null
            })
        );
        
        await Promise.all(promises);
        setCreatingMod(null);
        fetchData(true); 
      } catch (err) { alert("Error al crear la semana de módulos."); }
  };

  const deleteWeeklyRow = async (row) => {
    if (!window.confirm(`¿Eliminar la fila "${row.name}"? Las tareas volverán al banco de origen.`)) return;
    
    const idsToDelete = row.originalModules.map(m => m.id);
    setModules(prev => prev.filter(m => !idsToDelete.includes(m.id))); 
    
    try {
      const assignmentDeletions = [];
      row.originalModules.forEach(mod => {
          mod.assignments?.forEach(a => assignmentDeletions.push(apiClient.delete(`/assignments/${a.id}`)));
      });
      await Promise.all(assignmentDeletions);
      await Promise.all(row.originalModules.map(m => apiClient.delete(`/work-modules/${m.id}`)));
      fetchData(true); 
    } catch (err) {
      alert("Error al borrar la semana o sus tareas asociadas.");
      fetchData(true);
    }
  };

  const handleAssignWeeklyOperator = async (row, operatorId) => {
    const idsToUpdate = row.originalModules.map(m => m.id);
    setModules(prev => prev.map(m => idsToUpdate.includes(m.id) ? { ...m, operator_id: parseInt(operatorId) || null } : m));
    
    try {
      await Promise.all(row.originalModules.map(m => 
          apiClient.patch(`/work-modules/${m.id}`, { operator_id: operatorId ? parseInt(operatorId) : null })
      ));
    } catch (err) {
      alert("Error asignando operario a la semana.");
      fetchData(true); 
    }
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

  const handleSaveOrder = async (moduleId) => {
    const liveModule = modules.find(m => m.id === moduleId);
    if (!liveModule) return;

    const orderedIds = liveModule.assignments.map(a => a.id);
    setIsSavingOrder(true);

    try {
        await apiClient.put(`/work-modules/${moduleId}/reorder`, { ordered_assignment_ids: orderedIds });
        setZoomedModule(null); 
    } catch (err) { alert("Error al guardar el nuevo orden."); } finally { setIsSavingOrder(false); }
  };

  const handleDrop = async (e, targetModuleId) => {
    e.preventDefault();
    const brickDataString = e.dataTransfer.getData('application/json');
    if (!brickDataString) return;
    const brick = JSON.parse(brickDataString);
    const target = modules.find(m => m.id === targetModuleId);

    const tempId = `temp-${Date.now()}`;
    const tempTask = {
        id: tempId,
        task_id: brick.originalTaskId, 
        sub_task_id: brick.originalTaskId, 
        originalTaskId: brick.originalTaskId,
        task_name: brick.fullName,
        name: brick.name,
        time: brick.time,
        color: brick.color 
    };

    setModules(prev => prev.map(mod => mod.id === targetModuleId ? { ...mod, assignments: [...mod.assignments, tempTask] } : mod));

    try {
      const payload = { task_id: brick.originalTaskId };
      if (target.operator_id) { payload.operator_id = parseInt(target.operator_id); }

      const res = await apiClient.post(`/work-modules/${targetModuleId}/assignments`, payload);
      
      const dbAssignment = res.data?.data || res.data;
      setModules(prev => prev.map(mod => {
          if (mod.id === targetModuleId) {
              return {
                  ...mod,
                  assignments: mod.assignments.map(a => a.id === tempId ? { 
                      ...a, id: dbAssignment.id, task_id: brick.originalTaskId, sub_task_id: brick.originalTaskId, color: getColorForTask(brick.originalTaskId) 
                  } : a)
              };
          }
          return mod;
      }));
    } catch (err) { 
      const errorMsg = err.response?.data?.details?.operator_id?.[0] || err.response?.data?.message || err.message;
      alert(`Error al asignar: ${errorMsg}`); 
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
            <div className="bg-white p-6 rounded-xl shadow-sm text-center"><p className="mb-4 text-gray-500">No hay ninguna planificación seleccionada.</p><button onClick={onBack} className="text-blue-500 font-bold hover:underline">← Volver</button></div>
        </div>
      );
  }

  return (
    <div className="h-[calc(100vh-8rem)] flex flex-col p-2 bg-gray-50 overflow-hidden">
      <div className="flex justify-between items-center mb-3 px-2">
        <div><h2 className="text-xl font-black text-gray-800 flex items-center gap-2"><button onClick={onBack} className="text-gray-300 hover:text-black">←</button> Tetris Operativo</h2><p className="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{activePlanning.name}</p></div>
        <div className="flex gap-2">
            <button onClick={() => setCreatingMod({ hours: 8, name: '' })} className="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs font-black shadow-sm transition-all">+ Semana de 8hs</button>
            <button onClick={() => setCreatingMod({ hours: 4, name: '' })} className="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded-lg text-xs font-black shadow-sm transition-all">+ Semana de 4hs</button>
        </div>
      </div>

      {creatingMod && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
            <div className="bg-white p-5 rounded-xl shadow-2xl w-full max-w-sm border border-gray-100">
                <h3 className="text-md font-black text-gray-800 mb-4">Configurar Fila Semanal de {creatingMod.hours}h</h3>
                <div className="space-y-3">
                    <div>
                        <label className="text-[10px] font-black text-gray-400 uppercase block mb-1">Nombre del Turno</label>
                        <input type="text" placeholder="Ej: Repaso sanitarios diurno" className="w-full p-2 bg-gray-50 border border-gray-200 rounded text-sm font-bold outline-none focus:border-blue-500" value={creatingMod.name || ''} onChange={(e) => setCreatingMod({...creatingMod, name: e.target.value})} autoFocus />
                    </div>
                    <div>
                        <label className="text-[10px] font-black text-gray-400 uppercase block mb-1">Operario (Opcional)</label>
                        <select className="w-full p-2 bg-gray-50 border border-gray-200 rounded text-sm font-bold outline-none" value={creatingMod.operator_id || ''} onChange={(e) => setCreatingMod({...creatingMod, operator_id: e.target.value})}>
                            <option value="">-- Sin asignar todavía --</option>
                            {operators.map(op => <option key={op.id} value={op.id}>{op.name}</option>)}
                        </select>
                    </div>
                </div>
                <div className="flex gap-2 mt-5">
                    <button onClick={() => setCreatingMod(null)} className="flex-1 py-2 text-xs text-gray-400 hover:text-gray-600 font-bold transition-colors">Cancelar</button>
                    <button onClick={handleCreateWeeklyRow} className="flex-1 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded shadow-md transition-all">Crear Semana</button>
                </div>
            </div>
        </div>
      )}

      <div className="flex flex-1 gap-3 overflow-hidden">
        
        {/* BARRA LATERAL */}
        <aside className="w-56 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-col overflow-hidden shrink-0">
          <div className="p-3 bg-gray-50 border-b border-gray-200 z-30">
            <label className="text-[9px] font-black text-gray-500 uppercase mb-1.5 block tracking-widest">Catálogo</label>
            <SearchableSelect options={catalogTasks.map(t => ({ value: t.id, label: t.task_name || t.name }))} value={selectedTaskId} onChange={setSelectedTaskId} />
          </div>
          <div className="p-3 flex-1 overflow-y-auto">
            <p className="text-[9px] text-gray-400 font-black uppercase mb-2 tracking-widest">Pendientes</p>
            <div className="grid grid-cols-2 gap-2">
                {draggableBricks.length === 0 ? (
                    <div className="col-span-2 text-center py-4">
                        <span className="text-xl mb-1 block">✅</span>
                        <p className="text-[10px] font-bold text-gray-400">Todo asignado.</p>
                    </div>
                ) : (
                    draggableBricks.map(b => (
                        <div 
                            key={b.id} 
                            draggable 
                            onDragStart={(e) => handleDragStart(e, b)} 
                            className="rounded shadow-sm cursor-grab active:cursor-grabbing text-white flex flex-col items-center justify-center hover:brightness-110 transition-all border border-black/10 py-1"
                            style={{ backgroundColor: b.color, height: '45px' }}
                            title={`${b.fullName} (${b.time} min)`}
                        >
                            <div className="flex justify-between w-full px-1">
                                <span className="text-[8px] font-black opacity-75">{b.rep}</span>
                                <span className="text-[8px] font-bold opacity-80">⏱ {b.time}m</span>
                            </div>
                            <span className="text-[10px] font-black tracking-tight drop-shadow-md leading-none">{b.name}</span>
                        </div>
                    ))
                )}
            </div>
          </div>
        </aside>

        {/* ÁREA PRINCIPAL */}
        <main className="flex-1 overflow-auto bg-gray-100/50 rounded-xl border border-gray-200 shadow-inner p-2">
            {weeklyRows.length === 0 && <div className="text-center py-10 text-gray-400 font-bold italic text-sm">No hay turnos creados. Generá una semana arriba a la derecha.</div>}
            
            <div className="flex flex-col gap-3 min-w-[900px]">
                <div className="flex ml-44 bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden sticky top-0 z-20">
                    {dias.map((dia, idx) => (
                        <div key={dia} className="flex-1 py-1.5 text-center border-r border-gray-100 last:border-0">
                            <h4 className="font-black text-gray-800 text-[11px] uppercase">{dia}</h4>
                            <span className="text-[9px] font-bold text-gray-400">{getDateForDayIndex(activePlanning.date_from, idx).slice(-5)}</span>
                        </div>
                    ))}
                </div>

                {/* Filas de Turnos */}
                {weeklyRows.map(row => {
                    const isCollapsed = collapsedRows[row.id];
                    const is4Hours = row.duration_hours === 4;
                    // --- AQUÍ APLICAMOS EL COLOR AZUL EN VEZ DEL NEGRO PARA EL TURNO DE 8H ---
                    const rowBgColor = is4Hours ? 'bg-green-700' : 'bg-blue-600';
                    const badgeTextColor = is4Hours ? 'text-green-200' : 'text-blue-200';
                    
                    return (
                    <div key={row.id} className="flex bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden group/row transition-all">
                        {/* PANEL LATERAL DE LA FILA (COLOR DINÁMICO) */}
                        <div className={`w-44 flex flex-col justify-between shrink-0 overflow-hidden relative border-r border-gray-200 ${rowBgColor}`}>
                            <div className="p-3 z-10 relative">
                                <div className="flex justify-between items-start mb-1">
                                    <h5 className="font-black text-white text-sm leading-tight break-words pr-1" title={row.name}>{row.name}</h5>
                                    <button onClick={() => toggleRowCollapse(row.id)} className="text-white/40 hover:text-white bg-white/10 rounded p-0.5 transition-colors">
                                        <svg className={`w-3 h-3 transition-transform ${isCollapsed ? '-rotate-90' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
                                    </button>
                                </div>
                                <p className={`text-[9px] font-black uppercase tracking-widest mb-2 ${badgeTextColor}`}>Turno {row.duration_hours}H</p>
                                
                                <div className="bg-black/20 rounded p-1.5 border border-white/10">
                                    <select
                                        value={row.operator_id || ''}
                                        onChange={(e) => handleAssignWeeklyOperator(row, e.target.value)}
                                        className="w-full text-[10px] font-black text-white bg-transparent outline-none cursor-pointer truncate appearance-none hover:text-white/70 transition-colors"
                                    >
                                        <option value="" className="text-gray-500">Sin Operario</option>
                                        {operators.map(op => <option key={op.id} value={op.id} className="text-gray-800">{op.name}</option>)}
                                    </select>
                                </div>
                            </div>
                            <button onClick={() => deleteWeeklyRow(row)} className="w-full py-1.5 bg-red-500/10 text-red-400 text-[9px] font-black uppercase hover:bg-red-500 hover:text-white transition-colors z-10 relative">
                                Eliminar
                            </button>
                        </div>
                        
                        {!isCollapsed ? (
                            <div className="flex-1 flex divide-x divide-gray-100">
                                {row.modulesByDay.map((mod, idx) => {
                                    if (!mod) return <div key={idx} className="flex-1 bg-gray-50 flex items-center justify-center p-2 text-center text-[9px] font-bold text-gray-300">Fuera de rango</div>;

                                    // AQUÍ SE CALCULA LA ALTURA EXACTA (4hs será exactamente la mitad de 8hs)
                                    const moduleHeightPixels = (mod.duration_hours * 60) * PIXELS_PER_MINUTE;
                                    const usedMinutes = mod.assignments.reduce((acc, a) => acc + (a.time || 0), 0);
                                    const isOverbooked = usedMinutes > (mod.duration_hours * 60);

                                    return (
                                    <div 
                                        key={mod.id} 
                                        onDragOver={e => e.preventDefault()} 
                                        onDrop={e => handleDrop(e, mod.id)} 
                                        className={`flex-1 flex flex-col transition-colors relative ${isOverbooked ? 'bg-red-50' : 'hover:bg-blue-50/30'}`}
                                    >
                                        <div className={`p-1 flex justify-between items-center ${isOverbooked ? 'bg-red-500 text-white' : 'bg-gray-100 border-b border-gray-200'}`}>
                                            <span className={`text-[8px] font-bold ${isOverbooked ? '' : 'text-gray-500'}`}>⏱ {Math.round(usedMinutes)}/{mod.duration_hours * 60}</span>
                                            <button onClick={() => setZoomedModule(mod)} className={`opacity-0 group-hover/row:opacity-100 transition-opacity p-0.5 rounded ${isOverbooked ? 'hover:bg-white/20' : 'hover:bg-gray-300 text-gray-500'}`} title="Zoom Día">
                                                <svg className="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                            </button>
                                        </div>
                                        
                                        <div 
                                            className="p-1 flex flex-col gap-1 overflow-y-auto"
                                            style={{ height: `${moduleHeightPixels}px` }}
                                        >
                                            {mod.assignments.map(a => (
                                                <div 
                                                    key={a.id} 
                                                    className="group/task relative text-white rounded shadow-sm flex flex-col justify-center px-1 border border-black/10 hover:brightness-110 transition-all overflow-hidden shrink-0"
                                                    style={{ 
                                                        backgroundColor: a.color || '#3b82f6', 
                                                        height: `${(a.time || 0) * PIXELS_PER_MINUTE}px`, 
                                                        minHeight: '18px' 
                                                    }}
                                                    title={`${a.task_name} (${a.time} min)`}
                                                >
                                                    <div className="flex justify-between items-center w-full">
                                                        <span className="text-[8px] font-black truncate drop-shadow-md leading-none">{a.name}</span>
                                                        <button onClick={() => removeAssignedTask(mod.id, a.id)} className="opacity-0 group-hover/task:opacity-100 text-white hover:text-red-200 transition-opacity ml-1 bg-black/20 rounded p-0.5 shrink-0"><svg className="w-2 h-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                )})}
                            </div>
                        ) : (
                            <div className="flex-1 bg-gray-50 flex items-center justify-center border-l border-gray-200/50">
                                <span className="text-xs text-gray-400 font-bold italic tracking-wide">
                                    Semana colapsada (Desplegar para editar tareas)
                                </span>
                            </div>
                        )}
                    </div>
                )})}
            </div>
        </main>
      </div>

      {zoomedModule && (() => {
        const liveModule = modules.find(m => m.id === zoomedModule.id) || zoomedModule;
        const opName = operators.find(o => String(o.id) === String(liveModule.operator_id))?.name || "Sin Asignar";

        return (
        <div className="fixed inset-0 bg-black/80 backdrop-blur-sm z-[110] flex items-center justify-center p-4">
            <div className="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
                <div className="p-4 border-b bg-gray-50 flex justify-between items-center">
                    <div>
                        <h3 className="text-lg font-black text-gray-800 truncate" title={liveModule.name}>{liveModule.name}</h3>
                        <p className="text-[10px] font-bold text-gray-500 uppercase tracking-widest">{liveModule.scheduled_date} • {opName}</p>
                    </div>
                    <button onClick={() => setZoomedModule(null)} className="p-2 bg-white hover:bg-gray-200 rounded-full shadow-sm transition-colors text-gray-500">✕</button>
                </div>
                <div className="p-4 overflow-y-auto space-y-2 flex-1 bg-gray-100/50">
                    {liveModule.assignments.map((a, i) => (
                        <div key={a.id} className="flex items-center justify-between p-3 bg-white border border-gray-200 shadow-sm rounded-xl group hover:border-blue-300 transition-colors">
                            <div className="flex items-center gap-3">
                                <span className="w-6 h-6 text-white text-[10px] font-black flex items-center justify-center rounded shadow-sm" style={{ backgroundColor: a.color || '#3b82f6' }}>{i+1}</span>
                                <div>
                                    <span className="font-black text-gray-800 block text-sm leading-none">{a.task_name}</span>
                                    <span className="text-[10px] font-bold text-gray-400">Duración: {a.time}m</span>
                                </div>
                            </div>
                            <div className="flex gap-1 opacity-30 group-hover:opacity-100 transition-opacity">
                                <button onClick={() => moveTask(liveModule.id, a.id, 'up')} className="p-1.5 hover:bg-gray-200 text-gray-600 rounded transition-colors disabled:opacity-20" disabled={i === 0}>▲</button>
                                <button onClick={() => moveTask(liveModule.id, a.id, 'down')} className="p-1.5 hover:bg-gray-200 text-gray-600 rounded transition-colors disabled:opacity-20" disabled={i === liveModule.assignments.length - 1}>▼</button>
                            </div>
                        </div>
                    ))}
                    {liveModule.assignments.length === 0 && <p className="text-center text-gray-400 py-6 font-bold italic text-xs">Día sin tareas.</p>}
                </div>
                <div className="p-4 border-t bg-white">
                    <button 
                        onClick={() => handleSaveOrder(liveModule.id)} 
                        disabled={isSavingOrder}
                        className={`w-full py-2.5 text-white text-sm font-black tracking-wide rounded-xl shadow-sm transition-colors flex justify-center items-center ${isSavingOrder ? 'bg-gray-400 cursor-not-allowed' : 'bg-gestiona-dark hover:bg-black'}`}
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
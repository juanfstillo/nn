import { useState } from 'react';

export const Tetris = () => {
  // Estado simulado para la vista
  const [selectedTask, setSelectedTask] = useState('1');
  
  // Simulamos las repeticiones "sueltas" (El banco de tareas de la izquierda)
  const [unassignedTasks] = useState([
    { id: 1, rep: 'R-1', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
    { id: 2, rep: 'R-2', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
    { id: 3, rep: 'R-3', name: 'BARR', time: 120, color: '#3b82f6', fullName: 'Barrido General' },
  ]);

  // Simulamos los módulos creados (El lado derecho)
  const [modules] = useState([
    {
      id: 1,
      type: 8, // 8 horas
      name: '1 de 8h',
      assignedOperator: 'Juan Perez',
      stats: { used: 6, total: 56, percentage: 10 },
      // Simulamos la grilla de días con algunas tareas ya "soltadas"
      schedule: {
        'Lu': [{ id: 4, rep: 'R-1', name: 'TRAP', time: 60, color: '#10b981' }],
        'Ma': [],
        'Mi': [{ id: 5, rep: 'R-2', name: 'TRAP', time: 60, color: '#10b981' }],
        'Ju': [],
        'Vi': [{ id: 6, rep: 'R-1', name: 'LAVA', time: 240, color: '#8b5cf6' }],
        'Sa': [], // Sábado es medio día en modulo 8h
        'Do': []  // Domingo no se trabaja
      }
    }
  ]);

  const dias = ['Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa', 'Do'];

  return (
    <div className="h-[calc(100vh-8rem)] flex flex-col animate-fade-in">
      {/* Cabecera del Tetris */}
      <div className="flex justify-between items-center mb-4">
        <div>
          <h2 className="text-2xl font-bold text-gestiona-dark flex items-center gap-2">
            <svg className="w-6 h-6 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" /></svg>
            Expendedor Operativo (Tetris)
          </h2>
          <p className="text-sm text-gray-500">Programa repeticiones arrastrando al calendario.</p>
        </div>
        <div className="flex items-center gap-3">
          <span className="font-bold text-sm text-gray-600">Agregar Módulo:</span>
          <button className="px-3 py-1.5 bg-blue-600 text-white font-bold rounded shadow-sm hover:bg-blue-700 transition-colors">+8h</button>
          <button className="px-3 py-1.5 bg-gray-500 text-white font-bold rounded shadow-sm hover:bg-gray-600 transition-colors">+4h</button>
          <div className="ml-4 pl-4 border-l border-gray-300">
            <button className="px-4 py-2 bg-gestiona-dark text-white font-bold rounded hover:bg-black transition-colors">Guardar Asignaciones</button>
          </div>
        </div>
      </div>

      <div className="flex flex-1 gap-4 overflow-hidden">
        
        {/* --- COLUMNA IZQUIERDA: Banco de Tareas --- */}
        <div className="w-1/3 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-col overflow-hidden">
          <div className="p-4 border-b border-gray-100 bg-gray-50">
            <label className="block text-xs font-bold text-gray-500 uppercase mb-1">Seleccionar Tarea</label>
            <select 
              value={selectedTask}
              onChange={(e) => setSelectedTask(e.target.value)}
              className="w-full px-3 py-2 border border-gray-300 rounded text-sm font-bold text-gestiona-dark focus:outline-none focus:border-gestiona-green"
            >
              <option value="1">1 - Barrido General (PB - Hall)</option>
              <option value="2">2 - Trapeado (PB - Hall)</option>
            </select>
          </div>

          <div className="p-4">
            {/* Mini tabla de info */}
            <div className="grid grid-cols-4 gap-2 text-center bg-gray-100 p-2 rounded text-[10px] font-bold text-gray-500 uppercase tracking-wide mb-4">
              <div>Sup (m2) <br/><span className="text-gestiona-dark text-xs">1700</span></div>
              <div>Tpo (min) <br/><span className="text-gestiona-dark text-xs">120</span></div>
              <div>Rep/Mes <br/><span className="text-gestiona-dark text-xs">12</span></div>
              <div>Por Asignar <br/><span className="text-gestiona-red text-xs">3</span></div>
            </div>

            {/* Cuadraditos listos para arrastrar */}
            <div className="border-2 border-dashed border-gray-200 rounded-lg p-4 bg-gray-50 min-h-[200px] flex flex-wrap gap-2 content-start">
              {unassignedTasks.map((task) => (
                <div 
                  key={task.id} 
                  className="w-16 h-16 rounded cursor-grab shadow-sm text-white flex flex-col items-center justify-center hover:scale-105 transition-transform"
                  style={{ backgroundColor: task.color }}
                  title={task.fullName}
                >
                  <span className="text-[10px] font-black">{task.rep}</span>
                  <span className="text-sm font-bold leading-tight">{task.name}</span>
                  <span className="text-[9px] opacity-80">{task.time}m</span>
                </div>
              ))}
            </div>
          </div>
        </div>

        {/* --- COLUMNA DERECHA: Calendarios (Módulos) --- */}
        <div className="w-2/3 overflow-y-auto pr-2 space-y-4">
          {modules.map((module) => (
            <div key={module.id} className="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
              
              {/* Header del Módulo */}
              <div className="p-3 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <div className="flex items-center gap-2">
                  <span className="px-3 py-1 bg-blue-600 text-white text-sm font-bold rounded-full">{module.name}</span>
                  <span className={`px-3 py-1 text-sm font-bold rounded-full ${module.stats.percentage > 90 ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'}`}>
                    {module.stats.used}h / {module.stats.total}h ({module.stats.percentage}%)
                  </span>
                </div>
                <button className="text-gray-400 hover:text-red-500 transition-colors p-1">
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </button>
              </div>

              {/* Fila Operario */}
              <div className="px-4 py-2 border-b border-gray-100 flex items-center gap-2 text-sm">
                <span className="font-bold text-gray-500">👤 Operario:</span>
                <span className="px-2 py-1 bg-green-50 text-gestiona-green-dark border border-green-200 font-bold rounded text-xs flex items-center gap-2 cursor-pointer hover:bg-green-100">
                  {module.assignedOperator}
                  <span className="text-red-400 hover:text-red-600 font-black">×</span>
                </span>
              </div>

              {/* Grilla Semanal */}
              <div className="grid grid-cols-7 divide-x divide-gray-200 text-xs">
                {/* Cabeceras de días */}
                {dias.map(dia => (
                  <div key={`head-${dia}`} className="p-2 bg-gray-100 text-center font-bold text-gray-600 uppercase border-b border-gray-200">
                    {dia}
                  </div>
                ))}
                
                {/* Zonas de Drop (Celdas) */}
                {dias.map(dia => {
                  // Lógica visual de fondo según el día (Domingo gris, Sábado mitad)
                  let bgClass = "bg-white";
                  if (dia === 'Do') bgClass = "bg-gray-200";
                  if (dia === 'Sa' && module.type === 8) bgClass = "bg-gradient-to-b from-white from-50% to-gray-200 to-50%";

                  const dayTasks = module.schedule[dia];
                  const usedTime = dayTasks.reduce((acc, t) => acc + t.time, 0);
                  const availableTime = (module.type === 8 ? 480 : 240) - usedTime;

                  return (
                    <div key={`cell-${dia}`} className={`min-h-[120px] p-1 flex flex-col ${bgClass}`}>
                      {/* Tareas ya asignadas */}
                      <div className="flex-1 space-y-1">
                        {dayTasks.map(t => (
                          <div 
                            key={t.id} 
                            className="relative w-full rounded text-white flex flex-col items-center justify-center py-1 group shadow-sm border border-black/10"
                            style={{ backgroundColor: t.color }}
                          >
                            <span className="text-[9px] font-black">{t.rep}</span>
                            <span className="text-[11px] font-bold leading-tight">{t.name}</span>
                            <span className="text-[8px] opacity-80">{t.time}m</span>
                            
                            {/* Botones de acción on hover (Ocultos por defecto) */}
                            <button className="absolute -top-1 -right-1 bg-red-500 rounded-full w-4 h-4 text-[10px] flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">×</button>
                          </div>
                        ))}
                      </div>

                      {/* Info de tiempo restante al fondo */}
                      {dia !== 'Do' && (
                        <div className="text-[10px] text-center text-gray-400 font-bold mt-2 pt-1 border-t border-gray-200/50">
                          {availableTime > 0 ? `${availableTime} min libres` : <span className="text-gestiona-green">DÍA COMPLETO</span>}
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>

            </div>
          ))}
        </div>

      </div>
    </div>
  );
};
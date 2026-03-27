import { useState } from 'react';

// Sub-componente: El Gráfico de Velocímetro (Gauge) en SVG puro
const Gauge = ({ title, percentage, min, max, details }) => {
  const radius = 40;
  const circumference = Math.PI * radius; // ~125.6
  // Calculamos cuánto del círculo pintar
  const strokeDashoffset = circumference - (percentage / 100) * circumference;
  
  // Lógica de colores (Rojo < 60, Amarillo < 80, Verde >= 80)
  let colorClass = "text-gestiona-green-dark"; // Verde por defecto
  if (percentage < 60) colorClass = "text-gestiona-red"; // Rojo
  else if (percentage < 80) colorClass = "text-yellow-500"; // Amarillo

  return (
    <div className="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex flex-col items-center hover:shadow-md transition-shadow">
      <h4 className="text-xs font-bold text-gray-500 mb-6 h-8 text-center uppercase tracking-wide w-full leading-tight">
        {title}
      </h4>
      
      <div className="relative w-48 h-28">
        {/* SVG del medio círculo */}
        <svg viewBox="0 0 100 50" className="w-full h-full overflow-visible drop-shadow-sm">
          {/* Fondo gris del arco */}
          <path 
            d="M 10 50 A 40 40 0 0 1 90 50" 
            fill="none" 
            stroke="#f3f4f6" 
            strokeWidth="12" 
            strokeLinecap="round" 
          />
          {/* Barra de progreso de color */}
          <path 
            d="M 10 50 A 40 40 0 0 1 90 50" 
            fill="none" 
            className={`transition-all duration-1000 ease-out stroke-current ${colorClass}`}
            strokeWidth="12" 
            strokeLinecap="round" 
            strokeDasharray={circumference}
            strokeDashoffset={strokeDashoffset}
          />
        </svg>
        
        {/* Porcentaje en el centro */}
        <div className="absolute bottom-0 left-0 w-full text-center flex flex-col items-center justify-end h-full pb-1">
          <span className="text-4xl font-black text-gestiona-dark">{percentage}%</span>
        </div>
        
        {/* Valores Mínimo y Máximo a los lados */}
        <div className="absolute bottom-[-5px] left-3 text-sm font-bold text-gray-400">{min}</div>
        <div className="absolute bottom-[-5px] right-3 text-sm font-bold text-gray-400">{max}</div>
      </div>

      {/* Detalles extra (como los que tenías en el módulo de 8hs) */}
      {details && (
        <div className="mt-6 w-full pt-3 border-t border-gray-100 grid grid-cols-3 gap-1 text-center">
          <div>
            <p className="text-[9px] uppercase font-bold text-gray-400">Cantidad</p>
            <p className="text-xs font-bold text-gray-700">{details.cantidad}</p>
          </div>
          <div>
            <p className="text-[9px] uppercase font-bold text-gray-400">Promedio</p>
            <p className="text-xs font-bold text-gray-700">{details.promedio}%</p>
          </div>
          <div>
            <p className="text-[9px] uppercase font-bold text-gray-400">Máximo</p>
            <p className="text-xs font-bold text-gray-700">{details.maximo}%</p>
          </div>
        </div>
      )}
    </div>
  );
};

export const Indicators = () => {
  // Filtros superiores
  const [empresa, setEmpresa] = useState('Coca Cola');
  const [periodo, setPeriodo] = useState('Enero');

  return (
    <div className="max-w-7xl mx-auto space-y-8 animate-fade-in">
      
      {/* Cabecera y Filtros */}
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-xl shadow-sm border border-gray-100">
        <div>
          <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Indicadores</h2>
          <p className="text-gray-500">Métricas de planificación, programación y ejecución.</p>
        </div>
        
        <div className="flex gap-4">
          <div>
            <label className="block text-xs font-bold text-gray-500 uppercase mb-1">Empresa</label>
            <select 
              value={empresa}
              onChange={(e) => setEmpresa(e.target.value)}
              className="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gestiona-dark focus:outline-none focus:border-gestiona-green bg-gray-50 min-w-[150px]"
            >
              <option>Coca Cola</option>
              <option>Planner S.A.</option>
              <option>TechCorp</option>
            </select>
          </div>
          <div>
            <label className="block text-xs font-bold text-gray-500 uppercase mb-1">Período</label>
            <select 
              value={periodo}
              onChange={(e) => setPeriodo(e.target.value)}
              className="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gestiona-dark focus:outline-none focus:border-gestiona-green bg-gray-50 min-w-[150px]"
            >
              <option>Enero</option>
              <option>Febrero</option>
              <option>Marzo</option>
            </select>
          </div>
        </div>
      </div>

      {/* SECCIÓN 1: PLANIFICACIÓN */}
      <div>
        <h3 className="text-lg font-black text-gestiona-dark uppercase tracking-wider mb-4 flex items-center gap-2">
          <span className="w-2 h-6 bg-gestiona-green rounded-full"></span>
          Planificación
        </h3>
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          <Gauge title="1 - Tareas Programadas vs Validadas" percentage={53} min={8} max={17} />
        </div>
      </div>

      {/* SECCIÓN 2: PROGRAMACIÓN Y ASIGNACIÓN */}
      <div>
        <h3 className="text-lg font-black text-gestiona-dark uppercase tracking-wider mb-4 flex items-center gap-2">
          <span className="w-2 h-6 bg-blue-500 rounded-full"></span>
          Programación y Asignación de Tareas
        </h3>
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
          <Gauge title="3.1 - Tareas Programadas" percentage={70} min={43} max={80} />
          <Gauge title="3.2 - Total de Programación Mensual" percentage={70} min={43} max={80} />
          <Gauge 
            title="3.3 - Módulo de 8 HS" 
            percentage={70} 
            min={1} 
            max={15} 
            details={{ cantidad: 2, promedio: 7, maximo: 15 }}
          />
          <Gauge 
            title="3.4 - Módulo de 8 HS" 
            percentage={70} 
            min={43} 
            max={80} 
            details={{ cantidad: 2, promedio: 7, maximo: 15 }}
          />
        </div>
      </div>

      {/* SECCIÓN 3: EJECUCIÓN */}
      <div>
        <h3 className="text-lg font-black text-gestiona-dark uppercase tracking-wider mb-4 flex items-center gap-2">
          <span className="w-2 h-6 bg-purple-500 rounded-full"></span>
          Ejecución
        </h3>
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
          <Gauge title="4 - % Tareas Cumplidas en Total / Parcial Mes" percentage={70} min={43} max={80} />
          <Gauge title="5 - % Tareas Cumplidas en el Día" percentage={70} min={43} max={80} />
          <Gauge title="6 - % Tareas Correctivas en el Parcial del Mes" percentage={70} min={43} max={80} />
        </div>
      </div>

    </div>
  );
};
import { useState } from 'react';

export const PlanImport = () => {
  const [jsonInput, setJsonInput] = useState('');
  const [loading, setLoading] = useState(false);
  
  // Estados para cada etapa del flujo
  const [validationResult, setValidationResult] = useState(null);
  const [previewData, setPreviewData] = useState(null);
  const [normalizeData, setNormalizeData] = useState(null);
  
  // Estado para errores generales (HTTP 422, 500, etc.)
  const [httpError, setHttpError] = useState(null);

  // Helper para hacer las llamadas POST
  const executeStep = async (endpoint, setter) => {
    try {
      setLoading(true);
      setHttpError(null);
      
      // Validamos que sea un JSON válido antes de mandarlo
      const parsedPayload = JSON.parse(jsonInput);


      const response = await fetch(`${import.meta.env.VITE_API_URL}/api/planner/${endpoint}`, {
        method: 'POST',
        headers: { 
          'Content-Type': 'application/json',
          'Accept': 'application/json' // <-- ¡ESTA ES LA LÍNEA MÁGICA!
        },
        body: JSON.stringify(parsedPayload)
      });

      const json = await response.json();

      if (!response.ok) {
        // Manejo de errores de Laravel (ej. 422) [cite: 92]
        throw new Error(json.error?.message || 'Error en la petición');
      }

      // Guardamos el resultado exitoso
      setter(json.data);

    } catch (err) {
      if (err instanceof SyntaxError) {
        setHttpError('El texto ingresado no es un JSON válido.');
      } else {
        setHttpError(err.message);
      }
    } finally {
      setLoading(false);
    }
  };

  const resetFlow = () => {
    setValidationResult(null);
    setPreviewData(null);
    setNormalizeData(null);
    setHttpError(null);
  };

  return (
    <div className="space-y-6 max-w-5xl mx-auto">
      <div>
        <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Importador de Planes</h2>
        <p className="text-gray-500">Valida y previsualiza la estructura de los documentos antes de ingestarlos.</p>
      </div>

      {httpError && (
        <div className="p-4 bg-red-50 border-l-4 border-gestiona-red text-gestiona-red rounded-md shadow-sm font-medium">
          Error: {httpError}
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        {/* COLUMNA IZQUIERDA: Ingreso del JSON */}
        <div className="bg-white p-6 shadow-sm border border-gray-200 rounded-xl flex flex-col h-[600px]">
          <div className="flex justify-between items-center mb-4">
            <h3 className="font-bold text-gestiona-dark">Payload Original (JSON)</h3>
            <button onClick={() => setJsonInput('{\n  "companyName": "Ejemplo S.A.",\n  "sectors": []\n}')} className="text-xs text-gestiona-green-dark hover:underline font-bold">
              Cargar Ejemplo
            </button>
          </div>
          <textarea
            value={jsonInput}
            onChange={(e) => {
              setJsonInput(e.target.value);
              resetFlow(); // Si el usuario edita, reseteamos los resultados
            }}
            placeholder="Pega aquí el JSON proveniente de Planner..."
            className="flex-1 w-full bg-gray-50 border border-gray-200 rounded-md p-4 text-sm font-mono text-gray-700 focus:outline-none focus:border-gestiona-green focus:ring-1 focus:ring-gestiona-green resize-none"
          />
          <div className="mt-4">
            <button
              onClick={() => executeStep('validate', setValidationResult)}
              disabled={!jsonInput || loading}
              className="w-full py-3 bg-gestiona-dark text-white font-bold rounded-lg hover:bg-black transition-colors disabled:opacity-50 flex justify-center items-center gap-2"
            >
              {loading ? 'Procesando...' : '1. Validar Estructura'}
            </button>
          </div>
        </div>

        {/* COLUMNA DERECHA: Resultados del flujo */}
        <div className="space-y-4 h-[600px] overflow-y-auto pr-2">
          
          {/* PASO 1: Resultado de la Validación [cite: 74, 91] */}
          {validationResult && (
            <div className={`p-5 rounded-xl border ${validationResult.is_valid ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200'}`}>
              <h4 className={`font-bold text-lg mb-2 flex items-center gap-2 ${validationResult.is_valid ? 'text-green-800' : 'text-red-800'}`}>
                {validationResult.is_valid ? '✅ Estructura Válida' : '❌ Errores de Estructura'}
              </h4>
              
              {!validationResult.is_valid && validationResult.errors?.map((err, i) => (
                <p key={i} className="text-sm text-red-600 mb-1">• {err.message} <span className="text-xs opacity-70">({err.code})</span></p>
              ))}

              {validationResult.warnings?.map((warn, i) => (
                <p key={i} className="text-sm text-yellow-700 mt-2">⚠️ {warn.message}</p>
              ))}

              {/* Si es válido, habilitamos el siguiente paso */}
              {validationResult.is_valid && (
                <button
                  onClick={() => executeStep('import-preview', setPreviewData)}
                  disabled={loading}
                  className="mt-4 px-4 py-2 bg-white border border-green-300 text-green-800 font-bold rounded shadow-sm hover:bg-green-100 transition-colors w-full"
                >
                  2. Generar Preview de Importación
                </button>
              )}
            </div>
          )}

          {/* PASO 2: Resumen de Importación (import-preview) [cite: 98] */}
          {previewData && (
            <div className="bg-white p-5 rounded-xl border border-gray-200 shadow-sm animate-fade-in-up">
              <h4 className="font-bold text-gestiona-dark mb-4 border-b border-gray-100 pb-2">Resumen del Plan</h4>
              <div className="grid grid-cols-2 gap-4 text-sm mb-4">
                <div>
                  <p className="text-gray-500 font-medium">Empresa</p>
                  <p className="font-bold">{previewData.company?.name || 'N/A'}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium">Contacto</p>
                  <p className="font-bold">{previewData.contact?.name || 'N/A'}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium">Sectores</p>
                  <p className="font-bold">{previewData.summary?.sector_count || 0}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium">Tareas</p>
                  <p className="font-bold">{previewData.summary?.task_count || 0}</p>
                </div>
              </div>

              <button
                  onClick={() => executeStep('normalize-preview', setNormalizeData)}
                  disabled={loading}
                  className="mt-2 w-full py-2 bg-blue-50 text-blue-700 font-bold rounded border border-blue-200 hover:bg-blue-100 transition-colors"
                >
                  3. Ver Normalización a BD
              </button>
            </div>
          )}

          {/* PASO 3: Normalización (normalize-preview) [cite: 130] */}
          {normalizeData && (
            <div className="bg-gray-800 p-5 rounded-xl border border-gray-700 shadow-inner text-gray-200 animate-fade-in-up">
              <h4 className="font-bold text-white mb-2 flex items-center gap-2">
                <svg className="w-5 h-5 text-gestiona-green" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                Proyección a Base de Datos
              </h4>
              <p className="text-xs text-gray-400 mb-4">Así se guardarán las entidades en el sistema operativo real:</p>
              
              <div className="space-y-3">
                <div className="p-3 bg-gray-900 rounded">
                  <p className="text-xs font-bold text-gestiona-green uppercase">Company</p>
                  <p className="text-sm">{normalizeData.company?.external_name}</p>
                </div>
                <div className="p-3 bg-gray-900 rounded">
                  <p className="text-xs font-bold text-blue-400 uppercase">Locations ({normalizeData.locations?.length || 0})</p>
                  <ul className="text-sm list-disc list-inside mt-1 text-gray-300">
                    {normalizeData.locations?.map((l, i) => <li key={i}>{l.name}</li>)}
                  </ul>
                </div>
                <div className="p-3 bg-gray-900 rounded">
                  <p className="text-xs font-bold text-purple-400 uppercase">Plan Items ({normalizeData.plan_items?.length || 0})</p>
                  <p className="text-sm mt-1 text-gray-400 italic">... lista de tareas aplanadas ...</p>
                </div>
              </div>
            </div>
          )}

        </div>
      </div>
    </div>
  );
};
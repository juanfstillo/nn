import { useState } from 'react';
import apiClient from '../services/apiClient';

// --- UTILIDAD DE GENERACIÓN DE UUID (Fallback seguro para Frontend) ---
function generateUUID() {
  if (typeof crypto !== 'undefined' && crypto.randomUUID) {
    return crypto.randomUUID();
  }

  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
    const r = Math.random() * 16 | 0;
    const v = c === 'x' ? r : (r & 0x3 | 0x8);
    return v.toString(16);
  });
}

export const PlanImport = () => {
  const [jsonInput, setJsonInput] = useState('');
  const [loading, setLoading] = useState(false);
  
  // Estados para cada etapa del flujo
  const [validationResult, setValidationResult] = useState(null);
  const [previewData, setPreviewData] = useState(null);
  const [normalizeData, setNormalizeData] = useState(null);
  
  // Estado para errores generales
  const [httpError, setHttpError] = useState(null);
  
  // Estado extra para mensaje de éxito de importación
  const [importSuccessMessage, setImportSuccessMessage] = useState(null);

  const executeStep = async (endpoint, setter) => {
      try {
        setLoading(true);
        setHttpError(null);
        setImportSuccessMessage(null);
        
        const parsedPayload = JSON.parse(jsonInput);
        
        // Generación de UUID segura para el frontend [cite: 167, 247]
        const idempotencyKey = generateUUID();

        // Las rutas de previsualización usan /planner/ y la de confirmación usa /plans/ [cite: 56, 160]
        const url = endpoint === 'import' ? '/plans/import' : `/planner/${endpoint}`;

        const response = await apiClient.post(url, parsedPayload, {
          headers: { 
            'Idempotency-Key': idempotencyKey 
          }
        });

        if (typeof setter === 'string') {
          setImportSuccessMessage(setter);
        } else {
          setter(response.data || response);
        }

      } catch (err) {
        if (err instanceof SyntaxError) {
          setHttpError('El texto ingresado no es un JSON válido.');
          return;
        }

        // --- MEJORA: PROCESAMIENTO DE ERRORES 422 (VALIDACIÓN/NORMALIZACIÓN) ---
        if (err.status === 422) {
          // Los errores de importación usan una estructura plana: { message, errors: [] } [cite: 248]
          // Si el apiClient no capturó el sobre .error, buscamos los campos directos
          const backendMessage = err.message || 'Error de validación';
          const detailList = err.errors || err.details?.errors || [];
          
          if (detailList.length > 0) {
            const details = detailList
              .map(e => `${e.message} (Motivo: ${e.keyword})`)
              .join(' | ');
            setHttpError(`Error 422: ${backendMessage}. Detalles: ${details}`);
          } else {
            setHttpError(`Error 422: ${backendMessage}.`);
          }
        } 
        else if (err.status === 409) {
          setHttpError('Conflicto (409): Este plan ya fue procesado anteriormente con esta misma llave de idempotencia[cite: 204].');
        } 
        else if (err.status === 401) {
          setHttpError('No autorizado (401): Tu sesión ha expirado.');
        } 
        else {
          setHttpError(err.message || 'Ocurrió un error de conexión con el servidor.');
        }
        
        console.error("Detalle técnico del error:", err);
      } finally {
        setLoading(false);
      }
  };

  const resetFlow = () => {
    setValidationResult(null);
    setPreviewData(null);
    setNormalizeData(null);
    setHttpError(null);
    setImportSuccessMessage(null);
  };

  return (
    <div className="space-y-6 max-w-5xl mx-auto">
      <div>
        <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Importador de Planes</h2>
        <p className="text-gray-500">Valida y previsualiza la estructura de los documentos antes de ingestarlos.</p>
      </div>

      {httpError && (
        <div className="p-4 bg-red-50 border-l-4 border-gestiona-red text-gestiona-red rounded-md shadow-sm font-medium">
          {httpError}
        </div>
      )}
      
      {importSuccessMessage && (
        <div className="p-4 bg-green-50 border-l-4 border-gestiona-green-dark text-gestiona-green-dark rounded-md shadow-sm font-bold text-lg text-center animate-fade-in-up">
          ✅ {importSuccessMessage}
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <div className="bg-white p-6 shadow-sm border border-gray-200 rounded-xl flex flex-col h-[600px]">
          <div className="flex justify-between items-center mb-4">
            <h3 className="font-bold text-gestiona-dark">Payload Original (JSON)</h3>
            <button 
              onClick={() => setJsonInput('{\n  "companyName": "Planner S.A.",\n  "sectors": []\n}')} 
              className="text-xs text-gestiona-green-dark hover:underline font-bold"
            >
              Cargar Ejemplo
            </button>
          </div>
          <textarea
            value={jsonInput}
            onChange={(e) => {
              setJsonInput(e.target.value);
              resetFlow();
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

        <div className="space-y-4 h-[600px] overflow-y-auto pr-2">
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

              <div className="mt-6 pt-6 border-t border-gray-600">
                <button
                  onClick={() => executeStep('import', '¡Plan importado exitosamente a la base de datos!')}
                  disabled={loading}
                  className="w-full py-4 bg-gestiona-green text-gestiona-dark text-base md:text-lg font-black rounded-xl hover:bg-gestiona-green-dark transition-colors shadow-lg flex justify-center items-center gap-2"
                >
                  <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" /></svg>
                  4. CONFIRMAR E IMPORTAR PLAN
                </button>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
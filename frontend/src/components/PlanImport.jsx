import { useState } from 'react';
import apiClient from '../services/apiClient';
import planDePrueba from '../data/plan_prueba.json';

// --- UTILIDAD DE GENERACIÓN DE UUID ---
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
  const [fileName, setFileName] = useState(null);
  const [loading, setLoading] = useState(false);
  
  const [validationResult, setValidationResult] = useState(null);
  const [previewData, setPreviewData] = useState(null);
  const [normalizeData, setNormalizeData] = useState(null);
  
  const [httpError, setHttpError] = useState(null);
  const [importSuccessMessage, setImportSuccessMessage] = useState(null);

  // --- Lector de archivos ---
  const handleFileUpload = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    if (file.type !== "application/json" && !file.name.endsWith('.json')) {
      setHttpError("Por favor, selecciona un archivo con extensión .json");
      return;
    }

    setFileName(file.name);
    setHttpError(null);
    resetFlow();

    const reader = new FileReader();
    reader.onload = (e) => {
      const content = e.target.result;
      setJsonInput(content);
    };
    reader.onerror = () => {
      setHttpError("Ocurrió un error al leer el archivo.");
    };
    reader.readAsText(file);
    
    event.target.value = null; 
  };

  // --- Cargar Mock de Prueba ---
  const loadExample = () => {
    const exampleJson = JSON.stringify(planDePrueba, null, 2);
    
    setJsonInput(exampleJson);
    setFileName("Edificio_PLANNER_4.json"); 
    resetFlow();
    setHttpError(null);
  };

  const executeStep = async (endpoint, setter) => {
      try {
        setLoading(true);
        setHttpError(null);
        setImportSuccessMessage(null);
        
        const parsedPayload = JSON.parse(jsonInput);
        
        // --- EL TRUCO NINJA ---
        // Si el JSON trae "usuario" pero no trae "companyName", se lo inyectamos.
        if (parsedPayload.usuario && !parsedPayload.companyName) {
          parsedPayload.companyName = parsedPayload.usuario;
        }
        // ----------------------

        const idempotencyKey = generateUUID();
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
          setHttpError('El archivo subido no contiene un formato JSON válido o está corrupto.');
          return;
        }

        if (err.status === 422) {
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
          setHttpError('Conflicto (409): Este plan ya fue procesado anteriormente con esta misma llave.');
        } 
        else if (err.status === 401) {
          setHttpError('No autorizado (401): Tu sesión ha expirado.');
        } 
        else {
          setHttpError(err.message || 'Ocurrió un error de conexión con el servidor.');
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
    setImportSuccessMessage(null);
  };

  return (
    <div className="space-y-6 max-w-5xl mx-auto">
      <div>
        <h2 className="text-3xl font-bold text-gestiona-dark mb-1">Importador de Planes</h2>
        <p className="text-gray-500">Valida y previsualiza los documentos exportados antes de ingestarlos.</p>
      </div>

      {httpError && (
        <div className="p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-md shadow-sm font-medium">
          {httpError}
        </div>
      )}
      
      {importSuccessMessage && (
        <div className="p-4 bg-green-50 border-l-4 border-green-600 text-green-800 rounded-md shadow-sm font-bold text-lg text-center animate-fade-in-up">
          ✅ {importSuccessMessage}
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        {/* PANEL IZQUIERDO: ZONA DE CARGA DE ARCHIVO */}
        <div className="bg-white p-6 shadow-sm border border-gray-200 rounded-xl flex flex-col h-[600px]">
          <div className="flex justify-between items-center mb-6">
            <h3 className="font-bold text-gestiona-dark">Archivo de Origen</h3>
            <button 
              onClick={loadExample} 
              className="text-xs text-blue-600 hover:underline font-bold"
            >
              Cargar Archivo de Prueba
            </button>
          </div>
          
          {/* DROPZONE */}
          <div className={`flex-1 w-full bg-gray-50 border-2 border-dashed ${fileName ? 'border-green-400 bg-green-50/30' : 'border-gray-300'} rounded-xl p-8 flex flex-col items-center justify-center text-center transition-colors hover:bg-gray-100 relative`}>
            <input
              type="file"
              accept=".json"
              onChange={handleFileUpload}
              className="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
              title="Haz clic o arrastra un archivo aquí"
            />
            
            {fileName ? (
              <>
                <svg className="w-16 h-16 text-green-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <p className="text-gray-800 font-bold mb-1 text-lg break-all px-4">{fileName}</p>
                <p className="text-sm text-gray-500 mt-2">Haz clic o arrastra otro archivo para reemplazarlo</p>
              </>
            ) : (
              <>
                <svg className="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" /></svg>
                <p className="text-gray-700 font-bold mb-1 text-lg">Haz clic o arrastra tu archivo .json aquí</p>
                <p className="text-sm text-gray-500 mt-2">Máximo tamaño recomendado: 5MB</p>
              </>
            )}
          </div>

          <div className="mt-6">
            <button
              onClick={() => executeStep('validate', setValidationResult)}
              disabled={!jsonInput || loading}
              className="w-full py-4 bg-gestiona-dark text-white font-bold rounded-xl hover:bg-black transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex justify-center items-center gap-2 shadow-sm"
            >
              {loading ? 'Analizando archivo...' : '1. Validar Archivo'}
            </button>
          </div>
        </div>

        {/* PANEL DERECHO: FLUJO DE VALIDACIÓN */}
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
                  className="mt-4 px-4 py-3 bg-white border border-green-300 text-green-800 font-bold rounded-lg shadow-sm hover:bg-green-100 transition-colors w-full"
                >
                  2. Generar Preview de Importación
                </button>
              )}
            </div>
          )}

          {previewData && (
            <div className="bg-white p-5 rounded-xl border border-gray-200 shadow-sm animate-fade-in-up">
              <h4 className="font-bold text-gestiona-dark mb-4 border-b border-gray-100 pb-2">Resumen del Plan Encontrado</h4>
              <div className="grid grid-cols-2 gap-4 text-sm mb-4">
                <div>
                  <p className="text-gray-500 font-medium text-xs uppercase tracking-wider mb-1">Empresa</p>
                  <p className="font-bold text-gray-800">{previewData.company?.name || 'N/A'}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium text-xs uppercase tracking-wider mb-1">Contacto</p>
                  <p className="font-bold text-gray-800">{previewData.contact?.name || 'N/A'}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium text-xs uppercase tracking-wider mb-1">Sectores</p>
                  <p className="font-bold text-gray-800">{previewData.summary?.sector_count || 0}</p>
                </div>
                <div>
                  <p className="text-gray-500 font-medium text-xs uppercase tracking-wider mb-1">Tareas</p>
                  <p className="font-bold text-gray-800">{previewData.summary?.task_count || 0}</p>
                </div>
              </div>
              <button
                  onClick={() => executeStep('normalize-preview', setNormalizeData)}
                  disabled={loading}
                  className="mt-2 w-full py-3 bg-blue-50 text-blue-700 font-bold rounded-lg border border-blue-200 hover:bg-blue-100 transition-colors"
                >
                  3. Ver Normalización a Base de Datos
              </button>
            </div>
          )}

          {normalizeData && (
            <div className="bg-gray-800 p-5 rounded-xl border border-gray-700 shadow-inner text-gray-200 animate-fade-in-up">
              <h4 className="font-bold text-white mb-2 flex items-center gap-2">
                <svg className="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" /></svg>
                Proyección a Base de Datos
              </h4>
              <p className="text-xs text-gray-400 mb-4">Así se guardarán las entidades en el sistema operativo real:</p>
              
              <div className="space-y-3">
                <div className="p-3 bg-gray-900 rounded-lg border border-gray-700">
                  <p className="text-xs font-bold text-green-400 uppercase mb-1">Company</p>
                  <p className="text-sm">{normalizeData.company?.external_name}</p>
                </div>
                <div className="p-3 bg-gray-900 rounded-lg border border-gray-700">
                  <p className="text-xs font-bold text-blue-400 uppercase mb-1">Locations ({normalizeData.locations?.length || 0})</p>
                  <ul className="text-sm list-disc list-inside text-gray-300 space-y-1">
                    {normalizeData.locations?.map((l, i) => <li key={i}>{l.name}</li>)}
                  </ul>
                </div>
                <div className="p-3 bg-gray-900 rounded-lg border border-gray-700">
                  <p className="text-xs font-bold text-purple-400 uppercase mb-1">Plan Items ({normalizeData.plan_items?.length || 0})</p>
                  <p className="text-sm text-gray-400 italic">... lista de tareas aplanadas lista para sincronizar ...</p>
                </div>
              </div>

              <div className="mt-6 pt-6 border-t border-gray-600">
                <button
                  onClick={() => executeStep('import', '¡Plan importado exitosamente a la base de datos!')}
                  disabled={loading}
                  className="w-full py-4 bg-green-500 text-gray-900 text-base md:text-lg font-black rounded-xl hover:bg-green-400 transition-colors shadow-lg flex justify-center items-center gap-2"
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
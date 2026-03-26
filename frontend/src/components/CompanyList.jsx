import { useEffect, useState } from 'react';

export const CompanyList = () => {
  const [companies, setCompanies] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Estados para Modal y Locaciones
  const [selectedCompany, setSelectedCompany] = useState(null);
  const [locations, setLocations] = useState([]);
  const [loadingLocations, setLoadingLocations] = useState(false);
  const [locationError, setLocationError] = useState(null);

  // --- NUEVOS ESTADOS: Para la navegación a Áreas ---
  const [selectedLocation, setSelectedLocation] = useState(null);
  const [areas, setAreas] = useState([]);
  const [loadingAreas, setLoadingAreas] = useState(false);
  const [areaError, setAreaError] = useState(null);

  // 1. Cargar empresas al inicio
  useEffect(() => {
    const fetchCompanies = async () => {
      try {
        setLoading(true);
        const response = await fetch(`${import.meta.env.VITE_API_URL}/api/companies`);
        if (!response.ok) throw new Error('Error al obtener empresas');
        const json = await response.json();
        setCompanies(json.data || json); 
      } catch (err) {
        setError(err.message);
      } finally {
        setLoading(false);
      }
    };
    fetchCompanies();
  }, []);

  // 2. Cargar locaciones cuando se selecciona una empresa
  useEffect(() => {
    if (!selectedCompany) {
      setLocations([]);
      setSelectedLocation(null); // Resetear áreas si cerramos el modal
      return;
    }

    const fetchLocations = async () => {
      try {
        setLoadingLocations(true);
        setLocationError(null);
        setSelectedLocation(null); // Volver a la vista principal del modal al cambiar de empresa
        const response = await fetch(`${import.meta.env.VITE_API_URL}/api/companies/${selectedCompany.id}/locations`);
        if (!response.ok) throw new Error('Error al obtener locaciones');
        const json = await response.json();
        setLocations(json.data || json); 
      } catch (err) {
        setLocationError(err.message);
      } finally {
        setLoadingLocations(false);
      }
    };
    fetchLocations();
  }, [selectedCompany]);

  // --- 3. NUEVO EFECTO: Cargar áreas cuando se selecciona una locación ---
  useEffect(() => {
    if (!selectedLocation) {
      setAreas([]);
      return;
    }

    const fetchAreas = async () => {
      try {
        setLoadingAreas(true);
        setAreaError(null);
        const response = await fetch(`${import.meta.env.VITE_API_URL}/api/locations/${selectedLocation.id}/areas`);
        if (!response.ok) throw new Error('Error al obtener las áreas');
        const json = await response.json();
        setAreas(json.data || json); 
      } catch (err) {
        setAreaError(err.message);
      } finally {
        setLoadingAreas(false);
      }
    };
    fetchAreas();
  }, [selectedLocation]);

  if (loading) {
    return (
      <div className="flex justify-center items-center h-64 text-gestiona-dark font-bold animate-pulse text-xl">
        Cargando empresas contratantes...
      </div>
    );
  }

  if (error) {
    return (
      <div className="p-6 bg-red-50 border-l-4 border-gestiona-red text-gestiona-red rounded-md shadow-sm">
        <strong className="block mb-1 text-lg">Error de conexión</strong>
        {error}
      </div>
    );
  }

  return (
    <>
      <div className="ck-table-wrapper">
        <div className="ck-table-header">
          <h2 className="ck-table-title">Empresas Contratantes</h2>
          <div className="flex gap-3">
            <input 
              type="text" 
              placeholder="Buscar empresa..." 
              className="px-4 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gestiona-green focus:ring-1 focus:ring-gestiona-green"
            />
          </div>
        </div>

        <div className="ck-table-scroll">
          <table className="ck-table">
            <thead className="ck-thead">
              <tr>
                <th scope="col" className="ck-th">ID / RUT</th>
                <th scope="col" className="ck-th">Nombre Comercial</th>
                <th scope="col" className="ck-th">Estado</th>
                <th scope="col" className="ck-th text-center">Acciones</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              {companies.map((company) => (
                <tr key={company.id} className="ck-tr">
                  <td className="ck-td-secondary">{company.id || company.cuit}</td>
                  <td className="ck-td-primary">{company.name}</td>
                  <td className="ck-td">
                    <span className="px-3 py-1 bg-green-100 text-green-800 rounded-md text-xs font-bold uppercase tracking-wide">Activa</span>
                  </td>
                  <td className="ck-td-actions">
                    <div className="flex items-center justify-center gap-2">
                      <button 
                        onClick={() => setSelectedCompany(company)}
                        className="ck-btn-view" 
                        title="Ver Estructura"
                      >
                        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
              {companies.length === 0 && (
                <tr><td colSpan="4" className="ck-td-empty">No se encontraron empresas.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* --- MODAL ESTRUCTURA (LOCACIONES Y ÁREAS) --- */}
      {selectedCompany && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm transition-opacity">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col max-h-[90vh]">
            
            {/* Cabecera del Modal */}
            <div className="flex justify-between items-center p-6 border-b border-gray-200 bg-gray-50">
              <div>
                <h3 className="text-xl font-bold text-gestiona-dark">
                  {selectedLocation ? 'Áreas de Locación' : 'Locaciones Asociadas'}
                </h3>
                <p className="text-sm text-gray-500 mt-1">
                  Empresa: <span className="font-bold text-gestiona-green-dark">{selectedCompany.name}</span>
                  {selectedLocation && (
                    <>
                      <span className="mx-2">/</span>
                      Sede: <span className="font-bold text-gestiona-dark">{selectedLocation.name}</span>
                    </>
                  )}
                </p>
              </div>
              <button
                onClick={() => setSelectedCompany(null)}
                className="text-gray-400 hover:text-gestiona-red transition-colors p-2 rounded-full hover:bg-red-50"
              >
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            {/* Contenido Dinámico (Locaciones o Áreas) */}
            <div className="p-6 overflow-y-auto bg-gray-50/30 flex-1">
              
              {/* VISTA 1: LOCACIONES */}
              {!selectedLocation ? (
                loadingLocations ? (
                  <div className="py-12 text-center text-gray-500 animate-pulse">Buscando locaciones...</div>
                ) : locationError ? (
                  <div className="p-4 bg-red-50 text-gestiona-red rounded-md">Error: {locationError}</div>
                ) : locations.length === 0 ? (
                  <div className="py-12 text-center text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                    <p className="mb-2">Sin locaciones registradas</p>
                  </div>
                ) : (
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {locations.map((loc) => (
                      <div key={loc.id} className="p-5 border border-gray-200 rounded-lg shadow-sm bg-white flex flex-col justify-between">
                        <div>
                          <div className="flex justify-between items-start mb-2">
                            <h4 className="font-bold text-gestiona-dark text-lg">{loc.name}</h4>
                            <span className="px-2 py-1 bg-gray-100 text-xs font-bold rounded text-gray-600">ID: {loc.id}</span>
                          </div>
                          <p className="text-sm text-gray-500 mb-4">{loc.address || 'Sin dirección'}</p>
                        </div>
                        {/* Botón para entrar a ver las áreas de ESTA locación */}
                        <button 
                          onClick={() => setSelectedLocation(loc)}
                          className="w-full py-2 bg-gray-50 hover:bg-gestiona-green hover:text-gestiona-dark text-gray-700 font-bold border border-gray-200 rounded transition-colors flex justify-center items-center gap-2"
                        >
                          Ver Áreas
                          <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                      </div>
                    ))}
                  </div>
                )
              ) : (
              
              /* VISTA 2: ÁREAS DE LA LOCACIÓN SELECCIONADA */
                <div className="animate-fade-in">
                  <button 
                    onClick={() => setSelectedLocation(null)}
                    className="mb-6 text-sm font-bold text-gray-500 hover:text-gestiona-dark flex items-center gap-1 transition-colors"
                  >
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" /></svg>
                    Volver a Locaciones
                  </button>

                  {loadingAreas ? (
                    <div className="py-12 text-center text-gray-500 animate-pulse">Cargando áreas de {selectedLocation.name}...</div>
                  ) : areaError ? (
                    <div className="p-4 bg-red-50 text-gestiona-red rounded-md">Error: {areaError}</div>
                  ) : areas.length === 0 ? (
                    <div className="py-12 text-center text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">
                      <p className="mb-2">Sin áreas registradas en esta sede</p>
                    </div>
                  ) : (
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                      {areas.map((area) => (
                        <div key={area.id} className="p-4 bg-white border-l-4 border-gestiona-green rounded-r-lg shadow-sm">
                          <h4 className="font-bold text-gestiona-dark">{area.name}</h4>
                          <p className="text-xs text-gray-500 mt-1">ID: {area.id}</p>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              )}
            </div>

            {/* Footer */}
            <div className="p-5 border-t border-gray-200 bg-gray-50 flex justify-end">
              <button
                onClick={() => setSelectedCompany(null)}
                className="px-6 py-2.5 bg-white text-gray-700 font-bold rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors"
              >
                Cerrar
              </button>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
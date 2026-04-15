import { useEffect, useState } from 'react';
import apiClient from '../services/apiClient';

export const CompanyList = () => {
  const [companies, setCompanies] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const [selectedCompany, setSelectedCompany] = useState(null);
  const [locations, setLocations] = useState([]);
  const [loadingLocations, setLoadingLocations] = useState(false);
  const [locationError, setLocationError] = useState(null);

  const [selectedLocation, setSelectedLocation] = useState(null);
  const [areas, setAreas] = useState([]);
  const [loadingAreas, setLoadingAreas] = useState(false);
  const [areaError, setAreaError] = useState(null);

  // 1. Cargar empresas reales (Endpoint: GET /companies)
  useEffect(() => {
    const fetchCompanies = async () => {
      try {
        setLoading(true);
        const res = await apiClient.get('/companies');
        
        // Extracción segura cubriendo todos los envoltorios posibles de Laravel
        let dataList = [];
        if (Array.isArray(res)) dataList = res;
        else if (Array.isArray(res.data)) dataList = res.data;
        else if (Array.isArray(res.data?.data)) dataList = res.data.data;
        else if (res.id) dataList = [res]; // Por si devuelve un objeto único
        
        setCompanies(dataList); 
      } catch (err) {
        setError(err.message || 'Error al conectar con el servidor');
      } finally {
        setLoading(false);
      }
    };
    fetchCompanies();
  }, []);

  // 2. Cargar locaciones (Endpoint: GET /companies/{id}/locations)
  useEffect(() => {
    if (!selectedCompany) {
      setLocations([]);
      setSelectedLocation(null);
      return;
    }

    const fetchLocations = async () => {
      try {
        setLoadingLocations(true);
        setLocationError(null);
        setSelectedLocation(null); 
        const res = await apiClient.get(`/companies/${selectedCompany.id}/locations`);
        
        let dataList = [];
        if (Array.isArray(res)) dataList = res;
        else if (Array.isArray(res.data)) dataList = res.data;
        else if (Array.isArray(res.data?.data)) dataList = res.data.data;

        setLocations(dataList); 
      } catch (err) {
        setLocationError(err.message || 'Error al obtener locaciones');
      } finally {
        setLoadingLocations(false);
      }
    };
    fetchLocations();
  }, [selectedCompany]);

  // 3. Cargar áreas (Endpoint: GET /locations/{id}/areas)
  useEffect(() => {
    if (!selectedLocation) {
      setAreas([]);
      return;
    }

    const fetchAreas = async () => {
      try {
        setLoadingAreas(true);
        setAreaError(null);
        const res = await apiClient.get(`/locations/${selectedLocation.id}/areas`);
        
        let dataList = [];
        if (Array.isArray(res)) dataList = res;
        else if (Array.isArray(res.data)) dataList = res.data;
        else if (Array.isArray(res.data?.data)) dataList = res.data.data;

        setAreas(dataList); 
      } catch (err) {
        setAreaError(err.message || 'Error al obtener las áreas');
      } finally {
        setLoadingAreas(false);
      }
    };
    fetchAreas();
  }, [selectedLocation]);

  if (loading) {
    return <div className="flex justify-center items-center h-64 font-bold animate-pulse text-xl text-gestiona-dark">Cargando empresas contratantes...</div>;
  }

  if (error) {
    return (
      <div className="p-6 bg-red-50 border-l-4 border-gestiona-red text-gestiona-red rounded-md">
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
             <span className="text-xs font-bold bg-gestiona-green/20 px-3 py-2 rounded-full text-gestiona-dark uppercase">
               Total: {companies.length}
             </span>
          </div>
        </div>

        <div className="ck-table-scroll">
          <table className="ck-table">
            <thead className="ck-thead">
              <tr>
                <th scope="col" className="ck-th">ID</th>
                <th scope="col" className="ck-th">Nombre Comercial</th>
                <th scope="col" className="ck-th">Estado</th>
                <th scope="col" className="ck-th text-center">Acciones</th>
              </tr>
            </thead>
            <tbody className="ck-tbody">
              {companies.length > 0 ? (
                companies.map((company) => (
                  <tr key={company.id} className="ck-tr">
                    <td className="ck-td-secondary text-xs">{company.id}</td>
                    <td className="ck-td-primary">{company.name || company.external_name || 'Empresa sin nombre'}</td>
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
                          <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        </button>
                      </div>
                    </td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan="4" className="py-20 text-center text-gray-400 italic">
                    No hay empresas reales importadas aún. 
                    <br/>
                    Usá el Importador para cargar un plan de Planner.
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* --- MODAL ESTRUCTURA --- */}
      {selectedCompany && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gestiona-dark/80 backdrop-blur-sm">
          <div className="bg-white rounded-xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col max-h-[90vh] animate-fade-in-up">
            
            <div className="flex justify-between items-center p-6 border-b border-gray-200 bg-gray-50">
              <div>
                <h3 className="text-xl font-bold text-gestiona-dark">
                  {selectedLocation ? 'Áreas de Locación' : 'Locaciones Asociadas'}
                </h3>
                <p className="text-sm text-gray-500 mt-1">
                  Empresa: <span className="font-bold text-gestiona-green-dark">{selectedCompany.name || selectedCompany.external_name}</span>
                  {selectedLocation && (
                    <>
                      <span className="mx-2">/</span>
                      Sede: <span className="font-bold text-gestiona-dark">{selectedLocation.name}</span>
                    </>
                  )}
                </p>
              </div>
              <button onClick={() => setSelectedCompany(null)} className="text-gray-400 hover:text-gestiona-red p-2 rounded-full hover:bg-red-50">
                <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" /></svg>
              </button>
            </div>

            <div className="p-6 overflow-y-auto bg-gray-50/30 flex-1">
              {!selectedLocation ? (
                loadingLocations ? (
                  <div className="py-12 text-center text-gray-500 animate-pulse font-bold">Buscando locaciones...</div>
                ) : locations.length === 0 ? (
                  <div className="py-12 text-center text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">Sin locaciones registradas</div>
                ) : (
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {locations.map((loc) => (
                      <div key={loc.id} className="p-5 border border-gray-200 rounded-lg shadow-sm bg-white flex flex-col justify-between hover:border-gestiona-green transition-colors">
                        <div>
                          <div className="flex justify-between items-start mb-2">
                            <h4 className="font-bold text-gestiona-dark text-lg leading-tight">{loc.name}</h4>
                            <span className="px-2 py-1 bg-gray-100 text-[10px] font-bold rounded text-gray-500 uppercase">ID: {loc.id}</span>
                          </div>
                          <p className="text-sm text-gray-500 mb-4">{loc.address || 'Sin dirección registrada'}</p>
                        </div>
                        <button onClick={() => setSelectedLocation(loc)} className="w-full py-2 bg-gray-50 hover:bg-gestiona-green hover:text-gestiona-dark text-gray-700 font-bold border border-gray-200 rounded transition-colors flex justify-center items-center gap-2">
                          Ver Áreas
                          <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M9 5l7 7-7 7" /></svg>
                        </button>
                      </div>
                    ))}
                  </div>
                )
              ) : (
                <div className="animate-fade-in">
                  <button onClick={() => setSelectedLocation(null)} className="mb-6 text-sm font-bold text-gray-500 hover:text-gestiona-dark flex items-center gap-1 transition-colors">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M15 19l-7-7 7-7" /></svg>
                    Volver a Locaciones
                  </button>

                  {loadingAreas ? (
                    <div className="py-12 text-center text-gray-500 animate-pulse font-bold">Cargando áreas de {selectedLocation.name}...</div>
                  ) : areas.length === 0 ? (
                    <div className="py-12 text-center text-gray-500 bg-gray-50 rounded-lg border border-dashed border-gray-300">Sin áreas registradas</div>
                  ) : (
                    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                      {areas.map((area) => (
                        <div key={area.id} className="p-4 bg-white border-l-4 border-gestiona-green rounded-r-lg shadow-sm">
                          <h4 className="font-bold text-gestiona-dark text-sm">{area.name}</h4>
                          <p className="text-[10px] text-gray-400 mt-1 uppercase font-bold tracking-tighter">ID: {area.id}</p>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              )}
            </div>

            <div className="p-5 border-t border-gray-200 bg-gray-50 flex justify-end">
              <button onClick={() => setSelectedCompany(null)} className="px-6 py-2.5 bg-white text-gray-700 font-bold rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">Cerrar</button>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
import { useState, useEffect, useMemo } from 'react';
import apiClient from '../services/apiClient';

// --- EL JSON GIGANTE DE PRUEBA ---
const MOCK_JSON_PLANNER = {"mail":"info@planner.com","name":"Carlos Gutierrez","phone":1122933542,"sectors":[{"name":"PB","subsectors":[{"name":"Recepción","tasks":[{"sector":"0","surface":"Piso liso","surfaceId":"c7d2a233-256e-4080-882f-85fa46d96375","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":120,"recommendedFrequency":54,"id":78,"subsector":"0","name":"Barrido fino de polvo y demas General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":1.15,"tiempoPorVez":574.08},{"sector":"0","surface":"Piso liso","surfaceId":"c7d2a233-256e-4080-882f-85fa46d96375","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":120,"recommendedFrequency":57,"id":81,"subsector":"0","name":"Trapeado húmedo Completo (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.06,"tiempoPorVez":29.952},{"sector":"0","surface":"Piso liso","surfaceId":"c7d2a233-256e-4080-882f-85fa46d96375","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":120,"recommendedFrequency":54,"id":84,"subsector":"0","name":"Mopeado General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.6,"tiempoPorVez":299.52000000000004},{"sector":"0","surface":"Piso madera","surfaceId":"9c617cde-837f-4c7e-a8db-776a67b706e6","surfaceIdReal":59,"intensity":"media","frecuency":61,"surfaceSize":160,"recommendedFrequency":60,"id":88,"subsector":"0","name":"Lavado de cera  (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":26,"tipo_unitario_variable":1.62,"tiempoPorVez":8760.960000000001},{"sector":"0","surface":"Piso madera","surfaceId":"9c617cde-837f-4c7e-a8db-776a67b706e6","surfaceIdReal":59,"intensity":"media","frecuency":61,"surfaceSize":160,"recommendedFrequency":60,"id":89,"subsector":"0","name":"Encerado 1ra mano (pasta) Completo (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":14,"tipo_unitario_variable":2.17,"tiempoPorVez":6319.04},{"sector":"0","surface":"Piso madera","surfaceId":"9c617cde-837f-4c7e-a8db-776a67b706e6","surfaceIdReal":59,"intensity":"media","frecuency":61,"surfaceSize":160,"recommendedFrequency":59,"id":87,"subsector":"0","name":"Encerado (pasta) madera preencerada Completo (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":14,"tipo_unitario_variable":1.04,"tiempoPorVez":3028.48},{"sector":"0","surface":"Veredas y Patios ","surfaceId":"746f90d2-b72d-49be-a036-b1cd20af2e13","surfaceIdReal":74,"intensity":"media","frecuency":51,"surfaceSize":450,"recommendedFrequency":51,"id":101,"subsector":"0","name":"Barrido de resíduos visibles General (box)","rubro":"7. Exteriores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.04,"tiempoPorVez":57.6},{"sector":"0","surface":"Veredas y Patios ","surfaceId":"746f90d2-b72d-49be-a036-b1cd20af2e13","surfaceIdReal":74,"intensity":"media","frecuency":55,"surfaceSize":450,"recommendedFrequency":55,"id":102,"subsector":"0","name":"Barrido fino de polvo y demas General (m2)","rubro":"7. Exteriores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.14,"tiempoPorVez":201.60000000000002},{"sector":"0","surface":"Macetas y Canteros","surfaceId":"4af12e8a-bd69-49a2-bdd3-cdfdc6e7e9ab","surfaceIdReal":75,"intensity":"media","frecuency":57,"surfaceSize":1,"recommendedFrequency":57,"id":104,"subsector":"0","name":"Limpieza Completo (m2)","rubro":"7. Exteriores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":2.2,"tiempoPorVez":7.040000000000001},{"sector":"0","surface":"Multibox","surfaceId":"17a611c8-71c3-4065-a9fd-d57c44517181","surfaceIdReal":69,"intensity":"media","frecuency":36,"surfaceSize":4,"recommendedFrequency":39,"id":95,"subsector":"0","name":"Repaso de limpieza y desinfección General (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.63,"tiempoPorVez":8.064},{"sector":"0","surface":"Multibox","surfaceId":"17a611c8-71c3-4065-a9fd-d57c44517181","surfaceIdReal":69,"intensity":"media","frecuency":51,"surfaceSize":4,"recommendedFrequency":51,"id":97,"subsector":"0","name":"Limpieza y desinfección Completo (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.69,"tiempoPorVez":8.831999999999999},{"sector":"0","surface":"Escalera","surfaceId":"5cc0e25c-70bf-48c3-9fcf-15adbaeceb24","surfaceIdReal":60,"intensity":"media","frecuency":55,"surfaceSize":10,"recommendedFrequency":55,"id":91,"subsector":"0","name":"Trapeado doble balde  (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.66,"tiempoPorVez":27.456000000000003}]},{"name":"Hall Ascensores","tasks":[{"sector":"0","surface":"Piso liso","surfaceId":"e1f6c24e-fa95-4801-9eda-b7ffb2716e5c","surfaceIdReal":56,"intensity":"media","frecuency":48,"surfaceSize":120,"recommendedFrequency":54,"id":84,"subsector":"1","name":"Mopeado General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.6,"tiempoPorVez":230.39999999999998},{"sector":"0","surface":"Piso liso","surfaceId":"e1f6c24e-fa95-4801-9eda-b7ffb2716e5c","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":120,"recommendedFrequency":57,"id":81,"subsector":"1","name":"Trapeado húmedo Completo (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.06,"tiempoPorVez":23.04},{"sector":"0","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"efb5fdb2-dcfc-46f7-b159-2b5cd43fb9d2","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":200,"recommendedFrequency":59,"id":108,"subsector":"1","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":102.4},{"sector":"0","surface":"Vidrios paños pequeños (hasta 1 m2)","surfaceId":"b8d54c07-7d88-41b4-81b5-98e1a3c4583c","surfaceIdReal":61,"intensity":"media","frecuency":51,"surfaceSize":10,"recommendedFrequency":58,"id":110,"subsector":"1","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":2.37,"tiempoPorVez":331.8}]},{"name":"Exteriores","tasks":[{"sector":"0","surface":"Veredas y Patios ","surfaceId":"ad47dc96-69d5-4b47-829b-62ed300af0e7","surfaceIdReal":74,"intensity":"media","frecuency":53,"surfaceSize":300,"recommendedFrequency":51,"id":101,"subsector":"2","name":"Barrido de resíduos visibles General (box)","rubro":"7. Exteriores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.04,"tiempoPorVez":38.4},{"sector":"0","surface":"Veredas y Patios ","surfaceId":"ad47dc96-69d5-4b47-829b-62ed300af0e7","surfaceIdReal":74,"intensity":"media","frecuency":59,"surfaceSize":300,"recommendedFrequency":58,"id":103,"subsector":"2","name":"Hidrolavado con camión (200 bar) Completo (m2)","rubro":"7. Exteriores","tipo_unitario_fijo":30,"tipo_unitario_variable":0.08,"tiempoPorVez":720},{"sector":"0","surface":"Veredas y Patios ","surfaceId":"ad47dc96-69d5-4b47-829b-62ed300af0e7","surfaceIdReal":74,"intensity":"media","frecuency":55,"surfaceSize":300,"recommendedFrequency":55,"id":102,"subsector":"2","name":"Barrido fino de polvo y demas General (m2)","rubro":"7. Exteriores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.14,"tiempoPorVez":134.4},{"sector":"0","surface":"Fachadas Exteriores ","surfaceId":"1232a87e-d04d-491e-9f49-a3d9e38f12fa","surfaceIdReal":76,"intensity":"media","frecuency":59,"surfaceSize":400,"recommendedFrequency":59,"id":105,"subsector":"2","name":"Cepillado General (m2)","rubro":"7. Exteriores","tipo_unitario_fijo":11,"tipo_unitario_variable":0.06,"tiempoPorVez":264}]},{"name":"Oficinas","tasks":[{"sector":"0","surface":"Oficina","surfaceId":"3ab08d32-c7d6-46cb-b548-614f52c82a93","surfaceIdReal":52,"intensity":"media","frecuency":53,"surfaceSize":200,"recommendedFrequency":53,"id":72,"subsector":"3","name":"Limpieza Completo (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.45,"tiempoPorVez":288},{"sector":"0","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"7f8dd258-fb23-4e6d-9f07-6f6c446035c8","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":20,"recommendedFrequency":59,"id":108,"subsector":"3","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":10.24},{"sector":"0","surface":"Puertas","surfaceId":"e5d68b87-f255-4648-b9eb-c0e361a5cc4a","surfaceIdReal":64,"intensity":"media","frecuency":58,"surfaceSize":4,"recommendedFrequency":57,"id":109,"subsector":"3","name":"Trapeado húmedo Completo (u)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":3.94,"tiempoPorVez":50.432},{"sector":"0","surface":"Vidrios, paños grandes (mayores a 3 m2)","surfaceId":"ef00241f-1ea2-4de7-99b8-3c7a0a0cbe87","surfaceIdReal":63,"intensity":"media","frecuency":58,"surfaceSize":400,"recommendedFrequency":58,"id":112,"subsector":"3","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":0.89,"tiempoPorVez":4984},{"sector":"0","surface":"Piso liso","surfaceId":"0aad4ab2-40f8-4e63-908d-edea17f1e5d8","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":20,"recommendedFrequency":54,"id":78,"subsector":"3","name":"Barrido fino de polvo y demas General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":1.15,"tiempoPorVez":73.6},{"sector":"0","surface":"Piso liso","surfaceId":"0aad4ab2-40f8-4e63-908d-edea17f1e5d8","surfaceIdReal":56,"intensity":"media","frecuency":54,"surfaceSize":20,"recommendedFrequency":51,"id":80,"subsector":"3","name":"Trapeado húmedo General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.04,"tiempoPorVez":2.56}]}]},{"name":"1er Piso","subsectors":[{"name":"Oficians ala Oeste","tasks":[{"sector":"1","surface":"Oficina","surfaceId":"73e5a81a-28e2-49ff-93d4-711e55713782","surfaceIdReal":52,"intensity":"media","frecuency":55,"surfaceSize":2100,"recommendedFrequency":53,"id":72,"subsector":"0","name":"Limpieza Completo (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.45,"tiempoPorVez":3024},{"sector":"1","surface":"Oficina","surfaceId":"73e5a81a-28e2-49ff-93d4-711e55713782","surfaceIdReal":52,"intensity":"media","frecuency":54,"surfaceSize":2100,"recommendedFrequency":54,"id":75,"subsector":"0","name":"Limpieza General (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.23,"tiempoPorVez":1545.6000000000001},{"sector":"1","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"e9c0d0f1-cb56-4885-bebd-658926d68b43","surfaceIdReal":65,"intensity":"media","frecuency":60,"surfaceSize":500,"recommendedFrequency":59,"id":108,"subsector":"0","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":256},{"sector":"1","surface":"Vidrios, paños grandes (mayores a 3 m2)","surfaceId":"4a4d7159-2dc4-49e7-bfa5-3e759efe9fbc","surfaceIdReal":63,"intensity":"media","frecuency":61,"surfaceSize":300,"recommendedFrequency":58,"id":112,"subsector":"0","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":0.89,"tiempoPorVez":3738}]},{"name":"Oficinas ala Este","tasks":[{"sector":"1","surface":"Oficina","surfaceId":"380c78a3-663d-43c0-a8a0-c72bdb1147dc","surfaceIdReal":52,"intensity":"media","frecuency":54,"surfaceSize":2100,"recommendedFrequency":54,"id":75,"subsector":"1","name":"Limpieza General (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.23,"tiempoPorVez":1545.6000000000001},{"sector":"1","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"9c8c28ea-8646-468e-8bad-8486c4d99870","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":500,"recommendedFrequency":59,"id":108,"subsector":"1","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":256},{"sector":"1","surface":"Vidrios, paños grandes (mayores a 3 m2)","surfaceId":"20413cbf-1bad-4f5a-ac1c-b35430d3e2ec","surfaceIdReal":63,"intensity":"media","frecuency":59,"surfaceSize":300,"recommendedFrequency":58,"id":112,"subsector":"1","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":0.89,"tiempoPorVez":3738}]},{"name":"Sanitarios","tasks":[{"sector":"1","surface":"Multibox","surfaceId":"d2aee43f-8103-4161-9601-693f74c404d5","surfaceIdReal":69,"intensity":"media","frecuency":31,"surfaceSize":12,"recommendedFrequency":39,"id":95,"subsector":"2","name":"Repaso de limpieza y desinfección General (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.63,"tiempoPorVez":24.192000000000004},{"sector":"1","surface":"Multibox","surfaceId":"d2aee43f-8103-4161-9601-693f74c404d5","surfaceIdReal":69,"intensity":"media","frecuency":55,"surfaceSize":12,"recommendedFrequency":51,"id":97,"subsector":"2","name":"Limpieza y desinfección Completo (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.69,"tiempoPorVez":26.496000000000002}]},{"name":"Recepción y Hall Ascensores","tasks":[{"sector":"1","surface":"Piso liso","surfaceId":"33908f08-2c80-4882-b63c-e4250a2b882e","surfaceIdReal":56,"intensity":"media","frecuency":51,"surfaceSize":200,"recommendedFrequency":54,"id":84,"subsector":"3","name":"Mopeado General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.6,"tiempoPorVez":384},{"sector":"1","surface":"Piso liso","surfaceId":"33908f08-2c80-4882-b63c-e4250a2b882e","surfaceIdReal":56,"intensity":"media","frecuency":55,"surfaceSize":200,"recommendedFrequency":57,"id":81,"subsector":"3","name":"Trapeado húmedo Completo (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.06,"tiempoPorVez":38.4},{"sector":"1","surface":"Escritorio (c/ elementos) y silla","surfaceId":"a5f4f189-080b-40b5-aae2-b989d83a72aa","surfaceIdReal":66,"intensity":"media","frecuency":51,"surfaceSize":2,"recommendedFrequency":51,"id":92,"subsector":"3","name":"Trapeado húmedo General (cant puestos)","rubro":"4. Mobiliario administrativo","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.7,"tiempoPorVez":4.4799999999999995},{"sector":"1","surface":"Cesto / tacho chico (45 x 60 cm)","surfaceId":"0fa8ae75-55e0-4fd3-8ba8-fa7e1986c882","surfaceIdReal":67,"intensity":"media","frecuency":51,"surfaceSize":2,"recommendedFrequency":51,"id":93,"subsector":"3","name":"Vaciado/ cambio bolsas  (u)","rubro":"4. Mobiliario administrativo","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.3,"tiempoPorVez":1.92},{"sector":"1","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"86e3ea51-db97-4507-a23b-f9b9f856d6fb","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":50,"recommendedFrequency":59,"id":108,"subsector":"3","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":25.6}]}]},{"name":"2do Piso","subsectors":[{"name":"Oficinas ala Oeste","tasks":[{"sector":"2","surface":"Oficina","surfaceId":"555bd77e-eee4-46ab-8819-1fd3b707047b","surfaceIdReal":52,"intensity":"media","frecuency":55,"surfaceSize":2100,"recommendedFrequency":53,"id":72,"subsector":"0","name":"Limpieza Completo (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.45,"tiempoPorVez":3024},{"sector":"2","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"acd4d1e2-6a31-4727-97e6-6e44ae670e65","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":500,"recommendedFrequency":59,"id":108,"subsector":"0","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":256},{"sector":"2","surface":"Vidrios, paños grandes (mayores a 3 m2)","surfaceId":"6ddad467-a607-4e70-881d-352496eddda1","surfaceIdReal":63,"intensity":"media","frecuency":58,"surfaceSize":300,"recommendedFrequency":58,"id":112,"subsector":"0","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":0.89,"tiempoPorVez":3738},{"sector":"2","surface":"Individual (o discapacitados) uso múltiple","surfaceId":"c49f54da-df18-4c52-91ac-5e280120e412","surfaceIdReal":70,"intensity":"media","frecuency":48,"surfaceSize":1,"recommendedFrequency":36,"id":98,"subsector":"0","name":"Repaso con desinfección  (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.55,"tiempoPorVez":1.7600000000000002},{"sector":"2","surface":"Individual (o discapacitados) uso múltiple","surfaceId":"c49f54da-df18-4c52-91ac-5e280120e412","surfaceIdReal":70,"intensity":"media","frecuency":51,"surfaceSize":1,"recommendedFrequency":51,"id":100,"subsector":"0","name":"Limpieza y desinfección Completo (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":1.95,"tiempoPorVez":6.24}]},{"name":"Oficinas ala Este","tasks":[{"sector":"2","surface":"Oficina","surfaceId":"3bf87f58-4f16-4f81-8c9a-cf381c1f1f7a","surfaceIdReal":52,"intensity":"media","frecuency":55,"surfaceSize":2000,"recommendedFrequency":53,"id":72,"subsector":"1","name":"Limpieza Completo (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.45,"tiempoPorVez":2880},{"sector":"2","surface":"Oficina","surfaceId":"3bf87f58-4f16-4f81-8c9a-cf381c1f1f7a","surfaceIdReal":52,"intensity":"media","frecuency":54,"surfaceSize":2000,"recommendedFrequency":54,"id":75,"subsector":"1","name":"Limpieza General (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.23,"tiempoPorVez":1472},{"sector":"2","surface":"Kitchenette","surfaceId":"f089d158-f23f-4f7a-b04c-c5069e0a1b33","surfaceIdReal":55,"intensity":"media","frecuency":48,"surfaceSize":5,"recommendedFrequency":51,"id":74,"subsector":"1","name":"Limpieza General (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":1.1,"tiempoPorVez":17.6},{"sector":"2","surface":"Directorio","surfaceId":"8265fabf-93b5-4901-a784-23ea40a4e24a","surfaceIdReal":53,"intensity":"media","frecuency":51,"surfaceSize":200,"recommendedFrequency":54,"id":73,"subsector":"1","name":" Limpieza Completo (m2)","rubro":"6. Ambientes adm. (c/ pisos lisos y mobiliarios)","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.61,"tiempoPorVez":390.4},{"sector":"2","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"3aeec4a5-db13-437c-9659-cc47ce2dfeee","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":500,"recommendedFrequency":59,"id":108,"subsector":"1","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":256},{"sector":"2","surface":"Vidrios, paños grandes (mayores a 3 m2)","surfaceId":"00176796-582f-4e10-9231-2d0c58be218e","surfaceIdReal":63,"intensity":"media","frecuency":58,"surfaceSize":300,"recommendedFrequency":58,"id":112,"subsector":"1","name":"Lavado Completo (m2)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":14,"tipo_unitario_variable":0.89,"tiempoPorVez":3738}]},{"name":"Recpeción y  Hall Ascenosres","tasks":[{"sector":"2","surface":"Piso liso","surfaceId":"34575887-a0e1-4b77-8e6e-2f3aaf68944c","surfaceIdReal":56,"intensity":"media","frecuency":54,"surfaceSize":250,"recommendedFrequency":54,"id":84,"subsector":"2","name":"Mopeado General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.6,"tiempoPorVez":480},{"sector":"2","surface":"Piso liso","surfaceId":"34575887-a0e1-4b77-8e6e-2f3aaf68944c","surfaceIdReal":56,"intensity":"media","frecuency":54,"surfaceSize":250,"recommendedFrequency":51,"id":80,"subsector":"2","name":"Trapeado húmedo General (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.04,"tiempoPorVez":32},{"sector":"2","surface":"Escalera","surfaceId":"04b146ec-24c6-48c6-89ce-3cc7fda1cce7","surfaceIdReal":60,"intensity":"media","frecuency":55,"surfaceSize":50,"recommendedFrequency":55,"id":91,"subsector":"2","name":"Trapeado doble balde  (m2)","rubro":"2. Pisos interiores","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.66,"tiempoPorVez":105.60000000000001},{"sector":"2","surface":"Cañería o ducto suspendido (hasta 3 m)","surfaceId":"af16afe5-24ca-4d49-8ba2-f0bcda69c2bf","surfaceIdReal":65,"intensity":"media","frecuency":59,"surfaceSize":50,"recommendedFrequency":59,"id":108,"subsector":"2","name":"Cepillado liviano General (ml)","rubro":"3. Aberturas, paredes y Cielo rasos","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.16,"tiempoPorVez":25.6}]},{"name":"Sanitarios","tasks":[{"sector":"2","surface":"Multibox","surfaceId":"68cd50cd-e293-46d2-be45-51c084d1bcb4","surfaceIdReal":69,"intensity":"media","frecuency":33,"surfaceSize":12,"recommendedFrequency":39,"id":95,"subsector":"3","name":"Repaso de limpieza y desinfección General (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.63,"tiempoPorVez":24.192000000000004},{"sector":"2","surface":"Multibox","surfaceId":"68cd50cd-e293-46d2-be45-51c084d1bcb4","surfaceIdReal":69,"intensity":"media","frecuency":55,"surfaceSize":12,"recommendedFrequency":51,"id":97,"subsector":"3","name":"Limpieza y desinfección Completo (box)","rubro":"5. Ambiente Sanitarios","tipo_unitario_fijo":3.2,"tipo_unitario_variable":0.69,"tiempoPorVez":26.496000000000002}]}]}],"usuario":"Edificio PLANNER 4","is_validated":true,"location":"Casa Central PLANNER","workTitle":"Jefe de Compras"};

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

// --- AJUSTE VISUAL PARA LA SIMULACIÓN ---
// Los tiempos en el JSON son astronómicos. Reducimos el factor para que los bloques no rompan la pantalla.
const PIXELS_PER_MINUTE = 0.02; 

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
      
      // 1. OBTENEMOS OPERADORES Y EL PLAN DE TRABAJO DEL BACKEND (Esto sigue igual)
      const [opsRes, planRes] = await Promise.all([
        apiClient.get('/operators'),
        apiClient.get(`/plannings/${activePlanning.id}/full`)
      ]);
      setOperators(opsRes.data?.data || opsRes.data || []);
      
      // 2. EXTRAEMOS LAS TAREAS DIRECTAMENTE DEL JSON SIMULADO
      const flatTasks = [];
      MOCK_JSON_PLANNER.sectors.forEach(sector => {
        sector.subsectors.forEach(sub => {
          sub.tasks.forEach(task => {
            flatTasks.push({
              ...task,
              task_name: `${task.name} - ${sector.name} ${sub.name}` // Nombre compuesto para que sea fácil de identificar
            });
          });
        });
      });
      setCatalogTasks(flatTasks);

      // 3. MAPEO DE MÓDULOS DEL BACKEND CON LAS TAREAS DEL JSON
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
    
    // Leemos la frecuencia directamente del JSON simulado
    const rawFreq = parseInt(currentTask.frecuency || 0);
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
        console.log("SIMULACIÓN BACKEND", { payload: { ordered_assignment_ids: orderedIds } });
        await new Promise(resolve => setTimeout(resolve, 500));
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
      const payload = {
          task_id: brick.originalTaskId
      };

      if (target.operator_id) {
          payload.operator_id = parseInt(target.operator_id);
      }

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
            <button onClick={() => setCreatingMod({ hours: 4, name: '' })} className="bg-gray-800 hover:bg-black text-white px-3 py-1.5 rounded-lg text-xs font-black shadow-sm transition-all">+ Semana de 4hs</button>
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
                    
                    return (
                    <div key={row.id} className="flex bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden group/row transition-all">
                        <div className="w-44 bg-gestiona-dark flex flex-col justify-between shrink-0 overflow-hidden relative border-r border-gray-200">
                            <div className="p-3 z-10 relative">
                                <div className="flex justify-between items-start mb-1">
                                    <h5 className="font-black text-white text-sm leading-tight break-words pr-1" title={row.name}>{row.name}</h5>
                                    <button onClick={() => toggleRowCollapse(row.id)} className="text-white/40 hover:text-white bg-white/10 rounded p-0.5 transition-colors">
                                        <svg className={`w-3 h-3 transition-transform ${isCollapsed ? '-rotate-90' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" /></svg>
                                    </button>
                                </div>
                                <p className="text-[9px] text-blue-300 font-black uppercase tracking-widest mb-2">Turno {row.duration_hours}H</p>
                                
                                <div className="bg-black/20 rounded p-1.5 border border-white/10">
                                    <select
                                        value={row.operator_id || ''}
                                        onChange={(e) => handleAssignWeeklyOperator(row, e.target.value)}
                                        className="w-full text-[10px] font-black text-white bg-transparent outline-none cursor-pointer truncate appearance-none hover:text-blue-300 transition-colors"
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
                                            style={{ minHeight: `${moduleHeightPixels}px` }}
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
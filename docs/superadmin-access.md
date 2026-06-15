# Superadmin (dueño de la plataforma): alta de cuentas y licencias

El **superadmin** es el dueño de la SaaS (Marco). Hay uno solo, no pertenece a ninguna empresa, y es
el único que puede dar de alta cuentas/licencias. No confundir con el rol *Owner* de cada empresa
(que administra su propia gente) — ver [auth-company-context.md](auth-company-context.md).

## Capas de protección de `/api/admin/*`

1. **`users.is_superadmin`**: solo asignable por consola (`user:make-superadmin`). Ningún endpoint lo
   escribe.
2. **Token admin dedicado y de vida corta**: `POST /api/admin/auth/token` emite un bearer con ability
   `admin` que **expira en 1 hora**. Los tokens normales de la app NO sirven en `/api/admin/*`
   (devuelven `403 ADMIN_TOKEN_REQUIRED`), ni siquiera siendo superadmin.
3. **`X-Admin-Key` (opcional, recomendado en prod)**: si la env `X_ADMIN_KEY` está seteada en el
   servidor, todo request admin (incluido el login) debe mandar el header `X-Admin-Key` con ese valor
   exacto (comparación constant-time). Sin la env, el chequeo se omite (dev local). Rotarla cada
   tanto; vive solo en el servidor y en el `.env` local del dashboard, nunca en un repo.
4. **Rate limit**: 5/min en el login admin, 60/min en el resto.
5. **Auditoría**: cada request admin se loguea (`admin.request`: user, método, path, IP).

### Códigos de error

| HTTP | `error.code` | Cuándo |
|---|---|---|
| 401 | — (`Invalid credentials.`) | login fallido (uniforme: no revela si el email existe o es superadmin) |
| 403 | `ADMIN_KEY_INVALID` | falta o no matchea `X-Admin-Key` (con `X_ADMIN_KEY` seteada) |
| 403 | `SUPERADMIN_REQUIRED` | user autenticado sin flag superadmin |
| 403 | `ADMIN_TOKEN_REQUIRED` | token normal de la app usado contra `/api/admin/*` |
| 422 | `INVALID_ROLE_SLUG` | cupo con slug de rol inexistente |

## Endpoints

| Método | Path | Qué hace |
|---|---|---|
| POST | `/api/admin/auth/token` | Login admin → token con ability `admin`, expira en 1h |
| GET | `/api/admin/companies` | Lista cuentas con licencia, cupos y uso por rol |
| POST | `/api/admin/companies` | Alta de cuenta: company + licencia + cupos + owner invitado (transaccional) |
| PATCH | `/api/admin/companies/{id}` | Renovar/extender licencia, suspender/reactivar cuenta |

### Alta de cuenta — payload

```json
{
  "name": "Teatro Colón",
  "owner_email": "owner@teatrocolon.com",
  "owner_name": "Juan Dueño",
  "license_expires_at": "2027-06-30",
  "quotas": { "operario": 20, "supervisor": 2, "encargado": 1 }
}
```

Crea (en una transacción): la company con licencia activa, los cupos por rol, el user owner en estado
**invitado** (sin password — activa por mail en la Etapa 4) y su membership Owner. Si el email ya
existe como user, lo reutiliza y solo agrega la membership.

## Comandos de consola (alternativa sin HTTP)

Misma lógica que el endpoint, pero desde el servidor (SSH) — cero superficie de ataque. Útil para las
primeras altas mientras no exista el dashboard:

```bash
# Crear el superadmin (única forma de obtener el flag)
docker compose exec app php artisan user:make-superadmin marco@check.com --create

# Dar de alta una cuenta
docker compose exec app php artisan company:create "Teatro Colón" \
  --owner=owner@teatrocolon.com --expires=2027-06-30 \
  --quota=operario:20 --quota=supervisor:2
```

## Cómo loguea Marco desde su dashboard

El dashboard es una app local (front separado) con su propio `.env` que contiene la `X_ADMIN_KEY`:

1. Form de login → `POST https://api.../api/admin/auth/token` con `{email, password}` en el body y
   `X-Admin-Key` en el header.
2. Respuesta: bearer token + `expires_at` (1h). Guardarlo **en memoria** (no localStorage).
3. Cada request: `Authorization: Bearer <token>` + `X-Admin-Key`.
4. Token vencido → la API devuelve 401 → re-login.

### Seguridad de transporte (HTTPS / sniffing)

- Con **HTTPS**, headers y body viajan cifrados dentro de TLS: un sniffer (Wireshark) solo ve la
  IP/dominio destino, nunca la key, el password ni el token. Con HTTP plano se ve **todo**. En
  producción `/api/admin/*` se usa exclusivamente por HTTPS.
- Que el dashboard se sirva desde `http://localhost` no debilita el cifrado: cada conexión define su
  propio canal, y la llamada del browser a la API HTTPS va cifrada igual. El `localhost` del
  dashboard nunca sale de la máquina de Marco. Lo que NO hay que hacer es hostear el dashboard en un
  servidor remoto por HTTP.
- CORS: `config/cors.php` ya permite cualquier origen para `api/*` sin credenciales de cookie (la
  auth va por header), así que el dashboard local funciona sin cambios. Si algún día se restringen
  los orígenes, agregar el del dashboard.

## Ejemplo curl completo

```bash
# Login admin (con key configurada)
TOKEN=$(curl -s -X POST https://api.example.com/api/admin/auth/token \
  -H "Content-Type: application/json" \
  -H "X-Admin-Key: $X_ADMIN_KEY" \
  -d '{"email":"marco@check.com","password":"..."}' | jq -r .token)

# Alta de cuenta
curl -s -X POST https://api.example.com/api/admin/companies \
  -H "Authorization: Bearer $TOKEN" -H "X-Admin-Key: $X_ADMIN_KEY" \
  -H "Content-Type: application/json" \
  -d '{"name":"Teatro Colón","owner_email":"owner@teatro.com","license_expires_at":"2027-06-30","quotas":{"operario":20}}'

# Listar cuentas con uso de cupos
curl -s https://api.example.com/api/admin/companies \
  -H "Authorization: Bearer $TOKEN" -H "X-Admin-Key: $X_ADMIN_KEY"
```

Tests: `tests/Feature/AdminAccessTest.php` (11 tests: credenciales, key, separación de tokens, alta
completa, renovación/suspensión, comandos).

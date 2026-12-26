# Plataforma web per a un taller de cotxes i motos (TFM, UOC)

Aplicació web per a un taller mecànic de cotxes i motos: **part pública** (serveis, contacte, política de privacitat), **cita prèvia en línia** i **panell intern** perquè el personal gestioni cites, clients, vehicles i pressupostos.

- **Frontend:** Angular 20 amb renderitzat al servidor (SSR)
- **Backend:** Laravel 13 (API REST, autenticació amb tokens de Sanctum)
- **Base de dades:** MySQL 8.4
- **Producció:** Docker Compose amb Caddy (HTTPS automàtic), Angular SSR, Laravel (PHP-FPM) i MySQL
- **Beta pública:** https://tallermarcferre.duckdns.org (servidor extern de la UOC; si no respon, el servidor pot estar aturat)

Treball final de màster · Màster Universitari en Desenvolupament de Llocs i Aplicacions Web · Marc Ferré Pedrero · estat: PAC 3.

## Estructura

| Carpeta o fitxer | Contingut |
|---|---|
| `backend/` | API Laravel: controladors, models, migracions, seeder, correus i proves |
| `frontend/` | Aplicació Angular (SSR): pàgines públiques i panell del personal |
| `deploy/` | Configuració de Caddy (`Caddyfile`) i la seva imatge |
| `docker-compose.yml` | Només MySQL, per al desenvolupament (port 3307) |
| `docker-compose.prod.yml` | Pila completa de producció (Caddy, frontend, backend, MySQL) |
| `env.prod.example` | Plantilla de variables per a producció (es copia a `.env.prod`) |
| `DESPLEGAMENT.md` | Guia de desplegament en local i en un servidor Linux |

## Requisits

PHP 8.4 o superior (les dependències ho exigeixen), Composer, Node 22 o superior amb npm, i Docker amb Docker Compose. Els passos són els mateixos a Windows, Linux i macOS (a Linux i macOS, `cp` en lloc de `copy`).

## Posada en marxa en desenvolupament

1. **Base de dades** (arrel del projecte): `docker compose up -d` (MySQL al port 3307).
2. **Backend** (carpeta `backend/`):
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
   Al `.env`, canvia la base de dades per MySQL:
   `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=taller`, `DB_USERNAME=taller`, `DB_PASSWORD=taller_dev`.
   ```
   php artisan migrate --seed
   php artisan serve
   ```
   L'API queda a http://127.0.0.1:8000.
3. **Frontend** (carpeta `frontend/`): `npm install` i `npm start`. L'aplicació és a http://localhost:4200 i les peticions a `/api` es reenvien al backend (`proxy.conf.json`).
4. **Panell del personal:** http://localhost:4200/acces

### Comptes de prova (només desenvolupament)

El seeder crea dos comptes amb una contrasenya per defecte que **només existeix fora de producció**:

| Rol | Correu | Contrasenya |
|---|---|---|
| Administrador | `admin@taller.example` | `canvia-aquesta-contrasenya` |
| Mecànic | `mecanic@taller.example` | `canvia-aquesta-contrasenya` |

En producció el seeder **no crea cap compte** si la contrasenya no ve de l'entorn (`SEED_ADMIN_PASSWORD`, `SEED_MECANIC_PASSWORD`). Els dos rols gestionen cites, clients i pressupostos; només l'administrador pot esborrar un client.

## Proves

A `backend/`: `php artisan test`. Són 96 proves funcionals (cites, disponibilitat, contacte, accés, clients i vehicles, altes del personal, pressupostos, correus, seeder, catàleg de serveis i comptes del personal) i s'executen amb SQLite en memòria, de manera que no toquen la base de dades de desenvolupament.

## Producció amb Docker

```
copy env.prod.example .env.prod      # omple contrasenyes, domini i APP_KEY
docker compose --env-file .env.prod -f docker-compose.prod.yml up -d --build
```

La guia completa (prova local, servidor Linux, domini amb HTTPS, actualitzacions i còpies de seguretat) és a [`DESPLEGAMENT.md`](DESPLEGAMENT.md).

## API

| Mètode i ruta | Accés |
|---|---|
| `GET /api/services` · `GET /api/availability?date=AAAA-MM-DD&service_id=N` | Públic |
| `POST /api/appointments` (límit de 10 per minut) · `POST /api/contact-messages` (límit de 5 per minut) | Públic |
| `POST /api/login` (límit de 5 per minut) · `GET /api/me` · `POST /api/logout` | Públic · sessió |
| `GET /api/admin/availability` · `GET` i `POST /api/admin/appointments` · `PATCH /api/admin/appointments/{id}` | Personal |
| `GET` i `POST /api/admin/customers` · `GET /api/admin/customers/{id}` | Personal |
| `GET /api/admin/quotes` · `POST /api/admin/quotes` · `GET`, `PUT`, `PATCH` (estat) i `DELETE /api/admin/quotes/{id}` | Personal |
| `GET /api/admin/contact-messages` · `PATCH /api/admin/contact-messages/{id}` (estat) | Personal |
| `DELETE /api/admin/customers/{id}` · `DELETE /api/admin/contact-messages/{id}` | Administrador |
| `GET` i `POST /api/admin/services` · `PUT` i `DELETE /api/admin/services/{id}` (catàleg de serveis) | Administrador |
| `GET` i `POST /api/admin/users` · `PUT` i `DELETE /api/admin/users/{id}` (comptes del personal) | Administrador |

Tot el que és `/api/admin/*` exigeix un token. Les regles de reserva (horari, franges de 30 minuts, antelació de 12 dies naturals fins a 60 dies per al públic, i des d'avui per al personal) es canvien a `backend/config/taller.php`. Les cites, els clients i els pressupostos que crea el personal accepten un client i un vehicle existents (`customer_id`, `vehicle_id`) o nous (`new_customer`, `new_vehicle`).

## Notes

- Les dades de contacte i de negoci del taller són **fictícies** fins que n'hi hagi les reals (`TALLER_*` a `.env.prod`).
- A la beta els correus s'escriuen al registre (`MAIL_MAILER=log`) perquè no hi ha servidor SMTP configurat; en producció es pot configurar a `.env.prod`.
- Els secrets (`.env`, `.env.prod`) no es pugen mai a git.
- Recursos de tercers (paquets, imatges base, serveis): vegeu l'annex B de la memòria i el document de recursos de tercers.

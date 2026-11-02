# Plataforma web per a un taller de cotxes i motos (TFM, UOC) — PAC 2

Aplicació web per a un taller mecànic: part pública (serveis, contacte), cita prèvia en línia i accés intern amb panell de cites per a l'administrador.
Frontend Angular 20 (SSR) · Backend Laravel 13 (API REST) · MySQL 8.4 (Docker).

## Requisits
PHP 8.2+, Composer, Node 22+ i npm, Docker amb Docker Compose.

## Posada en marxa
1. **Base de dades** (arrel del projecte): `docker compose up -d` (MySQL al port 3307).
2. **Backend** (`backend/`):
   ```
   composer install
   cp .env.example .env        # a Windows: copy .env.example .env
   php artisan key:generate
   ```
   Al `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_DATABASE=taller`, `DB_USERNAME=taller`, `DB_PASSWORD=taller_dev`.
   ```
   php artisan migrate --seed
   php artisan serve           # http://127.0.0.1:8000
   ```
3. **Frontend** (`frontend/`): `npm install` i `npm start` → http://localhost:4200 (`/api` va al backend per proxy).
4. **Proves**: a `backend/`, `php artisan test` (18 proves, amb SQLite en memòria).
5. **Panell**: http://localhost:4200/acces (usuari de prova a sota).

## API
- Públics: `GET /api/services` · `GET /api/availability?date=AAAA-MM-DD&service_id=N` · `POST /api/appointments`
- Accés: `POST /api/login` · `GET /api/me` · `POST /api/logout`
- Administrador (token): `GET /api/admin/appointments` · `PATCH /api/admin/appointments/{id}`

## Notes
- Usuari de prova: `admin@taller.example` (només desenvolupament; canvieu la contrasenya).
- Les dades de contacte del taller són fictícies.
- Recursos de tercers: vegeu l'annex B de la memòria.

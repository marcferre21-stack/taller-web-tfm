# Backend: API REST del taller

API en **Laravel 13** (PHP 8.4 o superior) per a la plataforma web del taller de cotxes i motos. Serveix la part pública (serveis, disponibilitat, cita prèvia i formulari de contacte) i el panell del personal (cites, clients, vehicles, pressupostos, formularis de contacte i, per a l'administrador, el catàleg de serveis i els comptes). L'autenticació del personal és amb tokens de **Laravel Sanctum**.

La posada en marxa completa (base de dades, frontend, comptes de prova, Docker i producció) és al [`README.md`](../README.md) de l'arrel del projecte i a [`DESPLEGAMENT.md`](../DESPLEGAMENT.md). Aquest fitxer només descriu el backend.

## Estructura

| Ruta | Contingut |
|---|---|
| `routes/api.php` | Definició de totes les rutes, amb els límits de peticions (`throttle`) i els middleware d'accés |
| `app/Http/Controllers/Api/` | Controladors prims: serveis, disponibilitat, cites, contacte, accés i les quatre àrees del personal (cites, clients, pressupostos i formularis) |
| `app/Http/Requests/` | Validació de la disponibilitat i de la creació d'una cita (`FormRequest`) |
| `app/Http/Middleware/` | `EnsureStaff` (administrador o mecànic) i `EnsureAdmin` (només administrador) |
| `app/Models/` | Models Eloquent: `Service`, `Customer`, `Vehicle`, `Appointment`, `Quote`, `QuoteLine`, `ContactMessage` i `User` |
| `app/Services/` | `AvailabilityService` (franges lliures i regles de reserva), `CustomerVehicleResolver` (client i vehicle existents o nous) i `Notifier` (correus d'avís) |
| `app/Mail/` | Correus: cita rebuda, canvi d'estat de la cita i pressupost enviat |
| `config/taller.php` | Horari d'obertura, franges de 30 minuts, antelació de reserva i dades del negoci |
| `database/migrations/` | Migracions (13) |
| `database/seeders/` | Catàleg de serveis i comptes del personal |
| `tests/Feature/` | Proves funcionals de l'API |

## Regles de reserva

Es canvien a `config/taller.php`, sense tocar el codi:

- El taller obre de dilluns a divendres, de 8:30 a 13:00 i de 15:00 a 18:30, amb cites cada 30 minuts i una cita per franja.
- Les cites que demana el públic han de tenir 12 dies naturals d'antelació (`min_days_ahead` = 13) i com a màxim 60 dies (`max_days_ahead`).
- El personal pot reservar des d'avui mateix (`staff_min_days_ahead` = 0).
- La mateixa regla es comprova al servidor, de manera que no es pot saltar amb una petició directa.
- La reserva s'executa dins d'una transacció amb `lockForUpdate`, perquè dues persones no puguin agafar la mateixa franja alhora.

## Accés i límits

- Les rutes `/api/admin/*` exigeixen un token i un rol de personal. L'esborrat de clients i de formularis, el catàleg de serveis (`/api/admin/services`) i els comptes del personal (`/api/admin/users`) són només per a l'administrador.
- Un servei amb cites no s'esborra, es desactiva. Un administrador no pot canviar-se el rol ni esborrar el seu compte, i en canviar la contrasenya d'un compte se'n tanquen les sessions obertes.
- Límits de peticions per minut: 10 per a `POST /api/appointments`, 5 per a `POST /api/contact-messages` i 5 per a `POST /api/login`.
- Les respostes d'error segueixen les convencions de Laravel: 401 sense sessió, 403 sense permís, 422 amb errors per camp i 429 per límit de peticions.
- `Notifier` envia els correus dins d'un `try/catch`: si l'enviament falla, es deixa constància al registre i l'operació principal continua. A la beta `MAIL_MAILER=log`.

## Proves

```
php artisan test
```

Són 96 proves funcionals (cites, disponibilitat, contacte, accés, clients i vehicles, altes del personal, pressupostos, correus, seeder, catàleg de serveis i comptes del personal). S'executen amb SQLite en memòria (`phpunit.xml`), de manera que no toquen la base de dades de desenvolupament.

## Llista de rutes

La taula completa de rutes i d'accessos és al [`README.md`](../README.md) de l'arrel (secció «API»). També es pot veure amb:

```
php artisan route:list --path=api
```

## Llicència

El projecte és un treball acadèmic. Laravel és programari lliure amb [llicència MIT](https://opensource.org/licenses/MIT).

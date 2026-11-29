# Desplegament amb Docker

Mateix conjunt de contenidors per a la prova local i per a producció:

| Servei | Imatge | Funció |
|---|---|---|
| `caddy` | Caddy 2 | Única porta d'entrada (80/443), HTTPS automàtic, serveix l'API i fa de proxy del web |
| `frontend` | Node 22 | Angular amb renderitzat al servidor (SSR) |
| `backend` | PHP 8.4-FPM | API Laravel (migra i carrega dades en arrencar) |
| `db` | MySQL 8.4 | Base de dades (només accessible dins la xarxa Docker) |

## 1. Prova local de producció

A l'arrel del projecte (PowerShell):

```powershell
copy env.prod.example .env.prod
notepad .env.prod
```

Omple com a mínim `DB_PASSWORD`, `DB_ROOT_PASSWORD` i `SEED_ADMIN_PASSWORD` (contrasenyes llargues; mai a git). Deixa `SITE_ADDRESS=http://localhost`.

Genera la clau de l'aplicació i enganxa-la a `APP_KEY=` del `.env.prod`:

```powershell
docker compose --env-file .env.prod -f docker-compose.prod.yml run --rm --no-deps --entrypoint php backend artisan key:generate --show
```

Construeix i engega (la primera vegada triga uns minuts):

```powershell
docker compose --env-file .env.prod -f docker-compose.prod.yml up -d --build
docker compose --env-file .env.prod -f docker-compose.prod.yml ps
```

Obre http://localhost, ves a `/acces` i entra amb `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD`.

Per veure els registres: `docker compose --env-file .env.prod -f docker-compose.prod.yml logs -f backend`
Per aturar-ho: `... down` (afegeix `-v` només si vols esborrar també la base de dades).

> Aquest conjunt (`-f docker-compose.prod.yml`) és independent del `docker-compose.yml` de desenvolupament (que només engega MySQL al port 3307).

## 2. Servidor públic (servidor extern de la UOC, màquina Linux)

Desplegament real de la beta: Ubuntu 22.04, 2 vCPU, 2 GB de RAM, Docker ja instal·lat. Els passos són els mateixos a qualsevol servidor Linux amb Docker.

1. **Accés SSH** amb la clau de la màquina (en aquesta plataforma, port 55000). Convé afegir-hi una clau pròpia a `~/.ssh/authorized_keys`.
2. **Swap de 4 GB.** Amb només 2 GB de RAM, la compilació d'Angular i MySQL necessiten memòria addicional:
   ```bash
   sudo fallocate -l 4G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
   echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
   ```
3. **Docker Compose** (si no hi és) i permís per usar Docker sense `sudo`; cal tornar a entrar per SSH:
   ```bash
   sudo apt-get install -y docker-compose-v2
   sudo usermod -aG docker ubuntu
   ```
4. **Pujar el projecte** des del PC (sense `node_modules`, `vendor`, `.git` ni `.env*`) i desempaquetar-lo:
   ```powershell
   tar --exclude=node_modules --exclude=vendor --exclude=.git --exclude=.angular --exclude=dist --exclude=.env --exclude=.env.prod -czf $env:TEMP\taller.tgz taller-web
   scp -P 55000 -i <clau> $env:TEMP\taller.tgz ubuntu@<IP>:~/
   ```
   ```bash
   tar -xzf taller.tgz && find taller-web -name '*.sh' -exec sed -i 's/\x0d//g' {} +
   ```
5. **Crear `.env.prod`** a partir de `env.prod.example` (contrasenyes llargues i aleatòries; la clau de l'aplicació és `base64:` + `openssl rand -base64 32`).
6. **Domini gratuït amb HTTPS.** Es crea un subdomini a DuckDNS que apunta a la IP de la màquina i es defineix a `.env.prod`:
   ```
   SITE_ADDRESS=<domini>
   APP_URL=https://<domini>
   NG_ALLOWED_HOSTS=<domini>
   ```
   Caddy obté sol el certificat de Let's Encrypt (cal que els ports 80 i 443 arribin a la màquina). `NG_ALLOWED_HOSTS` és necessari perquè el renderitzat al servidor d'Angular rebutja els hosts no autoritzats (protecció contra SSRF). Pel mateix motiu, el `docker-compose.prod.yml` defineix `NG_TRUST_PROXY_HEADERS` perquè Angular accepti les capçaleres `X-Forwarded-*` que afegeix Caddy; si no, descarta el renderitzat i serveix sempre la versió de client (CSR).
7. **Construir i engegar**, una imatge cada cop per no esgotar la memòria:
   ```bash
   export COMPOSE_PARALLEL_LIMIT=1
   docker compose --env-file .env.prod -f docker-compose.prod.yml build
   docker compose --env-file .env.prod -f docker-compose.prod.yml up -d
   ```
8. **Actualitzar:** pujar els canvis (pas 4) i repetir el pas 7. Còpia de la base de dades:
   ```bash
   docker compose --env-file .env.prod -f docker-compose.prod.yml exec db sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" taller' > backup.sql
   ```

Si la IP de la màquina canvia en reiniciar-la, cal actualitzar-la a DuckDNS.

## Seguretat

- `.env.prod` conté secrets i està a `.gitignore`.
- En producció el seeder **no crea cap compte** si no hi ha contrasenya a l'entorn (no hi ha cap contrasenya per defecte).
- La base de dades no publica cap port; només el 80 i el 443 són accessibles des de fora.
- Capçaleres de seguretat (HSTS, nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy) afegides per Caddy.

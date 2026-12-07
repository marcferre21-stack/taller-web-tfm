# Analisi d'accessibilitat (axe-core)

Obre cada vista de la beta amb Chrome sense capcalera a 1280, 768 i 390 px, hi passa axe-core
(etiquetes WCAG 2.0, 2.1 i 2.2 de nivell A i AA, i bones practiques) i desa el resultat a `resultats/`.
No envia res al servidor: els formularis de cita i de contacte s'omplen pero no es desen mai.

```powershell
npm install
node axe-check.mjs                              # nomes les vistes publiques
$env:ADMIN_EMAIL = "correu-de-l-administrador"  # amb aixo tambe s'analitza el panell
$env:ADMIN_PASSWORD = "contrasenya"
node axe-check.mjs
```

Per defecte analitza `https://tallermarcferre.duckdns.org`; es pot canviar amb `BASE_URL`.
Usa el Chrome (o Edge) instal·lat; si no n'hi ha, executa `npx playwright install chromium`.

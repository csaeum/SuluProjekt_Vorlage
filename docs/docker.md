# Docker-Betrieb

Alternative zum Shared Hosting (`docs/deployment.md`):
die Website läuft als eigener Docker-Stack, auf dem Server hinter Traefik.

> **Stand 2026-10-24:** Lokal von Anfang bis Ende geprüft (Build, Erstinstallation,
> Medien-Upload, Neubau mit erhaltenen Daten, `stage` und `prod`). Der Betrieb
> hinter Traefik auf einem Server ist noch nicht durchgespielt.
> Die später ergänzten Cookie-Befehle sind in Docker noch nicht getestet.

## Aufbau

| Dienst | Image | Aufgabe |
|---|---|---|
| `app` | eigenes Image (Ziel `runtime`) | PHP-FPM 8.4 mit Sulu, Code und gebauten Assets |
| `cron` | gleiches Image wie `app` | `bin/adminconsole task:run` jede Minute (zeitgesteuertes Veröffentlichen) |
| `nginx` | eigenes Image (Ziel `nginx`) | liefert `public/` aus, alles andere geht an `sulu-fpm-<COMPOSE_PROJECT_NAME>:9000` |
| `db` | `mariadb:11.8` | Datenbank. Docker-Stacks laufen immer auf 11.8, nur All-Inkl-Projekte bleiben auf 10.6 |

Der Code steckt immer im Image. Ein Neubau (`up -d --build`) spielt also neuen
Code ein. Dauerhaft gespeichert werden nur die Daten:

| Volume | Pfad im Container | Inhalt |
|---|---|---|
| `storage` | `/app/var/storage` | hochgeladene Medien (Originale) |
| `indexes` | `/app/var/indexes` | Suchindex (SEAL Loupe) |
| `uploads` | `/app/public/uploads` | erzeugte Vorschaubilder, auch in `nginx` eingebunden |
| `db_data` | `/var/lib/mysql` | Datenbank |
| Bind-Mount `JWT_DIR` | `/app/config/jwt` (nur lesend) | MCP/OAuth-Schlüssel, nie im Image |

Das Theme-CSS des Tailwind-Bundles wird im Cache erzeugt und von PHP
ausgeliefert. Es braucht kein eigenes Volume.

Die Compose-Datei wird nie allein genutzt, sondern immer mit einem Override:

- `docker-compose.traefik.yml` für den Server (Traefik-Labels, externes Netz)
- `docker-compose.local.yml` für den lokalen Test (`http://localhost:8080`)

## Lokal testen

```bash
cp .env.docker.dist .env.docker
# .env.docker ausfüllen: APP_ENV=stage, alle CHANGE_ME durch Zufallswerte ersetzen,
# DEFAULT_URI und SULU_MCP_SERVER_URL auf http://localhost:8080
alias dc='docker compose -f docker-compose.yml -f docker-compose.local.yml --env-file .env.docker'
dc up -d --build
```

- `APP_ENV=stage` nimmt jeden Host an (`{host}` im Webspace) und sendet
  `X-Robots-Tag: noindex`. Mit `APP_ENV=prod` antwortet Sulu nur für die echte
  Domain, im Test mit `curl -H "Host: example.com" http://localhost:8080/`.
- MCP-Schlüssel: Die Schlüssel aus DDEV (`config/jwt`) gehören dem eigenen
  Benutzer und sind für den Container (uid 82) nicht lesbar. Für den Test eine
  Kopie in einem eigenen Ordner anlegen und `JWT_DIR` darauf setzen,
  `OAUTH_PASSPHRASE` ist dann die Dev-Passphrase aus `.env.dev`:
  ```bash
  mkdir -p ../jwt-docker
  docker run --rm -v "$PWD/config/jwt:/src:ro" -v "$PWD/../jwt-docker:/k" alpine:3.22 \
    sh -c 'cp /src/*.pem /k/ && chown 82:82 /k/*.pem && chmod 600 /k/private.pem'
  ```

Erstinstallation und Admin-Benutzer siehe unten. Aufräumen:

```bash
dc down        # Container weg, Daten bleiben
dc down -v     # zusätzlich alle Volumes löschen (Datenbank, Medien)
```

## Server (hinter Traefik)

Voraussetzung: Traefik-Stack mit dem externen Netz `traefik_proxy_network`,
den Entrypoints `web-http`/`websecure-https`, dem Resolver `letsEncrypt` und
den File-Middlewares `redirect-to-https`, `redirect-to-non-www`,
`security-headers-framedeny-false` und `compression` (wie bei den anderen
WSC-Projekten).

### Einmalig

```bash
git clone <repo> && cd <repo>
cp .env.docker.dist .env.docker     # APP_ENV=prod, Domain, alle Geheimnisse
mkdir -p config/jwt
openssl genrsa -aes128 -out config/jwt/private.pem 4096     # Passphrase = OAUTH_PASSPHRASE
openssl rsa -in config/jwt/private.pem -pubout -out config/jwt/public.pem
sudo chown 82:82 config/jwt/*.pem   # der Container liest als www-data (uid 82)
sudo chmod 600 config/jwt/private.pem
```

Ohne `chown` kann der Container den privaten Schlüssel nicht lesen
(„Permission denied“), und der MCP-Login scheitert. Den Schlüssel nicht mit
`chmod 644` für alle lesbar machen.

```bash
alias dc='docker compose -f docker-compose.yml -f docker-compose.traefik.yml --env-file .env.docker'
dc up -d --build
```

### Erstinstallation der Datenbank

Gleiches Vorgehen wie lokal (`docs/installation.md`, Abschnitt 4): Schema aus
dem Mapping anlegen, Migrationen nur als ausgeführt markieren. Nur die Migration mit den
Cookie-Kategorien läuft vorher einzeln.

```bash
dc exec app bin/adminconsole sulu:build prod --no-interaction
dc exec app bin/adminconsole doctrine:migrations:sync-metadata-storage
dc exec app bin/adminconsole doctrine:migrations:execute 'WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109180000' --up --no-interaction
dc exec app bin/adminconsole doctrine:migrations:version --add --all --no-interaction
dc exec app bin/adminconsole wsc:cookie-consent:import-defaults
dc exec app bin/adminconsole doctrine:schema:validate
dc exec app bin/adminconsole sulu:security:role:create
dc exec app bin/adminconsole sulu:security:user:create
dc exec app bin/adminconsole iw-sulu:theme:install corporate --webspace=website
dc exec app bin/adminconsole iw-sulu:theme:compile
```

Der Benutzer bekommt die Sprache `de`, sonst fehlen im Webspace die Rechte.
Anschließend im Admin unter „Webspaces → Cookie Consent“ die Cookies dem
Webspace zuordnen.

### Bei jedem Deployment

```bash
git pull
dc up -d --build
dc exec app bin/adminconsole doctrine:migrations:migrate --no-interaction
dc exec app bin/adminconsole iw-sulu:theme:fonts-download
dc exec app bin/adminconsole iw-sulu:theme:compile
```

Der Einstiegspunkt leert und wärmt beim Start den Cache beider Kernel.
Migrationen laufen bewusst nicht automatisch.

## Stolperfallen

- **nginx findet PHP über einen eigenen Namen pro Stack:** `app` bekommt im
  internen Netz den Alias `sulu-fpm-${COMPOSE_PROJECT_NAME}`, und nginx nutzt ihn
  über `FPM_HOST` (`docker/nginx/default.conf.template`). Der Dienstname `app`
  allein reicht nicht: nginx hängt auch am gemeinsamen Traefik-Netz, und dort
  heißen Container anderer Stacks oft ebenfalls `app`. nginx fragt dann deren
  PHP und liefert 502 („no live upstreams“). So passiert beim Umzug eines
  Projekts auf einen Server.
- **Unbekannter Host im Modus `prod`:** Sulu antwortet mit 500
  („There exists no portal for the URL …“), nicht mit 404. Hinter Traefik kommen
  nur die eingetragenen Domains an.
- **HTTPS hinter Traefik:** `TRUSTED_PROXIES=private_ranges` wird an Symfony als
  `SYMFONY_TRUSTED_PROXIES` übergeben (eingebaute Unterstützung, keine
  Änderung an `framework.yaml`). Ohne diese Einstellung erzeugt Sulu
  `http://`-Links, z. B. in der Sitemap.
- **`.env.docker` und `config/jwt/*.pem`** stehen in `.gitignore` und
  `.dockerignore`. Sie dürfen weder ins Repo noch ins Image.
- **Die Image-Versionen** (`php:8.4-fpm-alpine`, `node:24-alpine`,
  `nginx:1.28-alpine`, `mariadb:11.8`) und der Installer
  `mlocati/php-extension-installer:2.12.0` stehen im `Dockerfile` bzw. in
  `docker-compose.yml`. PHP- und Node-Version gemeinsam mit
  `.ddev/config.yaml` ändern.
- **MariaDB 11.8 im Docker-Stack:** Ein Projekt, das in Docker läuft, stellt
  auch DDEV auf 11.8 (`database.version` in `.ddev/config.yaml`). Die
  `serverVersion` in `docker-compose.yml` (`11.8.9-MariaDB`) muss vollständig
  sein, sonst bricht `cache:clear` mit `InvalidPlatformVersion` ab.

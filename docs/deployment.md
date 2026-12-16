# Deployment auf All-Inkl

Die Anleitung, um ein Projekt aus dieser Vorlage auf einem All-Inkl-Webspace
(Shared Hosting) zu installieren und live zu schalten: kein Docker, kein Node
auf dem Server, PHP 8.4. Die lokale Einrichtung steht in
`docs/installation.md`, der Docker-Betrieb in `docs/docker.md`.

**Teststand:** Der Ablauf stammt aus dem Go-live eines Kundenprojekts
(2026-10-25). Später ergänzt und auf All-Inkl noch
nicht durchgespielt: die Cookie-Befehle und die Theme-Befehle bei der
Erstinstallation, Schriften laden und Theme kompilieren beim weiteren
Deployment sowie der Weg über `doctrine:migrations:migrate`.

Platzhalter:

| Platzhalter | Bedeutung |
|---|---|
| `<account>` | KAS-Account, z. B. `w0123456` |
| `<projekt>` | Projektordner im Account, z. B. `Sulu-Projektname` |
| `<ssh-alias>` | Eintrag in `~/.ssh/config` |
| `<domain>` | Hauptdomain, z. B. `kunde.de` |
| `<test-domain>` | Test-Subdomain vor dem Go-live, z. B. `neu.kunde.de` |
| `<server-ip>` | IP des Webspace (`dig +short <account>.kasserver.com`) |

## Eckdaten

| | Wert |
|---|---|
| SSH | `ssh-<account>@<account>.kasserver.com` |
| Projektordner | `/www/htdocs/<account>/<projekt>` |
| Document-Root | `…/<projekt>/public` (im KAS: `/<projekt>/public/`) |
| PHP | `php84` explizit aufrufen. `php` ist eine andere, wechselnde Version. |
| Datenbank | MariaDB 10.6, Host `localhost` |
| Mail | SMTP `<account>.kasserver.com:587`, eigenes Sende-Postfach |

Auf dem Server vorhanden (geprüft 2026-10-24): `pdo_sqlite` (Suche), `intl`,
`gd`, `imagick`, `sodium`, `openssl`, `rsync`, `git`, `composer`. **Nicht**
vorhanden: Node, APCu, `df`.

## 1. Einmalig im KAS

- Zuerst eine Test-Subdomain (`<test-domain>`) anlegen, die Hauptdomain erst
  beim Go-live (Abschnitt 7):
  - Pfad `/<projekt>/public/`. Der Pfad ist relativ zum Account-Ordner und
    unterscheidet Groß- und Kleinschreibung.
  - PHP 8.4
  - SSL (Let's Encrypt). MCP braucht HTTPS.
- MariaDB-Datenbank anlegen.
- Sende-Postfach anlegen, z. B. `sender@<domain>`.
- Den öffentlichen SSH-Schlüssel hinterlegen.

**Passwörter** (Datenbank, Postfach): Das KAS verlangt 12–30 Zeichen mit
Ziffer, Klein- und Großbuchstaben und einem Sonderzeichen. Als Sonderzeichen
nur `_` nehmen. Es ist in `DATABASE_URL` und `MAILER_DSN` ohne Kodierung
erlaubt und macht in Shell und `.env.local` keinen Ärger.

```bash
php84 -r '$c="ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789"; do { $p=""; for($i=0;$i<29;$i++){$p.=$c[random_int(0,strlen($c)-1)];} } while (!preg_match("/\d/",$p) || !preg_match("/[a-z]/",$p) || !preg_match("/[A-Z]/",$p)); echo substr($p,0,14), "_", substr($p,14), PHP_EOL;'
```

## 2. Einmalig lokal: SSH

```
# ~/.ssh/config
Host <ssh-alias>
    HostName <account>.kasserver.com
    User ssh-<account>
    IdentityFile ~/.ssh/<schluessel>
```

- Beim ersten Mal im eigenen Terminal `ssh <ssh-alias>` aufrufen und den
  Fingerabdruck bestätigen.
- Ist der Schlüssel mit Passphrase geschützt, brauchen nicht-interaktive
  Aufrufe (rsync, Skripte, Claude Code) einen SSH-Agent mit geladenem
  Schlüssel (`SSH_AUTH_SOCK`).

## 3. Einmalig auf dem Server: `.env.local` und Schlüssel

Selbst per SSH anlegen, die Geheimnisse gehören nicht in Chat oder Repo.
Bis zum Go-live läuft die Test-Subdomain als `stage` (`{host}`, `noindex`):

```bash
cd /www/htdocs/<account>/<projekt>
umask 077
cat > .env.local <<EOF
APP_ENV=stage
APP_SECRET=$(php84 -r 'echo bin2hex(random_bytes(32));')
DATABASE_URL="mysql://<db-user>:<db-passwort>@localhost:3306/<db-name>?serverVersion=10.6.23-MariaDB&charset=utf8mb4"
MAILER_DSN=smtp://sender%40<domain>:<mail-passwort>@<account>.kasserver.com:587
SULU_ADMIN_EMAIL=sender@<domain>
DEFAULT_URI=https://<test-domain>
SULU_MCP_SERVER_URL=https://<test-domain>
OAUTH_PASSPHRASE=$(php84 -r 'echo bin2hex(random_bytes(32));')
OAUTH_ENCRYPTION_KEY=$(php84 -r 'echo bin2hex(random_bytes(32));')
ALTCHA_HMAC_KEY=$(php84 -r 'echo bin2hex(random_bytes(32));')
CRON_TOKEN=$(php84 -r 'echo bin2hex(random_bytes(32));')
EOF
```

- `serverVersion` vorher auf dem Server prüfen (`SELECT VERSION()`) und
  vollständig eintragen, sonst schlägt `cache:clear` mit
  `InvalidPlatformVersion` fehl.
- Alle Geheimnisse sind eigene Zufallswerte, nie die Dev-Werte aus `.env.dev`.
  Ohne `APP_SECRET` bricht Sulu ab („Key cannot be empty“).
- Passwörter in `DATABASE_URL` und `MAILER_DSN` stehen in einer URL.
  Sonderzeichen außer `_`, `-`, `.` und `~` dort URL-kodieren, z. B. `/` als
  `%2F`, `@` als `%40`, `:` als `%3A`, `#` als `%23`. Sonst bricht jede Seite
  mit 500 ab, beim Mailer mit „The mailer DSN is invalid“. Am einfachsten
  Passwörter mit `_` als einzigem Sonderzeichen erzeugen (Abschnitt 1).
- `ALTCHA_HMAC_KEY` signiert die Captcha-Aufgaben der Formulare. Ohne den Wert
  liefert `/altcha/challenge` einen Fehler und kein Formular mit Altcha-Feld
  lässt sich absenden. Pro Umgebung ein eigener Wert.
- `CRON_TOKEN` schaltet die Cron-URL frei (Abschnitt 8). Ohne den Wert liefert
  sie 404.
- `DEFAULT_URI` muss mit `https://` beginnen. Der Sitemap-Dump legt seine
  Dateien nach diesem Schema ab, mit `http://` findet Sulu sie bei
  HTTPS-Aufrufen nicht.
- `SULU_ADMIN_EMAIL` muss das Sende-Postfach sein. Es ist der Absender aller
  Mails, und All-Inkl lehnt fremde Absender ab.
- Im `MAILER_DSN` ist das `@` der Postfach-Adresse als `%40` geschrieben.

MCP-Schlüssel mit der Passphrase aus `.env.local`:

```bash
mkdir -p config/jwt
P=$(grep ^OAUTH_PASSPHRASE= .env.local | cut -d= -f2)
openssl genrsa -aes128 -passout pass:$P -out config/jwt/private.pem 4096
openssl rsa -in config/jwt/private.pem -passin pass:$P -pubout -out config/jwt/public.pem
chmod 600 config/jwt/private.pem
openssl pkey -in config/jwt/private.pem -passin pass:$P -pubout | cmp - config/jwt/public.pem && echo "Schlüssel OK"
```

## 4. Build lokal

Auf dem Server gibt es kein Node. Gebaut wird lokal in einem eigenen Ordner,
damit das DDEV-Projekt mit seinen Dev-Paketen unberührt bleibt. Composer und
Node laufen in Docker:

```bash
B=../<projekt>-build
git worktree add --detach $B origin/main      # oder den Commit/Tag, der live gehen soll

docker run --rm --user $(id -u):$(id -g) -e COMPOSER_HOME=/tmp/composer -v $PWD/$B:/app -w /app composer:2 \
  install --no-dev --no-scripts --no-progress --prefer-dist --optimize-autoloader --classmap-authoritative --ignore-platform-reqs

docker run --rm --user $(id -u):$(id -g) -e HOME=/tmp -e npm_config_cache=/tmp/npm -v $PWD/$B:/app -w /app node:24-alpine \
  sh -c 'npm ci && npm run build && cd assets/admin && npm ci && npm run build'
```

- `--ignore-platform-reqs` ist hier unbedenklich: Welche Dateien installiert
  werden, legt die `composer.lock` fest. Die Plattform (PHP 8.4 mit allen
  Erweiterungen) ist auf dem Server geprüft.
- Erst Website, dann Admin bauen. `npm run build` löscht `public/build/`
  komplett, also auch den Admin-Build.
- Der Autoloader ist „authoritative“: Er kennt nur Klassen, die beim Build
  vorhanden waren. Neue PHP-Klassen brauchen einen neuen Build (oder
  `composer dump-autoload` mit denselben Optionen).

## 5. Übertragen

```bash
rsync -az -e ssh \
  --exclude .git --exclude /var/ --exclude /public/uploads/ --exclude /public/bundles/ \
  --exclude /.env.local --exclude /config/jwt/ --exclude node_modules/ \
  --exclude /.ddev/ --exclude /.idea/ --exclude /tests/ --exclude /.forgejo/ --exclude /.github/ \
  --exclude /docker/ --exclude /Dockerfile --exclude /.dockerignore --exclude '/docker-compose*.yml' --exclude /.env.docker.dist \
  $B/ <ssh-alias>:/www/htdocs/<account>/<projekt>/
```

- Bewusst **ohne** `--delete`. `public/bundles/` entsteht erst auf dem Server
  (`assets:install`) und würde sonst gelöscht.
- Übertragen werden ca. 22.000 Dateien (370 MB), beim ersten Mal rund 100 MB
  über die Leitung.
- **Einzelne Dateien** (z. B. nur eine geänderte Konfiguration) immer mit
  `--no-perms --chmod=D755,F644` übertragen, siehe Stolperfallen (403).

## 6. Auf dem Server

**Erstinstallation** (leere Datenbank vorher prüfen):

```bash
cd /www/htdocs/<account>/<projekt>
php84 bin/adminconsole cache:clear
php84 bin/websiteconsole cache:clear
php84 bin/adminconsole sulu:build prod --no-interaction
php84 bin/adminconsole doctrine:migrations:sync-metadata-storage
# Cookie-Kategorien anlegen, muss vor "version --add --all" laufen
php84 bin/adminconsole doctrine:migrations:execute 'WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109180000' --up --no-interaction
php84 bin/adminconsole doctrine:migrations:version --add --all --no-interaction
php84 bin/adminconsole wsc:cookie-consent:import-defaults
php84 bin/adminconsole doctrine:schema:validate          # muss "in sync" melden
php84 bin/adminconsole assets:install public
php84 bin/adminconsole sulu:media:init
php84 bin/adminconsole sulu:security:role:create Admin Sulu
php84 bin/adminconsole sulu:security:user:create <benutzer> <vorname> <nachname> <email> de Admin '<passwort>'
php84 bin/adminconsole iw-sulu:theme:install corporate --webspace=website
php84 bin/adminconsole iw-sulu:theme:compile
```

Das zweite Kompilieren ist nötig, siehe `docs/installation.md`, Abschnitt 4.

Danach im Admin der Rolle die Sprache `de` und die Artikel-Rechte geben
(siehe `docs/installation.md`, Abschnitt 6). Anschließend unter „Webspaces →
Cookie Consent“ die Cookies dem Webspace zuordnen.

**Sonderweg über Migrationen:** Wird die Datenbank statt mit `sulu:build` über
`doctrine:migrations:migrate` aufgebaut, vorher die drei Upgrade-Migrationen des
Form-Bundles markieren. Sonst entfernt `Version20260702120000` (Bug in
`sulu/form-bundle` 3.0.1,
[Issue #441](https://github.com/sulu/SuluFormBundle/issues/441)) zwei Foreign
Keys von `fo_dynamics`:

```bash
for v in Version20260610110836 Version20260610170945 Version20260702120000; do
  php84 bin/adminconsole doctrine:migrations:version "Sulu\\Bundle\\FormBundle\\Migrations\\$v" --add --no-interaction
done
```

Auf diesem Weg läuft die Cookie-Migration mit `migrate` mit, danach ist von den
Cookie-Befehlen nur `wsc:cookie-consent:import-defaults` nötig. Außerdem
`php84 bin/adminconsole sulu:page:initialize` ausführen, sonst liefert der
Webspace 404. Mit `sulu:build` ist das nicht nötig.

**Bei jedem weiteren Deployment** (nach Build und Übertragung):

```bash
php84 bin/adminconsole cache:clear
php84 bin/websiteconsole cache:clear
php84 bin/adminconsole doctrine:migrations:migrate --no-interaction
php84 bin/adminconsole assets:install public
php84 bin/adminconsole iw-sulu:theme:fonts-download
php84 bin/adminconsole iw-sulu:theme:compile
php84 bin/websiteconsole fos:httpcache:clear
```

- **`cache:clear` vor `migrate`:** `var/` wird nicht übertragen. Der alte
  Container-Cache kennt die Migrationspfade neuer Bundles nicht, `migrate`
  führt sonst nur einen Teil der Migrationen aus (Erfahrung 2026-12-16: nur die
  Projekt-Migration, die Bundle-Migrationen fehlten). Danach
  `doctrine:migrations:status` prüfen: `New` muss 0 sein.
- `iw-sulu:theme:fonts-download` meldet, wenn der Server Google nicht erreicht.
  Dann lädt das Theme die Schriften weiter von `fonts.googleapis.com`.
- `iw-sulu:theme:compile` baut das Theme-CSS mit dem aktuellen Stand des Bundles
  neu. Es liegt in `var/cache/iw_sulu_tailwind_theme/`, das `cache:clear` nicht
  anfasst.
- `fos:httpcache:clear` leert den HTTP-Cache von Sulu. `cache:clear` lässt ihn
  stehen, ohne den Schritt liefert die Website noch die alten Seiten aus.
- Bei einer geänderten Webspace-XML zusätzlich
  `var/cache/<admin|website>/<env>/sulu` löschen.

**Cronjob im KAS** einmalig anlegen, siehe Abschnitt 8.

**Prüfen:**

| Aufruf | erwartet |
|---|---|
| `/`, `/admin/`, `/robots.txt`, `/sitemap.xml` | 200 |
| Antwort-Header bei `APP_ENV=stage` | `X-Robots-Tag: noindex` |
| `/.well-known/oauth-protected-resource/admin/mcp` | 200, URLs mit `https://<domain>` |
| `POST /admin/mcp` ohne Token | 401 mit `WWW-Authenticate: Bearer …` |
| `/cron/task-run/falsch` | 404 |
| `/cron/task-run/<CRON_TOKEN>` | 200 `OK` |
| `php84 bin/adminconsole mailer:test <adresse> --from=sender@<domain>` | Mail kommt an |
| `ls -ld /www/htdocs/<account>/<projekt>` | `drwxr-xr-x` (755) |

MCP aus Claude Code:
`claude mcp add --transport http <name> https://<domain>/admin/mcp`, dann
`/mcp`, im Browser einloggen und zustimmen.

## 7. Go-live auf `<domain>`

Der Webspace (`config/webspaces/*.xml`) kennt für `prod` die Hauptdomain
(`main="true"`) und leitet `www.` per 301 dorthin weiter (Pfad und Query
bleiben erhalten). Die Test-Subdomain dort als weitere `redirect`-Zeile
eintragen, damit alte Links weiter funktionieren. Jede andere Domain liefert
in `prod` 500.

1. DNS der Domain auf All-Inkl umstellen und abwarten, bis öffentliche
   Resolver `<server-ip>` liefern (`dig +short @1.1.1.1 <domain>`).
2. Im KAS `<domain>` und `www.<domain>` auf den Document-Root
   `/<projekt>/public/` legen und SSL aktivieren.
3. In `.env.local`: `APP_ENV=prod`, `DEFAULT_URI` und `SULU_MCP_SERVER_URL`
   auf `https://<domain>`.
4. Caches leeren: `cache:clear` beider Kernel und
   `php84 bin/websiteconsole fos:httpcache:clear`.
5. Cron-URL im KAS auf `https://<domain>/cron/task-run/<CRON_TOKEN>`
   umstellen.
6. Prüfen wie in Abschnitt 6, zusätzlich: kein `X-Robots-Tag: noindex`,
   `<meta name="robots" content="index,follow">`, Sitemap mit
   `https://<domain>/…`, `www.` und Test-Subdomain leiten per 301 weiter,
   `http://` leitet auf `https://`. MCP in Claude Code neu verbinden
   (`…/admin/mcp` der Hauptdomain).
7. Redirects der alten URLs im Redirect-Bundle pflegen, Sitemap in der Search
   Console einreichen.

## 8. Cronjob im KAS

Für zeitgesteuertes Veröffentlichen (Automation-Bundle). Cronjobs im KAS
können nur eine URL aufrufen, keinen Konsolenbefehl. Deshalb führt die URL
`/cron/task-run/<CRON_TOKEN>` (`src/Controller/CronController.php`) dasselbe
aus wie `bin/adminconsole task:run`.

Cronjob anlegen:

| Feld | Wert |
|---|---|
| Protokoll / Pfad | `https://` + `<domain>/cron/task-run/<CRON_TOKEN aus .env.local>` |
| Ausführungsintervall | minütlich, alle `1` Minuten |
| HTTP Benutzer / Passwort | leer lassen (der Token schützt die URL) |
| E-Mail-Adresse | leer lassen, sonst kommt jede Minute eine Mail |

- Die Antwort ist `OK` (200). Ein falscher oder fehlender Token liefert 404,
  ein Fehler beim Ausführen 500 (Details im Fehlerlog, in `prod`/`stage` über `php://stderr`).
- Die Antwort wird nie gecacht (`no-store`), jeder Aufruf erreicht PHP.
- Der Token steht in der Cron-URL und damit in den Zugriffs-Logs des Servers.
  Bei Verdacht einfach in `.env.local` und im KAS durch einen neuen ersetzen.

Von Hand prüfen:

```bash
curl -s https://<domain>/cron/task-run/<CRON_TOKEN>    # OK
```

## 9. Sitemap

Sulu liefert `/sitemap.xml` (Index) und `/sitemaps/pages-1.xml` usw. ohne
weiteres Zutun aus und erzeugt sie beim Abruf. Ein Dump per Cron
(`sulu:website:dump-sitemap`) ist auf All-Inkl nicht möglich, weil KAS-Cronjobs
keine Konsolenbefehle ausführen, und auch nicht nötig.

- In der Google Search Console `https://<domain>/sitemap.xml`
  einreichen. `public/robots.txt` verweist bereits darauf.

## Stolperfallen

- **404 von Apache für alles**, auch für `robots.txt`: Der Document-Root im
  KAS zeigt nicht auf `public/`. Änderungen im KAS brauchen ein paar Minuten.
- **403 von Apache für alles** nach einem Teil-Deploy: `rsync -a` überträgt
  die Rechte des Quellordners auf den Projektordner. Ein `mktemp -d`-Ordner hat
  `700`, danach kommt Apache nicht mehr hinein. Einzelne Dateien nur mit
  `--no-perms --chmod=D755,F644` übertragen und danach `ls -ld` prüfen
  (Projektordner muss `755` sein).
- **`APP_ENV=prod` auf einer anderen Domain** als im Webspace eingetragen:
  Sulu antwortet mit 500 („There exists no portal for the URL“). Für
  Test-Domains deshalb `stage` nutzen (`{host}`, `noindex`).
- **Alte Seiten nach dem Deploy:** Der HTTP-Cache von Sulu
  (`var/share/<env>/http_cache`) überlebt `cache:clear`. Immer
  `fos:httpcache:clear` hinterher.
- **KAS-Cronjobs rufen nur URLs auf.** `bin/adminconsole task:run` und
  `sulu:website:dump-sitemap` lassen sich nicht per Cron ausführen. Dafür gibt
  es die Cron-URL. Die Sitemap braucht keinen Dump.
- **Logs:** In `prod`/`stage` schreibt Monolog nach `php://stderr`, also ins
  Apache-Fehlerlog. All-Inkl stellt die Logs erst nachts bereit
  (`/www/htdocs/<account>/logs`). Für eine schnelle Fehlersuche Befehle per
  SSH mit `php84 bin/…` ausführen, die Konsole zeigt Fehler direkt an.
- Der `Authorization`-Header kommt bei PHP an (`public/.htaccess`). Ohne ihn
  würde MCP mit 401 scheitern.
- **„404 Not Found – openresty“ (oder ein anderer fremder Server) nach der
  DNS-Umstellung:** Das ist der alte Server. Ein lokaler Resolver (z. B. der
  Router) liefert noch die alte IP. Gegen All-Inkl direkt prüfen:
  `curl --resolve <domain>:443:<server-ip> https://<domain>/` oder
  `dig @1.1.1.1 <domain>`.
- Die Webspace-Weiterleitung von `www.` und der Test-Subdomain greift nur für
  Pfade, die es gibt. Ein unbekannter Pfad liefert auf der alten Domain
  direkt 404.

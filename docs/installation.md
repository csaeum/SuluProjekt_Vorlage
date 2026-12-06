# Installation

Alle Befehle, um das Projekt lokal (DDEV) aufzusetzen. Die Installation auf dem
Server steht in `docs/deployment.md` oder `docs/docker.md`. Projektüberblick und
Entscheidungen stehen in `Projekt.md`, der aktuelle Arbeitsstand in `STATUS.md`.

> **Teststand:** Die lokale Einrichtung wurde am 2026-10-23 Schritt für Schritt
> geprüft. Ein kompletter Durchlauf ab einem frischen Klon steht noch aus. Die
> Befehlsfolge für eine leere Datenbank (Abschnitt 4) ist seit 2026-11-30 geprüft.

## Voraussetzungen

- DDEV mit Docker
- `openssl` auf dem Rechner (für die MCP-Schlüssel)
- Zugriff auf das Forgejo-Repo

Alle `ddev`-Befehle laufen im Projektverzeichnis:

```bash
cd ~/Entwicklungsumgebung/Forgejo/Komplett-Projekte/SuluProjekt_<Name>
```

## 0. Neues Projekt aus der Vorlage

Die Vorlage läuft mit neutralen Standardwerten. Für ein neues Projekt zuerst
ein leeres Repo `SuluProjekt_<Name>` in Forgejo anlegen, dann:

```bash
git clone http://forgejo-git.localdomain/Komplett-Projekte/SuluProjekt_Vorlage.git SuluProjekt_<Name>
cd SuluProjekt_<Name>
git remote rename origin vorlage
git remote add origin ssh://git@forgejo-git.localdomain:2222/Komplett-Projekte/SuluProjekt_<Name>.git
git config remote.vorlage.tagOpt --no-tags
git tag -d $(git tag)
```

**Von außerhalb des eigenen Netzes** ist das Forgejo nicht die richtige Adresse.
Dann in der ersten Zeile
`https://github.com/csaeum/SuluProjekt_Vorlage.git` verwenden (nur lesen) und
die `origin`-Zeile erst ausführen, wenn das Projekt-Repo erreichbar ist. Die
drei WSC-Bundles lädt `composer` aus den Repositories, die in der
`composer.json` stehen. Diese Adressen müssen erreichbar sein.

Die letzten beiden Zeilen verhindern, dass die Tags der Vorlage im Projekt
landen. Sonst kollidieren sie mit den Tags des Projekts und würden mit
`git push --tags` ins Projekt-Repo übertragen.

Die Vorlage bleibt als Gegenstelle `vorlage` erhalten. Darüber kommen später
Sulu-, Symfony- und Bundle-Updates ins Projekt, siehe `docs/vorlage-updates.md`.

Vor dem ersten `ddev start` diese Stellen auf das Projekt umstellen:

| Datei | Wert in der Vorlage |
|---|---|
| `composer.json` | `name: wsc/sulu-vorlage` und `description`, danach `composer update --lock` (nur der Hash in der `composer.lock` ändert sich) |
| `.ddev/config.yaml` | `name: sulu-vorlage` (ergibt die Dev-Domain `<name>.ddev.site`) |
| `.env.dev` | `SULU_MCP_SERVER_URL` und `DEFAULT_URI` auf die Dev-Domain |
| `config/webspaces/website.xml` | Name `Website`, Key `website`, Theme `wsc/website`, Domains `example.com` und `sulu-vorlage.ddev.site`. Die Datei nach dem Key benennen. |
| `themes/wsc-website/theme.json` | `wsc/website`, den Ordner passend umbenennen |
| `public/robots.txt` | Sitemap-URL `https://example.com/sitemap.xml` |
| `.forgejo/workflows/ci.yml`, `.github/dependabot.yml`, `.github/workflows/release.yml` | Kopf- und Fußzeile `Sulu-Vorlage` |
| `.idea/modules.xml` | `SuluProjekt_Vorlage.iml` |
| `.env.docker.dist` (nur Docker) | `COMPOSE_PROJECT_NAME`, `TRAEFIK_ROUTER`, Domains `example.com` |
| `docker-compose.yml` (nur Docker) | Fallback `sulu-vorlage` für Image-Name und FPM-Alias |
| `docker-compose.traefik.yml` (nur Docker) | Fallback `sulu-vorlage` für den Traefik-Router |
| `README.md` | Titel und Beschreibung des Projekts |
| `docs/deployment.md` (nur Shared Hosting) | Platzhalter `<account>`, `<projekt>`, `<ssh-alias>`, `<domain>` |
| `Projekt.md`, `STATUS.md` | Projektbeschreibung, Hosting-Ziel und Arbeitsstand |

Kontrolle vor dem Commit, dass nichts vergessen wurde. Ausgenommen sind die
beiden Anleitungen mit Beispielwerten und die `.env` (dort steht `example.com`
nur in einem Kommentar):

```bash
git grep -n -i "sulu-vorlage\|example\.com\|wsc/website" -- . ':!docs/installation.md' ':!docs/docker.md' ':!.env'
```

Übrig bleiben dürfen nur Treffer, die bewusst die Vorlage meinen (z. B. in
`Projekt.md`), und ohne Docker die Treffer in `.env.docker.dist` und den
`docker-compose*.yml`.

Danach committen und `main` nach `origin` pushen.

## 1. Lokal: Projekt holen und DDEV starten

```bash
git clone ssh://git@forgejo-git.localdomain:2222/Komplett-Projekte/SuluProjekt_<Name>.git
cd SuluProjekt_<Name>
ddev start
```

DDEV schreibt beim Start eine eigene `.env.local` mit DB- und Mailer-Daten.
`APP_ENV=dev` kommt aus `.ddev/config.yaml`. Die Dev-Werte für `APP_SECRET`,
`OAUTH_*` und `SULU_MCP_SERVER_URL` stehen in `.env.dev` (keine Geheimnisse).

## 2. Lokal: PHP-Abhängigkeiten

```bash
ddev composer install
```

## 3. Lokal: MCP-Schlüssel erzeugen

Der MCP-Server (OAuth) signiert seine Tokens mit einem RSA-Schlüsselpaar. Ohne
Schlüssel antwortet `/admin/mcp` mit „Invalid key supplied“.

Im eigenen Terminal (nicht im DDEV, `openssl` fragt die Passphrase ab):

```bash
mkdir -p config/jwt
openssl genrsa -aes128 -out config/jwt/private.pem 4096
openssl rsa -in config/jwt/private.pem -pubout -out config/jwt/public.pem
```

- Passphrase lokal: **`ddev-local-oauth-passphrase-not-a-secret`**. Sie muss
  exakt dem Wert `OAUTH_PASSPHRASE` in `.env.dev` entsprechen. Der erste Befehl
  fragt zweimal, der zweite einmal.
- `config/jwt/*.pem` steht in `.gitignore` und kommt nie ins Repo.

Prüfen, ob Passphrase und Schlüsselpaar zusammenpassen:

```bash
openssl pkey -in config/jwt/private.pem -passin pass:ddev-local-oauth-passphrase-not-a-secret -pubout \
  | cmp - config/jwt/public.pem && echo "Schlüssel OK"
```

## 4. Lokal: Datenbank anlegen

**Neue, leere Datenbank (frisch geklont):** `sulu:build` legt das komplette
Schema aus dem Mapping an, inklusive aller Bundle-Tabellen. Danach werden die
Migrationen nur als ausgeführt markiert, weil ihre Tabellen schon existieren.
**Ausnahme:** Die Datenmigration `Version20261109180000` des Consent-Bundles legt
die fünf Cookie-Kategorien an. Sie muss **vor** dem Markieren einzeln laufen.

```bash
ddev exec bin/adminconsole sulu:build dev
ddev exec bin/adminconsole doctrine:migrations:sync-metadata-storage   # legt die Migrations-Tabelle an
# Anführungszeichen um den ganzen Befehl, sonst verschluckt ddev exec die Backslashes
ddev exec "bin/adminconsole doctrine:migrations:execute 'WSC\SuluOrestbidaCookieConsentBundle\Migrations\Version20261109180000' --up --no-interaction"
ddev exec bin/adminconsole doctrine:migrations:version --add --all --no-interaction
ddev exec bin/adminconsole wsc:cookie-consent:import-defaults   # Standard-Cookies
ddev exec bin/adminconsole doctrine:schema:validate   # muss "in sync" melden
```

`sulu:build` führt den Standard-Import der Cookies nicht selbst aus, deshalb der
eigene Befehl. Danach im Admin unter „Webspaces → Cookie Consent“ die Cookies dem
Webspace zuordnen, sonst sind sie dort nicht ausgewählt. Die nötige Berechtigung
steht in Abschnitt 6.

Für die Platzhalter des Themes (Modus `delegated`, Adapter des Consent-Bundles)
müssen die Cookies der genutzten Dienste zugeordnet sein: `youtube-video`,
`vimeo-video`, `openstreetmap` und `carto`. Ein Block mit dem Dienst „Other
third-party content“ (`embed`) bleibt gesperrt, im Block den Dienst wählen.

Danach ein Theme anlegen, dem Webspace zuweisen und kompilieren:

```bash
ddev exec bin/adminconsole iw-sulu:theme:install corporate --webspace=website
ddev exec bin/adminconsole iw-sulu:theme:compile
```

`theme:install` kompiliert zwar selbst, das Ergebnis lädt die Schriften aber
noch von `fonts.googleapis.com`. Erst das zweite `theme:compile` stellt den
`@import` auf die selbst gehostete Kopie unter `/iw-theme/fonts/` um. Prüfen:
`ddev exec bin/adminconsole iw:tailwind-theme:check` muss „All critical checks
passed“ melden.

**Bestehende Datenbank (nach `git pull`):** nur neue Migrationen ausführen.

```bash
ddev exec bin/adminconsole doctrine:migrations:migrate --no-interaction
ddev exec bin/adminconsole doctrine:schema:validate
```

Vor größeren Migrationen einen Snapshot anlegen:

```bash
ddev snapshot --name=vor-migration
# zurück: ddev snapshot restore vor-migration
```

## 5. Lokal: Assets bauen

Website (Webpack Encore, Tailwind 4, Theme-Bundle):

```bash
ddev npm install
ddev npm run build
```

Sulu-Admin (enthält die Theme-Verwaltung des Tailwind-Bundles):

```bash
ddev exec "cd assets/admin && npm install && npm run build"
ddev exec bin/adminconsole sulu:admin:validate-build   # "JS Build is up to date"
```

**Reihenfolge:** Erst die Website, dann den Admin bauen. `npm run build` der
Website leert `public/build` und damit auch `public/build/admin`. Fehlt der
Admin-Build, bleibt `/admin/` leer (`/build/admin/main.….js` liefert 404).
Nach Änderungen an den `file:`-Paketen im Admin (z. B. den Admin-JS-Paketen
der WSC-Bundles) `rm -rf assets/admin/node_modules/<paket>` und neu
installieren, npm legt `file:`-Abhängigkeiten als Kopie ab.

**Nach jedem `composer update` von Sulu** gilt das auch für die Sulu-Pakete
selbst: `rm -rf assets/admin/node_modules/sulu-*`, dann `npm install` und
`npm run build` im Admin-Verzeichnis. `npm install` allein erkennt die neuen
Dateien in `vendor/` nicht, der Admin bleibt auf dem alten Stand. Ein
veralteter Admin zeigt sich so: Seiten mit Texteditor (z. B. „Neues
Formular“) bleiben leer, die Konsole meldet
`Cannot read properties of undefined (reading 'map')`. Prüfen mit
`diff -rq vendor/sulu/sulu/src/Sulu/Bundle/AdminBundle/Resources/js assets/admin/node_modules/sulu-admin-bundle`
(keine Ausgabe heißt aktuell). Danach den Cache leeren, sonst lädt die Seite
weiter das alte Bundle.

npm 11 meldet blockierte Install-Scripts für `core-js` und
`@fortawesome/fontawesome-free`. Die nicht freigeben, sie zeigen nur Hinweistexte.

## 6. Lokal: Cache leeren und prüfen

```bash
ddev exec bin/adminconsole cache:clear
ddev exec bin/websiteconsole cache:clear
```

| Aufruf | erwartet |
|---|---|
| https://sulu-vorlage.ddev.site/ | 200 |
| https://sulu-vorlage.ddev.site/admin/ | 200 (Login) |
| `/.well-known/oauth-protected-resource/admin/mcp` | 200 |
| `POST /admin/mcp` ohne Token | 401 mit `WWW-Authenticate: Bearer …` |

```bash
curl -sk -X POST -o /dev/null -w '%{http_code}\n' https://sulu-vorlage.ddev.site/admin/mcp
```

Den Admin-Benutzer gibt es nach `sulu:build dev`. Seiner Rolle im Admin unter
Kontakte → Personen → Berechtigungen die Sprache `de` zuweisen, sonst fehlen im
Webspace `website` die Rechte (Rollen gelten pro Sprache).

Die Artikeltypen des Tailwind-Bundles (Blogbeitrag, Nachrichten, Veranstaltung)
bringen eigene Berechtigungen mit (`sulu.article.articles_publications`,
`…_news`, `…_events`). Sie stehen in derselben Rollen-Ansicht unter „Artikel“
und müssen der Rolle einmal gegeben werden.

Die WSC-Bundles bringen Webspace-Berechtigungen mit: Consent
(`wsc.cookie_consent.webspaces.website`, dazu `wsc.cookie_consent.cookies` für
die Cookie-Liste) und walkerOS (`wsc.walkeros.webspaces.website`).
Sie erscheinen im Admin unter Einstellungen → Benutzerrollen → Rolle → Webspaces
als zwei Zeilen „webspaces.website“ und müssen der Rolle einmal gegeben werden
(Ansehen und Bearbeiten), sonst fehlen im Webspace die Tabs „Cookie Consent“
und „WalkerOS“. Danach den Admin neu laden. Die Bundle-Migrationen (Tabellen
für Cookies, Consent- und walkerOS-Einstellungen) laufen mit
`bin/adminconsole doctrine:migrations:migrate` mit, in der Entwicklung nur nach
Bestätigung.

**Captcha für Formulare (Altcha):** Das Bundle `wsc/sulu-form-altcha-bundle`
bringt den Feldtyp „Altcha (spam protection)“ fürs Form-Bundle mit. Lokal gibt
`.env.dev` einen Dev-Schlüssel (`ALTCHA_HMAC_KEY`), auf dem Server steht ein
eigener Zufallswert in `.env.local` (`docs/deployment.md`) bzw. in
`.env.docker` (`docs/docker.md`). Im Admin das Feld in jedem Formular für jede
Sprache hinzufügen, sonst hat diese Sprache kein Captcha. Das Widget kommt über
`templates/form/altcha_blocks.html.twig`, eingebunden in den Override
`templates/bundles/ItechWorldSuluTailwindThemeBundle/forms/_sulu_form.html.twig`
(Kopie der Bundle-Datei mit einer Änderung, nach Theme-Updates vergleichen).
Der Feldwert wird weder gespeichert noch per Mail verschickt.

Ohne Admin-Benutzer Rolle vor Benutzer anlegen:

```bash
ddev exec bin/adminconsole sulu:security:role:create
ddev exec bin/adminconsole sulu:security:user:create
```

## 7. Lokal: Qualitätsprüfungen (wie in der CI)

Die Prüfungen des CI-Jobs `php`:

```bash
ddev composer audit --locked
ddev composer lint-composer
ddev composer lint-php-cs
ddev composer phpstan
ddev exec vendor/bin/rector process --dry-run
ddev composer lint-twig-cs
ddev composer lint-twig
ddev composer lint-yaml
ddev composer lint-xliff
ddev composer lint-container
ddev composer lint-doctrine
```

Der zweite CI-Job `sicherheit` (Gitleaks, Trivy, Semgrep) ist hier nicht
enthalten, siehe `.forgejo/workflows/ci.yml`. `composer lint` ruft zusätzlich
Prüfungen auf, die nicht zur CI gehören.

## 8. Neue Bundles oder Entity-Änderungen: Migration erzeugen

Immer mit Namespace, sonst landet die Datei in `vendor/sulu/sulu/…`:

```bash
ddev exec bin/adminconsole doctrine:migrations:diff --namespace=DoctrineMigrations
# Datei in migrations/ prüfen, dann:
ddev exec bin/adminconsole doctrine:migrations:migrate --no-interaction
```

Nach Änderungen am Routing beide Kernel prüfen:

```bash
ddev exec bin/adminconsole debug:router
ddev exec bin/websiteconsole debug:router
```

---

## Produktion

- **Shared Hosting (All-Inkl):** `docs/deployment.md`
- **Docker hinter Traefik:** `docs/docker.md`

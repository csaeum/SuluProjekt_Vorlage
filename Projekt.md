# Projekt: Sulu-Vorlage (WSC)

Vorlage für neue WSC-Sulu-Projekte: Sulu 3 mit Tailwind-Theme-Bundle,
blockbasierten Seitenvorlagen, Blog/News/Events, Formularen und MCP-Server.
Entstanden aus einem Kundenprojekt, die projektspezifischen Namen sind durch
neutrale Standardwerte ersetzt.

Ein neues Projekt startet mit `docs/installation.md`, Abschnitt 0 „Neues
Projekt aus der Vorlage“. Dort steht, welche Stellen umzubenennen sind.

Die Vorlage ist die Quelle für alle gemeinsamen Änderungen (Sulu, Symfony,
Bundles, CI, Doku). Projekte holen sie per `git merge vorlage/main`, siehe
`docs/vorlage-updates.md`.

**Tags:** Schema `vJJJJ-MM-X` (Jahr, Monat, laufende Nummer im Monat ab 1),
z. B. `v2026-11-1`, `v2026-11-2`, `v2026-12-1`. Gilt für die Vorlage und für
die Projekte. Nicht jeder Merge bekommt einen Tag, nur ein Stand, der
festgehalten werden soll (z. B. ein Release oder ein Go-live). Die Historie
wurde am 2026-11-30 neu begonnen. Frühere Tags (bis `v2026-11-6`) gibt es in
diesem Repo nicht, ihre Nummern werden nicht neu vergeben.

**Lizenz:** AGPL v3 (`LICENSE`, `"license": "AGPL-3.0-or-later"` in
`composer.json` und `package.json`). Neue Quelldateien bekommen den
AGPL-Header aus den globalen Regeln. Ausnahme: `assets/admin/package.json`
stammt aus dem Sulu-Skeleton und behält dessen `MIT`.

**Hosting-Ziele (pro Projekt eines wählen):**

- **Shared Hosting** (z. B. All-Inkl): kein Docker, kein Node auf dem Server.
  Ablauf in `docs/deployment.md`.
- **Docker** hinter Traefik: `Dockerfile`, `docker-compose.yml` plus Override
  (`docker-compose.traefik.yml` oder `docker-compose.local.yml`),
  `.env.docker.dist`. Ablauf in `docs/docker.md`.

## Domain / Webspace (Standardwerte der Vorlage)

| Domain | Webspace-Key | Theme | Locale | Dev-URL (DDEV) |
|---|---|---|---|---|
| example.com | `website` | `wsc/website` | `de` | https://sulu-vorlage.ddev.site |

Ein einziger Webspace, `config/webspaces/website.xml`, mit den Umgebungen
`dev`/`test`/`stage`/`prod`.

## Stack (Stand Paketprüfung 2026-12-16)

| Paket | Version | Zweck |
|---|---|---|
| `sulu/sulu` (Basis: `sulu/skeleton` 3.0.10) | `~3.0.11` (installiert 3.0.12) | CMS-Kern (Page, Article, Snippet, Route, Search/SEAL) |
| Symfony | `7.4.*` | Framework. Symfony 8 ist **nicht** möglich, weil das Tailwind-Bundle `symfony/framework-bundle ^7.0` verlangt. |
| `itech-world/sulu-tailwind-theme-bundle` ([steeven-th/SuluTailwindThemeBundle](https://github.com/steeven-th/SuluTailwindThemeBundle)) | `dev-feat/3.0.0` | Theme-Engine, Tailwind 4, Basis-Templates/Blöcke, SEO/JSON-LD. Entwicklungs-Branch von 3.0, wird hier bewusst getestet. |
| `sulu/form-bundle` | `^3.0.1` | Kontakt- und Newsletter-Formulare |
| `sulu/automation-bundle` | `^3.0.1` | Zeitgesteuertes Veröffentlichen/Depublizieren |
| `sulu/theme-bundle` | `^3.2.1` | Theme pro Webspace (`themes/wsc-website`) |
| `sulu/redirect-bundle` | `^3.0.1` | 301-Weiterleitungen (alte URLs → neue Struktur) |
| `sulu/mcp-bundle` | `^1.0.1` | MCP-Server (Inhalte per KI-Assistent pflegen, OAuth2) |
| `wsc/sulu-orestbida-cookie-consent-bundle` | `dev-main` | Cookie-Banner und Consent-Verwaltung pro Webspace (Orestbida), Repo `csaeum/wsc_sulubundle_orestbidacookieconsent` (GitHub) |
| `wsc/sulu-walkeros-bundle` | `dev-main` | walkerOS-Tagging (`data-elb`-Attribute, Loader für `walker.js` nach Einwilligung), Repo `csaeum/wsc_sulubundle_walkeros` (GitHub) |
| `wsc/sulubundle-tailwindthemeextrablocks` | `dev-main` | Zusatzblöcke fürs Theme: `columns` (2 bis 4 Spalten) und `locations` (Karte mit mehreren Pins), Repo `csaeum/wsc_sulubundle_tailwindthemeextrablocks` (GitHub) |
| `wsc/sulu-form-altcha-bundle` | `^2026.12` | Captcha-Feldtyp „Altcha“ fürs Form-Bundle (selbst gehostet, ohne Cookies und Drittanfragen). Das Repo `csaeum/wsc_sulubundle_altcha-captcha` ist über den GitHub-Spiegel eingebunden, nicht über Forgejo. |
| `wsc/sulu-matomo-bundle` | `^2026.12` (Tag `v2026-12-2`) | Erfasst Besuche von KI-Chatbots serverseitig in Matomo (HTTP Tracking API, ab Matomo 5.8), auch Treffer im Sulu-HTTP-Cache. Inaktiv, bis `WSC_MATOMO_AI_ENABLED=1` und `tracking_url` in `config/packages/wsc_sulu_matomo.yaml` gesetzt sind. Repo `csaeum/wsc_sulubundle_matomo` (GitHub). Der Tag `v2026-12-2` enthält den Fix für Webspace-Keys mit Bindestrich (Issue #11), `webspaces` und `hosts` funktionieren damit. |
| PHP | `8.4` | lokal und auf All-Inkl gleich halten |
| MariaDB | `10.6` / `11.8` | All-Inkl läuft auf 10.6.23, DDEV nutzt dieselbe Hauptversion. Docker-Stacks laufen immer auf 11.8 (`docs/docker.md`). |
| Node | `24` | nur lokal/CI für den Asset-Build, **nicht** auf dem Server |

### Hinweise zu den WSC-Bundles

- Alle fünf liegen als Git-Repositories (`"type": "git"`) auf GitHub in der
  `composer.json`, nie auf dem internen Forgejo. Tags folgen dem Schema
  `vJJJJ-MM-X`. Solange ein Bundle keinen Tag hat, steht der Constraint auf
  `dev-main` (Branch `main`; aktuell walkeros, orestbida, extrablocks); mit Tags wieder auf eine feste Version stellen
  (z. B. `^2026.12`). Mit `dev-main` hält nur die `composer.lock` den Stand:
  in Projekten `wsc/*` nie blind aktualisieren.
- **Consent:** `{{ wsc_cookie_consent() }}` steht in `templates/base.html.twig`.
  Das Theme steht im Modus `delegated` (`itech_world_sulu_tailwind_theme.yaml`),
  das Consent-Bundle gibt die Platzhalter über seinen Adapter frei
  (`integrations.tailwind_theme: true` in `wsc_sulu_orestbida_cookie_consent.yaml`,
  beides gehört zusammen). YouTube, OSM und Karten laden erst nach der
  Einwilligung im Banner oder in den Einstellungen („Einstellungen verwalten“
  am Platzhalter). Freigabe und Widerruf wirken sofort ohne Neuladen. Der
  Block-Dienst (z. B. YouTube) muss im Block gesetzt und das passende Cookie
  (`youtube-video`, `vimeo-video`, `openstreetmap`, `carto`) dem Webspace
  zugeordnet sein. Der generische Dienst „embed“ bleibt immer gesperrt.
  „Cookies verwalten“ im Footer (Override `_footer_copyright.html.twig`)
  öffnet über den Adapter die Orestbida-Einstellungen.
- **walkerOS:** `{{ wsc_elb_globals(…) }}` im `<body>` und `{{ wsc_elb_loader() }}`
  direkt nach dem Consent-Banner (Reihenfolge ist Pflicht). Tagging ist
  standardmäßig **aus** (`config/packages/wsc_sulu_walkeros.yaml`) und wird pro
  Webspace im Admin-Tab „WalkerOS“ eingeschaltet. Die Shop-Übergangsroute
  `/shop-uebergang` ist **nicht** eingebunden, weil die Vorlage keinen Shop hat
  (sie bräuchte `shop_handover` und ein Secret).
- **Extra-Blöcke:** Die Seitenvorlagen `iw_theme_default.xml` und `banner.xml`
  führen die Blockliste jetzt selbst (Liste des Themes plus `columns` und
  `locations`), weil sich eine Liste nicht per XInclude erweitern lässt. Nach
  einem Theme-Update die Liste gegen
  `vendor/itech-world/sulu-tailwind-theme-bundle/config/templates/fragments/page-blocks.xml`
  prüfen. Das Bundle steht in seinem Repo unter MIT, nicht unter AGPL v3.

Weitere Pakete werden 1:1 aus der Vorlage übernommen: FOS HttpCache, Scheb 2FA,
stof Doctrine Extensions, SEAL Loupe Adapter, Webpack Encore + Stimulus und die
Dev-Tools PHPStan, Rector, PHP-CS-Fixer, Twig-CS-Fixer und PHPUnit.

### Hinweise zum Tailwind-Theme-Bundle (Branch `feat/3.0.0`)

- Das Projekt nutzt bewusst den Entwicklungs-Branch der kommenden Version 3.0,
  um ihn zu testen. Stand 2026-11-21, Commit `6b4078d` (17 Commits nach `b06d581`), über 560 Commits weiter als
  v2.4.1. Neu sind u. a. Farbverläufe, themenbasierte Fehlerseiten
  (404/403/410/500), Consent mit Cookie-Manager-Anbindung, selbst gehostete
  Google-Fonts, srcset für Bilder und viele Fixes.
- Einbindung: `"itech-world/sulu-tailwind-theme-bundle": "dev-feat/3.0.0"`.
  `minimum-stability` bleibt `stable`, weil die Dev-Version direkt in der
  Projekt-`composer.json` angegeben ist.
- Die `composer.lock` hält den genauen Commit fest. Neue Commits kommen nur mit
  `composer update itech-world/sulu-tailwind-theme-bundle`.
- **Risiko:** Bis zum Release 3.0.0 können sich Template-Namen und
  Theme-Einstellungen noch ändern. Nach jedem Update des Bundles Admin und
  Website prüfen.
- Gefundene Fehler oder Verbesserungen als Issue bzw. PR an
  `steeven-th/SuluTailwindThemeBundle` melden.

### Hinweise zum SuluMcpBundle

- Stabiles Release `1.0.1` (Constraint `^1.0.1`), vorher `1.0.0-RC4`.
- Abhängigkeiten: `symfony/mcp-bundle` (installiert 0.15), `mcp/sdk` (0.9),
  `league/oauth2-server-bundle ^1.2`, `nyholm/psr7`, `symfony/lock`.
  `league/oauth2-server-bundle` 2.x ist erst möglich, wenn das MCP-Bundle es
  zulässt.
- Seit `mcp/sdk` 0.9 prüft der DNS-Rebinding-Schutz neben `Host` auch `Origin`.
  Same-Origin ist erlaubt, fremde Origins bekommen 403. Browser-Clients auf
  einer anderen Domain brauchen
  `mcp.servers.sulu.http.allowed_origins` in `config/packages/sulu_mcp.yaml`.
- Die Flex-Recipe liegt in `recipes-contrib`. Dafür muss
  `extra.symfony.allow-contrib: true` gesetzt sein (ist in der Vorlage schon so).
- Manuell bleiben: RSA-Schlüsselpaar in `config/jwt/` (**nicht** in Git), die
  Env-Variablen `SULU_MCP_SERVER_URL`, `OAUTH_*`, die Konfiguration
  `league_oauth2_server.yaml` (nur Auth-Code- und Refresh-Token-Grant), die
  Migration und das Security-Setup.
- Jede MCP-Anfrage läuft als angemeldeter Sulu-Benutzer. Rechte gelten also wie
  im Admin.

## Templates & Snippets

Seitenvorlagen (`config/templates/pages/`), alle aus Blöcken aufgebaut:

- **Standardseite** (`iw_theme_default`): Titel, URL, Blöcke. Breadcrumbs über
  den Blöcken, die Überschrift des ersten Blocks wird zur H1.
- **Banner-Seite** (`banner`): wie die Standardseite des Tailwind-Bundles,
  mit Banner (Bild, Titel, Untertitel) als H1.
- **Artikel-Übersicht** (`iw_article_listing`): Liste von Blogbeiträgen, News
  oder Veranstaltungen.

Die Seitenvorlagen des Bundles sind in `config/packages/sulu_admin.yaml`
ausgeblendet. Die Projektvorlagen binden die Felder des Bundles per XInclude
ein, damit Bundle-Updates automatisch ankommen.

Artikeltypen des Bundles (`config/packages/itech_world_sulu_tailwind_theme.yaml`):
Blogbeitrag, News, Veranstaltung. Jeder Typ hat eigene Rechte
(`sulu.article.articles_publications`, `…_news`, `…_events`).

Snippets: `wsc_company` (Firmendaten → JSON-LD, Footer-Kontaktspalte),
`site_settings`, `wsc_topbar`, `wsc_footer` (Newsletter-HTML, z. B. von Keila,
über dem Footer). Der Footer selbst kommt aus dem Theme (Einstellungen →
Themes → Footer), mit Projekt-Override für die Kontaktspalte unter
`templates/bundles/ItechWorldSuluTailwindThemeBundle/footer/_columns.html.twig`.

## Lokale Entwicklung (DDEV)

Die `.ddev/`-Konfiguration liegt im Repo, wie bei den anderen Projekten.

- DDEV-Projektname: `sulu-vorlage`
- `type: symfony`, `docroot: public`, PHP 8.4, `nginx-fpm`, Node 24, Composer 2
- Datenbank: MariaDB 10.6 (wie All-Inkl)

```bash
ddev start
ddev composer install
ddev npm install && ddev npm run build                        # Website-Assets
ddev exec "cd assets/admin && npm install && npm run build"   # Admin-UI
ddev exec bin/adminconsole sulu:build dev                     # DB + Initialdaten
```

Die DB-Zugangsdaten im Container sind `db/db` (Host `db`). Sie werden über
`.env.local` gesetzt, die nicht in Git kommt.

## Produktion: Shared Hosting (All-Inkl)

Für den Docker-Betrieb gilt stattdessen `docs/docker.md`.

### Rahmenbedingungen von Shared Hosting

- **Keine** Docker-Container, **keine** dauerhaft laufenden Prozesse (kein
  `messenger:consume`-Worker, kein Varnish).
- PHP-Version wird im KAS pro Domain bzw. Verzeichnis gewählt → **8.4**.
- Das Document-Root der Domain zeigt im KAS auf `…/<projekt>/public`.
- **Kein Node auf dem Server:** Assets (`public/build`, Admin-Build) werden
  lokal oder in CI gebaut und mit hochgeladen.
- SSH ist im Tarif enthalten und wird für Deployment, `bin/adminconsole` und
  Migrationen genutzt.
- Cronjobs sind im KAS möglich. Darüber werden die Automation-Tasks angestoßen.
- Messenger-Transports bleiben `sync`. Der HTTP-Cache läuft über den
  Symfony-HttpCache im PHP-Prozess (FOS HttpCache) statt über Varnish.

### Deployment-Ablauf (Zielbild)

1. Lokal oder in CI einen Build erzeugen: `composer install --no-dev --optimize-autoloader`,
   `npm run build` und den Admin-Build.
2. Per `rsync` über SSH auf den Webspace übertragen. Dabei `var/`,
   `public/uploads/`, `.env.local` und `config/jwt/` ausschließen.
3. Auf dem Server per SSH:
   `bin/adminconsole doctrine:migrations:migrate`, `bin/adminconsole cache:clear`,
   `bin/websiteconsole cache:clear`.
4. Auf dem Server werden `.env.local` (`APP_ENV=prod`, `DATABASE_URL`, Mailer,
   `OAUTH_*`, `SULU_MCP_SERVER_URL`) und die JWT-Schlüssel **einmalig manuell**
   angelegt.

Der vollständige Ablauf steht in `docs/deployment.md`.

## Übernommene Stolperfallen (aus den Vorlagen)

- Die `serverVersion` in der `DATABASE_URL` muss vollständig sein (hier
  `10.6.23-MariaDB`), sonst schlägt `cache:clear` mit `InvalidPlatformVersion` fehl.
- `sulu:build` initialisiert die Startseite mit. Wird die Datenbank anders
  aufgebaut, liefert der Webspace 404, bis
  `bin/adminconsole sulu:page:initialize` gelaufen ist.
- Eine neue oder geänderte Webspace-XML übernimmt `cache:clear` **nicht**. Den
  Sulu-Webspace-Cache (`var/cache/<admin|website>/<env>/sulu`) dann manuell löschen.
- Rollen vor dem ersten User anlegen: `sulu:security:role:create` vor
  `sulu:security:user:create`.

## Offene Punkte (gelten für jedes Projekt aus der Vorlage)

- [ ] Hosting: Sind PHP 8.4 und `pdo_sqlite` (für den SEAL Loupe Adapter) verfügbar?
      Auf All-Inkl ja (geprüft 2026-10-24), bei anderen Hostern prüfen.
- [ ] MCP-Bundle auf Shared Hosting: Streamable HTTP und OAuth testen.
      Auf All-Inkl läuft es (2026-10-24).
- [ ] Vor dem Go-live das Tailwind-Theme-Bundle von `dev-feat/3.0.0` auf das
      getaggte Release `^3.0` umstellen.
- [ ] Forgejo-Repo, GitHub-Push-Mirror und Dependabot alerts für das neue
      Projekt einrichten (Projekt-Setup-Check).
- [ ] `docs/deployment.md` mit den Daten des Projekts füllen (Platzhalter
      `<account>`, `<projekt>`, `<domain>` …) und den ersten Deploy testen.

---
name: sulu-vorlage-status
description: "Vorlage auf Sulu 3.0.13 und Symfony 7.4.27, alle WSC-Bundles auf ^2026.12, Tag v2026-12-9, als Nächstes ins Projekt DeinEnergiekonzept mergen"
updated: 2026-12-16
---

## Aktueller Stand — 2026-12-16

**Aktives Issue:** keins.
**Zuletzt (2026-12-17):** Sulu 3.0.13 (Sicherheits-Update): drei neue Advisories für
`sulu/sulu` ≤ 3.0.12 (High: Passwort-Reset-Link folgt dem Host-Header; Low: Live-Preview-
Session fremder Benutzer, `privateKey` in der Users-API). Projekte müssen nachziehen.
**Davor (2026-12-16):** Sicherheits-Update (PR #7: Symfony 7.4.27, Sulu 3.0.12,
Automation-Bundle 3.0.2, scheb 8.9.1) wegen neuer Advisories für
`symfony/serializer` und `symfony/validator`, die die CI-Jobs `php` und
`sicherheit` rot gemacht hatten. Matomo-Bundle `wsc/sulu-matomo-bundle` neu (PR #8,
`dev-main`, standardmäßig inaktiv). Nicht getestet im Browser: Admin und Website
nach dem Sulu-Update, Matomo mit echter `tracking_url`.
**Stand davor (2026-12-02):** Altcha-Bundle, Consent-Adapter (Theme `delegated`
plus `integrations.tailwind_theme`) und Extrablocks `v2026-12-1`. Im DDEV
geprüft: Altcha-Formular, Banner, Platzhalter, Einstellungen, „Alle
akzeptieren“/„Alle ablehnen“, Footer-Link, Erstbesuch mit walkerOS. Nicht
geprüft: Altcha Replay-Schutz, Rate-Limit, Docker-Build, Kartendienste
(OSM/Carto), Footer „Columns“ mit Kontaktspalte.
**Bundles:** Alle WSC-Bundles kommen von GitHub (`github.com/csaeum`). alle
fünf stehen auf `^2026.12` (walkeros, orestbida, extrablocks `v2026-12-1`, altcha und
matomo `v2026-12-2`; matomo enthält den Fix für Webspace-Keys mit Bindestrich).
Das Tailwind-Theme bleibt auf `dev-feat/3.0.0` bei `6b4078d`. Neuere Commits
(zuletzt `c01c5e6`) sind bewusst nicht eingespielt, erst getrennt testen.
**Nächster Schritt:** Das Projekt `SuluProjekt-DeinEnergiekonzept` ist live mit Vorlage
`v2026-12-6` (Projekt-Tag `v2026-12-2`). Das Projekt per `git merge vorlage/main`
auf den Tag `v2026-12-8` nachziehen (`docs/vorlage-updates.md`).
**Blocker / Offene Fragen:** Die Rechte für die Webspace-Tabs „Cookie Consent“
und „WalkerOS“ prüft Christian in der lokalen Rolle selbst.
Offen: Video-Events von `walkeros-video.js` (Abspielen im YouTube-Frame), das
doppelte `session start` im Collector-Log (Stack-Repo `analytics-walkeros#27`,
im Erstbesuch nicht reproduzierbar), Matomo-Timeout beim ersten Push (5 s, der
Besuch kam trotzdem an), Form-Bundle #441/#442 (Workaround siehe unten).
**Nach dem Merge in die Projekte (einmalig, noch zurückgestellt):**
`iw-sulu:theme:compile` (altes Theme-CSS lädt sonst weiter Google Fonts), bei
Projekten mit Veranstaltungen `iw-sulu:theme:migrate-event-location --dry-run`,
dann ohne `--dry-run`.
Mit dem Bundle-Stand `6b4078d` kommen zwei Breaking Changes dazu (Ablauf in
`vendor/itech-world/sulu-tailwind-theme-bundle/doc/upgrade-3.0.0.md`):
`iw-sulu:theme:migrate-block-cards` (Blockkarten lesen nicht mehr den Tab
„Cards“, Aussehen sonst verändert) und bei Projekten mit Artikeln
`iw-sulu:theme:migrate-article-hero` (Untertitel von `subtitle` nach
`heroSubtitle`, sonst fehlt er und ein Speichern im Admin löscht den alten
Untertitel endgültig, also vor jeder Bearbeitung von Artikeln). Immer erst mit
`--dry-run`. Eigene Artikel-Templates mit `article-hero.xml` brauchen
`--template=<name>`. Danach das Theme neu kompilieren. Beide Commands wurden in
der Vorlage noch nicht ausgeführt.
Reihenfolge pro Projekt: `doctrine:migrations:migrate` (mit Bestätigung, enthält
die Tabelle `iw_sulu_tailwind_theme_media_origin`), dann
`migrate-article-hero`, `migrate-block-cards`, `iw-sulu:theme:compile`, zuletzt
Admin und Website prüfen (Blockkarten, Artikel-Köpfe, Bilder mit Credits).

**Stolperfallen:**
- Nach `composer update` von Sulu `rm -rf assets/admin/node_modules/sulu-*`,
  `npm install`, `npm run build` und Cache leeren, sonst bleibt der Admin auf
  alten Kopien (am 2026-12-02: Seiten mit Texteditor leer, `reading 'map'`).
  Ablauf in `docs/installation.md`, Abschnitt 5.
- Alle WSC-Bundles hängen als `"type": "git"` an `https://github.com/csaeum/…`,
  nicht mehr an Forgejo. Alle stehen auf `^2026.12` (walkeros, orestbida,
  extrablocks `v2026-12-1`, altcha und matomo `v2026-12-2`). Die Tags der neuen
  Forgejo-Instanz liegen auf `main` nach dem Umzug, die alten `2026-11-X`-Tags von
  walkeros und orestbida sind älter als der Code und dürfen nicht mehr gewählt werden.
  Lokal einmalig die alten `dev-main`-Klone in `vendor/wsc/` löschen, sonst scheitert
  `composer install` mit „no merge base“.
- Das Matomo-Bundle ist inaktiv (`WSC_MATOMO_AI_ENABLED=0`, `tracking_url: null`
  in `config/packages/wsc_sulu_matomo.yaml`). Pro Projekt `tracking_url`, Site-ID
  je Webspace (`webspaces`, ab Tag `v2026-12-2` auch mit Bindestrich im Key) und `WSC_MATOMO_AI_ENABLED=1` in `.env.local` setzen. Der
  `AiBotCacheSubscriber` hängt in `src/Kernel.php` (`getHttpCache()`).
- Bei `composer update` räumt Flex auch jetzt `assets/controllers.json` auf (am
  2026-12-16 wieder passiert). Nach jedem Update `git status` prüfen und die Datei
  per `git checkout assets/controllers.json` zurücksetzen.
- `ALTCHA_HMAC_KEY` ist in `.env` leer, `.env.dev` hat einen Dev-Platzhalter.
  Im Docker-Betrieb ist er Pflicht (`docker-compose.yml`), bestehende Projekte
  müssen ihn nach dem Merge in `.env.docker` eintragen.
- Die lokale DDEV-DB hatte am 2026-11-30 nur die Startseite und 9 offene
  Migrationen (Theme, Consent, walkerOS), Ursache unbekannt. Die Migrationen sind
  ausgeführt, Testseite und Cookie-Dienste fehlen. Sicherung davor:
  `ddev snapshot restore vor-updates-3-0-2026-11-30`.
- Das Tailwind-Bundle bringt ab `6b4078d` eine eigene Tabelle mit
  (`iw_sulu_tailwind_theme_media_origin`, Bildherkunft für Credits und KI-Label),
  aber keine Migration. Sie liegt als `migrations/Version20261122105728.php` in
  der Vorlage. Ohne sie rendern Bilder ohne Label, es gibt keinen Fehler, aber
  `doctrine:schema:validate` meldet das Schema als nicht in sync. Bei künftigen
  Bundle-Updates `doctrine:schema:update --dump-sql` prüfen (nur lesen) und bei
  Bedarf mit `doctrine:migrations:diff --namespace=DoctrineMigrations` eine
  Migration erzeugen.
- `composer update` entfernt aus `assets/controllers.json` den Eintrag
  `@wsc/sulubundle-tailwindthemeextrablocks` (`locations_map`, `lazy`). Das
  Symfony-UX-Sync räumt ihn weg, sodass die Karte (Block `locations`) ohne
  Stimulus-Controller bliebe. Nach jedem `composer update` `git diff
  assets/controllers.json` prüfen und den Eintrag per `git checkout
  assets/controllers.json` wiederherstellen. Der Webpack-Build ändert die
  Datei nicht.
- `npm run build` der Website leert `public/build/admin`. Danach den Admin neu
  bauen (`cd assets/admin && npm run build`), sonst ist `/admin/` leer.
- Neue Webspace-Berechtigungen der WSC-Bundles müssen der Rolle im Admin einmal
  gegeben werden, sonst fehlen die Tabs „Cookie Consent“ und „WalkerOS“
  (`docs/installation.md`, Abschnitt 6).
- Der Standard-Import des Consent-Bundles (`wsc:cookie-consent:import-defaults`)
  läuft nur auf leeren Tabellen. In einer Bestandsinstallation fehlen
  `walkeros`, OpenStreetMap und CARTO, und ohne `walkeros` gibt es im Banner keine
  Kategorie „Analyse“. Den Dienst im Admin mit dem technischen Namen `walkeros`
  anlegen (Texte aus `vendor/wsc/sulu-orestbida-cookie-consent-bundle/src/Resources/data/default-cookies.json`)
  und dem Webspace zuordnen. Im DDEV wurde er per SQL aus dieser Datei nachgetragen.
- Consent-Adapter: Theme `consent.mode: delegated` und
  `integrations.tailwind_theme: true` gehören zusammen (siehe `Projekt.md`). Im
  DDEV getestet: Freigabe und Widerruf (Banner, Einstellungen, Footer-Link) wirken
  sofort. Ein Block mit Dienst „Other third-party content“ (`embed`) bleibt immer
  gesperrt, den Dienst im Block setzen und das Cookie dem Webspace zuordnen.
- Der Footer erscheint nur mit einem Theme (Einstellungen → Themes), das dem
  Webspace zugewiesen ist (Webspaces → Theme). Im Footer-Reiter den Typ einmal
  bewusst wählen und speichern, die Anzeige „Columns“ allein speichert nichts.
  „Cookies verwalten“ braucht „Manage cookies link“ und einen Copyright-Text.
- walkerOS lokal testen (am 2026-12-02 ohne Collector und ohne Matomo): nur das
  Image mit `walker.js` aus `web/` des Stack-Repos bauen und auf
  `127.0.0.1:18081` starten, im Admin-Tab „WalkerOS“ Tagging „On“ und
  `http://localhost:18081/walker.js` eintragen, im Browser `navigator.sendBeacon`
  abfangen, dann sieht man die Events, ohne dass etwas versendet wird. Das Skript
  `lokal/lokal.sh` aus früheren Sitzungen gibt es nicht mehr. Der Dienst
  `walkeros` muss dem Webspace zugeordnet sein, sonst gibt es keine Kategorie
  „Analyse“ und `walker.js` lädt nie. Die Banner-Konfiguration
  (`/wsc/consent-config.json`) ist 60 Sekunden zwischengespeichert, nach einer
  Änderung im Admin bis zu einer Minute warten.
- `composer update` bricht am Ende mit „Could not authenticate against
  github.com“ ab (Flex-Rezepte). Pakete und Lock-Datei sind trotzdem in Ordnung,
  die Composer-Skripte liefen am 2026-11-30 aber nicht mehr. Nachholen mit
  `ddev composer run-script auto-scripts`.
- `config/routes.yaml` des Symfony-7.4-Skeletons lud mit `routing.controllers`
  auch Bundle-Controller ohne Prefix (MCP-Register/Consent landeten unter
  `/mcp/…`). Jetzt wird nur `src/Controller/` geladen und das Tailwind-Bundle
  explizit importiert. Nach Routing-Änderungen `debug:router` beider Kernel
  vergleichen.
- `doctrine:migrations:diff` immer mit `--namespace=DoctrineMigrations`.
  Ohne die Option schreibt Doctrine die Datei in einen Sulu-Migrationspfad
  unter `vendor/sulu/sulu/…`.
- Die 8 Sulu-Core-Migrationen (Article, Page, Snippet, Route, Media) laufen
  auf einer per `sulu:build` angelegten DB ohne SQL durch. Auf dem Server
  laufen sie beim ersten `migrations:migrate` mit.
- `npm audit` in `assets/admin`: 2 moderate (`glob` 10 / `minimatch` 9,
  `glob` ist direkte Abhängigkeit aus dem Sulu-Skeleton). Betrifft nur den
  lokalen Build. Kein `npm audit fix --force`, warten bis Sulu die Versionen
  anhebt.
- npm 11 blockiert Install-Scripts. `core-js` und `@fortawesome/fontawesome-free`
  bewusst nicht freigegeben (nur Hinweistexte).
- Semgrep `p/php` + `p/security-audit` erkennen `eval($_GET[…])` nicht, daher
  zusätzlich `p/phpcs-security-audit`. Fehlalarme nur mit `nosemgrep` + Grund
  (Twig: `{# nosemgrep: … #}` in der Zeile davor).
- CI-Image `php:8.4-cli` hat `memory_limit=128M`; Sulus `cache:clear` in den
  `auto-scripts` braucht mehr (in `ci.yml` auf 1G gesetzt).
- DDEV (`type: symfony`) erzeugt beim Start eine eigene `.env.local` mit den
  DB- und Mailer-Daten. `APP_ENV=dev` steht deshalb nicht dort, sondern in
  `.ddev/config.yaml` unter `web_environment`. Die `.env` des Skeletons hat
  `APP_ENV=prod`.
- Die Skeleton-Dateien `compose.yaml`, `compose.override.yaml` und `README.md`
  wurden bewusst nicht übernommen. Der eigene Docker-Stack steht in
  `docker-compose*.yml` (siehe `docs/docker.md`).
- Docker: Der Container läuft als `www-data` (uid 82). Die MCP-Schlüssel in
  `JWT_DIR` müssen uid 82 gehören, sonst kann er den privaten Schlüssel nicht
  lesen.

## Offene Themen

### Produktionsanleitung teilweise ungetestet

Die Erstinstallation wurde nur mit `sulu:build dev` auf leerer DB geprüft, nicht
mit `prod`, auf All-Inkl oder in Docker. Welche Schritte auf All-Inkl noch nie
liefen, steht oben in `docs/deployment.md` („Teststand“).

**Warum:** Die Schritte kamen nach dem letzten getesteten Go-live dazu.
**Anwenden:** Beim nächsten Deploy eines Projekts mitprüfen, dann den Teststand
anpassen.

## Streng beachten (prüft kein Test)

- `templates/bundles/ItechWorldSuluTailwindThemeBundle/forms/_sulu_form.html.twig`
  ist eine Kopie der Bundle-Datei mit einer geänderten `form_theme`-Zeile
  (zusätzliches Theme `form/altcha_blocks.html.twig`). `altcha_blocks.html.twig`
  kopiert die Blöcke aus dem Altcha-Bundle. Nach Updates des Theme- oder des
  Altcha-Bundles gegen die Originale in `vendor/` vergleichen.
- Zwei Hosting-Ziele: **Shared Hosting** (z. B. All-Inkl, `docs/deployment.md`)
  oder **Docker** hinter Traefik (`docs/docker.md`). Pro Projekt in `Projekt.md`
  festhalten, welches gilt.
- Kein Node auf dem Shared Hosting. Assets werden lokal, in CI oder im
  Docker-Build gebaut.
- `.env.docker` niemals committen (steht in `.gitignore` und `.dockerignore`).
- `config/jwt/*.pem` (MCP/OAuth-Schlüssel) und `.env.local` niemals committen.
- `APP_SECRET` ist in `.env` absichtlich leer, `.env.dev` enthält nur einen
  Dev-Platzhalter. Auf dem Server **immer** ein eigenes, zufälliges
  `APP_SECRET` in `.env.local` setzen, sonst bricht Sulu ab (leerer Key) bzw.
  nutzt einen öffentlich bekannten Wert.
- Das Tailwind-Theme-Bundle läuft auf dem Dev-Branch `feat/3.0.0`. Vor dem
  Go-live auf ein getaggtes `^3.0` umstellen.
- `templates/bundles/ItechWorldSuluTailwindThemeBundle/footer/_columns.html.twig`
  und `…/footer/_footer_copyright.html.twig` sind Kopien älterer Bundle-Stände.
  Am 2026-12-02 gegen `6b4078d` verglichen: Unterschiede nur die Projektanpassungen
  (Kontaktspalte, `copyright_links`, `nosemgrep`-Kommentar) und Variablennamen
  (Projekt snake_case, Bundle camelCase). Die Consent-Teile in
  `_footer_copyright` (`data-controller="consent"`, Modus, Hinweis) entsprechen dem
  Bundle. Nach jedem Bundle-Update gegen die gleichnamigen Dateien unter
  `vendor/…/templates/footer/` vergleichen.
- Icons kommen aus dem Theme-Bundle (Feldtyp `iw_theme_icon_picker`,
  Heroicons oder Bild aus der Medienbibliothek). Kein FontAwesome einbinden.
  So geht es in eigenen Snippets: `docs/snippets.md`.
- `serverVersion` in der Produktions-`DATABASE_URL`: `10.6.23-MariaDB`.
- **Erstes `migrations:migrate` auf dem Server:** Vorher die drei
  Upgrade-Migrationen des Form-Bundles als ausgeführt markieren, sonst entfernt
  `Version20260702120000` (Bug in `sulu/form-bundle` 3.0.1) die Foreign Keys
  `idUsersCreator`/`idUsersChanger` von `fo_dynamics`. Die drei Migrationen
  konvertieren nur Daten aus Form-Bundle 2.x, die es bei uns nicht gibt.
  Upstream gemeldet: https://github.com/sulu/SuluFormBundle/issues/441, Fix in
  https://github.com/sulu/SuluFormBundle/pull/442. Sobald ein Release mit dem
  Fix erscheint, entfällt dieser Workaround (dann hier entfernen).
  ```bash
  for v in Version20260610110836 Version20260610170945 Version20260702120000; do
    bin/adminconsole doctrine:migrations:version "Sulu\\Bundle\\FormBundle\\Migrations\\$v" --add --no-interaction
  done
  bin/adminconsole doctrine:migrations:migrate --no-interaction
  bin/adminconsole doctrine:schema:validate   # muss "in sync" melden
  ```
- KAS-Cronjob für die Automation-Tasks: Cron-URL `/cron/task-run/<CRON_TOKEN>`
  (KAS kann keine Konsolenbefehle). `CRON_TOKEN` nur in `.env.local` und im KAS.
  Ablauf auf All-Inkl inkl. Go-live: `docs/deployment.md`.
- Sitemap: Sulu lässt nur unveröffentlichte Seiten und Seiten mit „In Sitemap
  ausblenden“ weg, **nicht** Seiten mit `noindex`. Bei `noindex` im Reiter SEO
  immer auch „In Sitemap ausblenden“ setzen, sonst meldet die Search Console
  „Eingereichte URL als noindex markiert“.
- **MCP/OAuth auf dem Server:** `OAUTH_PASSPHRASE` und `OAUTH_ENCRYPTION_KEY`
  sind in `.env` leer, `.env.dev` enthält nur Dev-Platzhalter. Auf dem Server
  in `.env.local` eigene Zufallswerte setzen, dazu
  `SULU_MCP_SERVER_URL=https://<domain>`, und eigene Schlüssel in
  `config/jwt/` mit genau dieser Passphrase erzeugen.
- Die league-Routen (`/authorize`, `/token`, `/device-code`) sind bewusst nicht
  eingebunden. MCP nutzt nur `/admin/mcp/…`. Bei einem Recipe-Update von
  `league/oauth2-server-bundle` darf `config/routes/league_oauth2_server.yaml`
  nicht wieder auftauchen.
- **MCP-Zugriff durch Pipelines (BildWerk, Kaiguru):**
  - Jede Pipeline bekommt einen eigenen technischen Sulu-Benutzer mit
    eingeschränkter Rolle (nur der Webspace des Projekts und die nötigen
    Inhaltsarten, kein Löschen, keine Benutzerverwaltung), nie `admin`. Die
    MCP-Scopes sind grob (`mcp:tools` = alle eingeschalteten Tools), die
    Sulu-Rolle ist die eigentliche Grenze.
  - Tools nur deterministisch mit festen Parametern aufrufen, kein freier
    KI-Agent mit MCP-Zugriff. Kaiguru verarbeitet fremde, gecrawlte Inhalte
    (Prompt-Injection).
  - Keine Rechte auf Snippets: `wsc_footer.footer_newsletter_html` wird
    ungefiltert (`|raw`) auf jeder Seite ausgegeben (bewusst, für den
    Keila-Code).
  - Nur Entwürfe anlegen. `dangerous_tools.publish` bleibt `false`, denn die
    Schalter gelten für alle MCP-Clients, auch für Claude Code und claude.ai.
  - Wird `dangerous_tools.media_upload` eingeschaltet, dann
    `media_upload.allowed_hosts` auf den BildWerk-Host begrenzen.
  - Das Refresh-Token der Pipeline (gültig 1 Monat) nur als Secret ablegen,
    nie in Workflow-JSON oder Git. Im Notfall in `oauth2_refresh_token`
    `revoked=1` setzen.
- Der lokale `admin` hat 2FA per E-Mail (Code in Mailpit, `ddev launch -m`) und
  das Standard-Passwort `admin` aus `sulu:build dev`. Auf dem Server immer ein
  eigenes Passwort und 2FA.

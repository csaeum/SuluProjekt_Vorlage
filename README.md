# Sulu-Vorlage (WSC)

Vorlage für neue Sulu-3-Projekte von Web-SEO-Consulting: Tailwind-Theme, blockbasierte
Seitenvorlagen, Blog/News/Events, Formulare, Cookie-Consent, walkerOS-Tagging und MCP-Server.
Lizenz: AGPL v3.

Neue Projekte starten mit [docs/installation.md](docs/installation.md), Abschnitt 0.
Änderungen der Vorlage holen Projekte per `git merge vorlage/main`
([docs/vorlage-updates.md](docs/vorlage-updates.md)).

## Aktueller Stand

**Letzter Tag:** `v2026-11-3` (Tag-Schema `vJJJJ-MM-X`: Jahr, Monat, laufende Nummer im Monat).
Stand der Pakete: 2026-11-30.

### Laufzeit

| Komponente | Version |
|---|---|
| PHP | 8.4 |
| MariaDB | 10.6 (All-Inkl, DDEV) / 11.8 (Docker-Stacks) |
| Node (nur Build) | 24 |
| Symfony | 7.4 (Komponenten bis 7.4.25, FrameworkBundle 7.4.24) |
| Sulu | 3.0.11 |
| Doctrine ORM / DBAL | 3.8.0 / 4.6.0 |

### Sulu-Bundles und Theme

| Paket | Version | Zweck |
|---|---|---|
| `itech-world/sulu-tailwind-theme-bundle` | `dev-feat/3.0.0` (`6b4078d`) | Theme-Engine, Tailwind 4, Basis-Blöcke |
| `sulu/form-bundle` | 3.0.1 | Formulare |
| `sulu/automation-bundle` | 3.0.1 | Zeitgesteuertes Veröffentlichen |
| `sulu/theme-bundle` | 3.2.1 | Theme pro Webspace |
| `sulu/redirect-bundle` | 3.0.1 | 301-Weiterleitungen |
| `sulu/mcp-bundle` | 1.0.1 | MCP-Server (OAuth2) |
| `wsc/sulu-orestbida-cookie-consent-bundle` | v2026-11-6 | Cookie-Banner und Consent-Verwaltung |
| `wsc/sulu-walkeros-bundle` | v2026-11-7 | walkerOS-Tagging, `walker.js` nach Einwilligung |
| `wsc/sulubundle-tailwindthemeextrablocks` | v2026-11-3 | Blöcke `columns` und `locations` |

### Frontend und weitere Pakete

| Paket | Version |
|---|---|
| Tailwind CSS | 4.3.5 |
| Webpack Encore | 7.2.1 |
| FOS HttpCache | 3.4.1 |
| Scheb 2FA | 8.9.0 |
| SEAL Loupe Adapter | 0.12.19 |

### Entwicklungswerkzeuge

| Paket | Version |
|---|---|
| PHPStan | 2.3.7 |
| PHPUnit | 12.5.45 |
| PHP-CS-Fixer | 3.95.32 |
| Rector | 2.9.2 |

## Dokumentation

- [Projekt.md](Projekt.md): Stack, Entscheidungen, Hinweise zu den Bundles
- [STATUS.md](STATUS.md): aktueller Stand, Stolperfallen, offene Punkte
- [docs/installation.md](docs/installation.md): Einrichtung lokal
- [docs/deployment.md](docs/deployment.md): Installation, Deployment und Go-live auf Shared Hosting
- [docs/docker.md](docs/docker.md): Betrieb im Docker-Stack hinter Traefik
- [docs/vorlage-updates.md](docs/vorlage-updates.md): Updates der Vorlage in Projekte holen

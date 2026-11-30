# Projekte aus der Vorlage aktualisieren

`SuluProjekt_Vorlage` ist die Quelle für alles, was alle Sulu-Projekte gemeinsam
haben: Sulu-, Symfony- und Bundle-Versionen, Konfiguration, CI, Doku. Ein
Projekt (z. B. `SuluProjekt_<Name>`) enthält die Vorlage plus seine
eigenen Anpassungen und holt Updates per `git merge` aus der Vorlage.

So wird jedes Update nur einmal gemacht und geprüft, in der Vorlage. Pro Projekt
bleiben nur Merge, CI, Pull Request und Deployment.

**Versionen:** Tags folgen dem Schema `vJJJJ-MM-X` (siehe `Projekt.md`). Ob ein
Projekt an die Vorlage angeschlossen ist, zeigt der Remote `vorlage` bzw. ein
Merge von `vorlage/main` in der Historie.

**Adresse der Vorlage:**

| Von wo | URL |
|---|---|
| im eigenen Netz (Forgejo) | `http://forgejo-git.localdomain/Komplett-Projekte/SuluProjekt_Vorlage.git` |
| von außerhalb (GitHub, nur lesen) | `https://github.com/csaeum/SuluProjekt_Vorlage.git` |

Änderungen an der Vorlage gehen immer ins Forgejo. GitHub ist der Mirror und wird
von dort überschrieben.

**Neue Historie seit 2026-11-30:** Die Vorlage beginnt mit dem Commit `f9b4efc`.
Projekte, die vorher angeschlossen waren, müssen einmalig neu verbunden werden
(„Nach dem Neustart der Historie neu verbinden“).

## Regel: Wer ändert welche Dateien

Damit Merges ohne Konflikte durchlaufen, ändert ein Projekt nur seine eigenen
Dateien. Alles Gemeinsame wird in der Vorlage geändert und kommt per Merge ins
Projekt.

| Projekt ändert | Nur die Vorlage ändert |
|---|---|
| `config/webspaces/<key>.xml` | `composer.json`, `composer.lock` |
| `themes/wsc-<projekt>/` | `package.json`, `package-lock.json` (Website und `assets/admin/`) |
| `public/robots.txt` (Sitemap-URL) | `config/packages/`, `config/routes/`, `config/templates/` |
| `.ddev/config.yaml` (Name), `.env.dev` (Dev-Domain) | `src/` (gemeinsame Controller, Twig-Erweiterungen) |
| Kopf- und Fußzeile in `.forgejo/` und `.github/` | Inhalt von `.forgejo/workflows/`, `.github/` |
| `docs/deployment.md` (Platzhalter ausgefüllt) | `docs/installation.md`, `docs/snippets.md`, diese Datei |
| `Projekt.md`, `STATUS.md` | `templates/`, `translations/` |
| eigene Dateien unter `src/` und `templates/`, die es in der Vorlage nicht gibt | |

Braucht ein Projekt etwas, das auch anderen Projekten nützt (ein Bundle, einen
Fix, eine Einstellung), kommt es zuerst in die Vorlage und dann per Merge ins
Projekt. Nur wirklich projektspezifische Pakete werden direkt im Projekt
installiert. Dann gibt es beim nächsten Merge einen Konflikt in
`composer.lock` (siehe unten).

## Neues Projekt anlegen

Siehe `docs/installation.md`, Abschnitt 0. Dort bleibt die Vorlage als zweite
Gegenstelle `vorlage` erhalten.

## Bestehendes Projekt anschließen (einmalig)

Für ein Projekt, das ursprünglich aus der Vorlage geklont wurde, also eine
gemeinsame Git-Historie hat (Prüfung: `git merge-base main vorlage/main` gibt
einen Commit aus):

```bash
git remote add vorlage http://forgejo-git.localdomain/Komplett-Projekte/SuluProjekt_Vorlage.git
git config remote.vorlage.tagOpt --no-tags    # Tags der Vorlage nicht ins Projekt holen
git fetch vorlage
git switch -c feature/vorlage-anschluss
git merge vorlage/main
```

Konflikte bei Projektwerten (Webspace, Domains, Theme-Name, Kopfzeilen) zugunsten
des Projekts lösen. Danach wie bei einem Update testen (siehe unten), PR anlegen
und mergen. Ein Tag (`vJJJJ-MM-X`) ist dafür nicht nötig.

Ein Projekt ohne gemeinsame Historie (ohne Ergebnis bei `git merge-base`) wird
einmalig mit `git merge --allow-unrelated-histories vorlage/main` angeschlossen.
Dabei zeigt Git jede unterschiedliche Datei als Konflikt. Das ist ein eigenes
Vorhaben mit gründlichem Test, besonders der Datenbank-Migrationen.

## Nach dem Neustart der Historie neu verbinden (einmalig)

Für Projekte, die an die frühere Vorlage (vor 2026-11-30) angeschlossen waren.
Die frühere und die neue Historie haben keinen gemeinsamen Commit. Ein direktes
`git merge --allow-unrelated-histories vorlage/main` würde viele Dateien als
Konflikt zeigen. Deshalb zuerst den letzten alten Stand holen und danach die
neue Historie ohne Inhaltsänderung anhängen. Der letzte alte Stand `da97be5`
und der erste neue `f9b4efc` unterscheiden sich nur in wenigen Dateien.

> **Teststand:** Am 2026-11-30 nur die Git-Schritte an einem nachgebauten Projekt
> durchgespielt (ein Konflikt in `STATUS.md` in Schritt 1, spätere Schritte
> konfliktfrei). An einem echten Projekt und im DDEV noch nicht getestet. Das
> erste Projekt deshalb besonders gründlich prüfen.

```bash
git switch main && git pull
git switch -c chore/vorlage-neu-verbinden

# 1. Letzten Stand der früheren Vorlage mergen
#    (Remote "vorlage" zeigt noch auf das frühere, archivierte Repo)
git fetch vorlage
git merge vorlage/main
git merge-base --is-ancestor da97be5 HEAD && echo "alter Stand ist enthalten"
```

**Nur weitermachen, wenn „alter Stand ist enthalten“ erscheint.** Sonst gehen
beim nächsten Schritt Updates der Vorlage unbemerkt verloren. Konflikte vorher
lösen (Projektwerte zugunsten des Projekts) und committen.

```bash
# 2. Remote auf die neue Vorlage umstellen
git remote set-url vorlage http://forgejo-git.localdomain/Komplett-Projekte/SuluProjekt_Vorlage.git
git config remote.vorlage.tagOpt --no-tags
git fetch vorlage

# 3. Neue Historie anhängen, ohne eine Datei zu ändern
git merge -s ours --allow-unrelated-histories f9b4efc \
  -m "chore: connect to new template history"

# 4. Beim Neustart bereinigte gemeinsame Dateien übernehmen
git checkout f9b4efc -- docs/docker.md docs/snippets.md docs/vorlage-updates.md \
  config/templates/snippets/wsc_topbar.xml src/Twig/LinkFormatExtension.php
git commit -m "chore: take shared files from new template history"

# 5. Ab jetzt wie ein normales Update
git merge vorlage/main
```

`-s ours` darf **nur** in Schritt 3 und nur mit `f9b4efc` verwendet werden. Die
`.gitleaksignore` eines solchen Projekts bleibt erhalten, solange das Projekt
seine frühere Historie behält. Danach testen wie bei jedem Update.

## Update aus der Vorlage holen

```bash
git switch main && git pull
git fetch vorlage
git log --oneline main..vorlage/main          # was neu ist
git switch -c chore/vorlage-update
git merge vorlage/main
```

Danach im DDEV des Projekts:

```bash
ddev composer install
ddev exec bin/adminconsole doctrine:migrations:status   # neue Migrationen? erst prüfen, dann migrieren
ddev npm install && ddev npm run build
ddev exec "cd assets/admin && npm install && npm run build"
ddev exec bin/adminconsole cache:clear
ddev exec bin/websiteconsole cache:clear
```

Website, Admin, Formulare und MCP prüfen, die Qualitätsprüfungen aus
`docs/installation.md` Abschnitt 7 laufen lassen. Dann PR, CI, Merge und
Deployment wie gewohnt.

### Konflikt in `composer.lock`

Entsteht, wenn das Projekt ein eigenes Paket hat. Nicht von Hand auflösen:

```bash
git checkout --theirs composer.lock               # Stand der Vorlage
ddev composer update <projekt-paket> [...]        # nur die eigenen Pakete des Projekts wieder eintragen
git add composer.lock
```

Vorher `composer.json` prüfen: Dort müssen nach dem Merge die Pakete der
Vorlage und die des Projekts stehen. Für `package-lock.json` gilt dasselbe mit
`npm install <paket>`.

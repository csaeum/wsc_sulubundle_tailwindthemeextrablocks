# STATUS

Beschreibt nur den aktuellen Moment. Die Geschichte steckt in Git-Commits und Issue-Kommentaren.

## Aktueller Stand — 2026-12-14

**Umzug (2026-12-14):** Das Repo liegt jetzt auf der neuen Forgejo-Instanz (`Sulu-Bundles/wsc_sulubundle_tailwindthemeextrablocks`) mit frischer
Historie (kein Tag, keine alten PRs). Push-Mirror nach GitHub und Dependabot alerts richtet Christian ein. Das offene Issue hat jetzt die Nummer #1
(altes #1, Spaltenbreiten); das geschlossene alte #6 steht in `doc/changelog.md`.
**Aktives Issue:** #1 — Spaltenbreiten pro Breakpoint (md, lg, xl, 2xl) im Block `columns` (offen, noch nicht begonnen).
**Nächster Schritt:** Erst Christians Tests, dann der erste Release-Tag nur auf ausdrückliche Anforderung (Format `vJJJJ-MM-X`; der neue Stand hat
noch keinen Tag, vorher `git fetch --tags`). Danach Issue #1. Optional: Gegenprobe „CI absichtlich rot“ für Trivy und Semgrep auf einem Wegwerf-Branch.
**Blocker / Offene Fragen:** Keine. FR-Admin-Labels sind nur per Paritätstest abgesichert, nicht im Browser geprüft. Der GitHub-Workflow `release.yml`
(mit dem neuen Job `release`) ist noch nie gelaufen, er startet erst beim ersten Release-Tag.
**Stolperfallen:**
- `composer.json` braucht `no-api: true` am Theme-Repository (sonst scheitert die CI an der GitHub-API) und `minimum-stability: stable` (sonst löst Composer verwundbares `symfony/security-http 8.0.x-dev` auf).
- Sulu-Seiten-Cache im DDEV-Test: nach dem Veröffentlichen die Seite mit `?x=1` aufrufen oder den Cache leeren.
- DDEV-Testprojekt: `npm run dev` löscht über Encore `public/build/admin`. Im Testprojekt ist das Aufräumen so angepasst, dass `admin` stehen bleibt.
- Aktualisieren des Bundles im DDEV-Testprojekt: `composer reinstall wsc/sulubundle-tailwindthemeextrablocks`, dann `bin/adminconsole cache:clear` und `bin/console cache:clear`.

## Streng beachten (prüft kein Test)

- Release-Tag nur nach dem Merge auf `main` setzen, Schema `vJJJJ-MM-X` (X = laufende Nummer im Monat). Der Tag startet `build-release`.
- Das Default-Page-Template `iw_theme_default` kann ein Bundle nicht überschreiben. Projekte kopieren `examples/pages/iw_theme_default.xml` nach `config/templates/pages/`.
- Der GitHub-Push-Mirror löscht möglicherweise Branches, die es nur auf GitHub gibt (auch die von Dependabot). Dependabot-Pull-Requests sind nur Hinweise, Updates werden auf Forgejo umgesetzt.
- Quellcode nur in `~/Entwicklungsumgebung/Forgejo/Sulu-Bundles/wsc_sulubundle_tailwindthemeextrablocks` ändern, nie im DDEV-Projekt.

# Aufgabe: Eigenständiges Sulu-Add-on-Bundle mit einem Spalten-Block

## Kontext
Es gibt das Theme-Bundle `itech-world/sulu-tailwind-theme-bundle` von steeven-th:
https://github.com/steeven-th/SuluTailwindThemeBundle
Die aktive Entwicklung läuft auf dem Branch `feat/3.0.0` (unveröffentlicht, Version 3.0.0 in Finalisierung).

Ich möchte KEINEN Fork. Ich möchte ein separates, eigenständiges Add-on-Bundle
unter meinem Vendor-Prefix "WSC", das sein Bundle als Composer-Abhängigkeit hat
und zusätzliche Block-Typen registriert – über Sulus modularen Mechanismus
`sulu_admin.templates.block.directories`. Sein Code bleibt unberührt.

Ziel: Meine Zusatzblöcke leben in meinem eigenen Repo, bleiben update-kompatibel,
und einzelne Blöcke können später sauber als Pull Request in sein Repo wandern.

## Rahmenbedingungen (hart)
- Sulu CMS >= 3.0, PHP >= 8.2, Tailwind CSS >= 4.0, Webpack Encore, Doctrine ORM >= 3.0
- Repo-Name: `wsc_sulubundle_tailwindthemeextrablocks`
- Composer-Paket: `wsc/sulubundle-tailwindthemeextrablocks`
- Namespace: `Wsc\SuluBundleTailwindThemeExtraBlocks`, Bundle-Klasse `WscSuluBundleTailwindThemeExtraBlocksBundle`
- PSR-4, Symfony-Flex-tauglich, `composer require itech-world/sulu-tailwind-theme-bundle`
- Übersetzungen in FR, EN, DE (wie im Original)
- Lizenz MIT

## Schritt 1 – Recherche ZUERST (nichts bauen, bevor das verstanden ist)
Klone oder lies das Original-Repo auf dem Branch `feat/3.0.0` und studiere:
1. Wie Block-Typen registriert werden (`sulu_admin.templates.block.directories`,
   services.yaml, config/templates/blocks/*.xml, page-blocks-Fragment).
2. Die strikte BEM-Konvention + CSS-API: Klassen-Hooks `.iw-block-*`, `__element`,
   `--modifier` und CSS Custom Properties pro Block. Siehe `doc/css-api/`.
3. Die geteilten Fragmente in `config/templates/fragments/`
   (block-variant, block-surfaces, block-radius, block-paddings, block-margins,
   block-max-width, block-lateral-margins, block-spacing, block-title-*).
4. Wie ein bestehender verschachtelter Block aufgebaut ist (z. B. `cards.xml`:
   `<block name="items" default-type="card">`) und wie die Grid-/Split-Stile
   gerendert werden (z. B. `templates/blocks/gallery/_style_grid.html.twig`,
   `text/_style_two_columns.html.twig`, `text_images/_style_split_screen.html.twig`).
   Fasse kurz zusammen, welche Konventionen du übernimmst, bevor du Code schreibst.

## Schritt 2 – Bundle-Grundgerüst
Erzeuge die Standard-Bundle-Struktur (src/, config/, templates/, translations/,
assets/, doc/, composer.json, README.md). Registriere das zusätzliche
Block-Verzeichnis so, dass Sulu meine Blöcke neben den Original-Blöcken lädt,
ohne dessen Templates zu überschreiben. Dokumentiere im README die
Installationsschritte (composer require, bundles.php, ggf. Tailwind @source auf
mein templates-Verzeichnis, Encore, cache:clear).

## Schritt 3 – Erster Block: "columns" (Spalten-Container)
Ein generischer Layout-Container, in den der Redakteur beliebige Inhalte in
2, 3 oder 4 Spalten nebeneinander legen kann (z. B. Textblock | Bild | Textblock).
- Admin-konfigurierbar: Spaltenanzahl (2/3/4), optional Spaltenabstand (gap).
- Responsive: auf Mobil gestapelt, nebeneinander ab md/lg-Breakpoint
  (Tailwind: grid, grid-cols-1, md:grid-cols-2/3/4 o. ä.).
- Wiederverwendung meiner/seiner Settings-Fragmente (variant, surfaces, radius,
  paddings, margins, max-width, lateral-margins), damit sich der Block
  einheitlich ins Theme einfügt.

### Wichtiger technischer Punkt – bitte sauber abklären
Sulu-Blöcke lassen sich verschachteln (type="block" mit mehreren <types>),
aber die global registrierten Block-Typen lassen sich NICHT ohne Weiteres
1:1 als Kind-Typen referenzieren, und tief verschachtelte Blöcke haben
Admin-UX-Grenzen. Prüfe konkret, was auf `feat/3.0.0` möglich ist, und wähle
den wartbarsten Weg:
- Ideal: jede Spalte nimmt einen frei wählbaren Inhaltstyp auf (mindestens
  Text und Bild, idealerweise weitere vorhandene Typen).
- Falls echtes freies Nesting beliebiger globaler Blöcke nicht praktikabel ist:
  implementiere die Spalte mit einer kuratierten Auswahl (text_editor, Bild,
  und – wo möglich – ein eingebetteter Block) und dokumentiere die Grenze
  klar im README und in der CSS-API-Doku.
  Triff hier eine begründete Entscheidung und halte sie fest, statt zu raten.

## Schritt 4 – Konventionen einhalten (damit ein späterer Upstream-PR möglich ist)
- Strikte BEM-Klassen im Stil des Originals: `.iw-block-columns`,
  `.iw-block-columns__column`, Modifier `--cols-2/--cols-3/--cols-4`.
- CSS Custom Properties für Theming (z. B. `--iw-block-columns-gap`),
  dokumentiert als `doc/css-api/blocks/columns.md` im gleichen Format wie
  seine vorhandenen css-api-Dateien.
- Übersetzungs-Keys im gleichen Namensschema (`iw_sulu_tailwind_theme.*` bzw.
  ein klar abgegrenztes `wsc.*` – entscheide konsistent und begründe es),
  vollständig in FR/EN/DE.

## Schritt 5 – Qualität
- Orientiere dich an seiner Teststruktur (Template-/Render-Contract-Tests,
  ggf. PHPUnit) und schreibe passende Tests für den columns-Block.
- `lint:twig` bzw. das vorhandene Lint sauber halten.
- Ein Commit pro logischem Schritt, aussagekräftige Commit-Messages.

## Schritt 6 – Lokaler Testlauf
Beschreibe (und wo möglich automatisiere) das Einbinden in ein lokales
Sulu-3-Projekt mit DDEV: composer require per path-repository, Assets bauen,
Default-Page-Template um den neuen Block erweitern, im Admin testen.

## Arbeitsweise
- Erkläre jeden größeren Schritt in knappen Worten, der Code soll wartbar und
  nachvollziehbar sein (ich bin kein tiefer PHP-Entwickler).
- Wenn eine echte Designentscheidung ansteht, die das Ergebnis prägt
  (z. B. das Nesting-Modell aus Schritt 3), halte kurz inne und frage mich,
  statt eine große Richtung zu raten.
- Der Spalten-Block ist für MEIN Bundle und meine Kundenprojekte gedacht;
  ein Upstream-PR ist optional und kommt erst nach dem 3.0.0-Release.
  Baue aber von Anfang an upstream-tauglich (Konventionen oben).
# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/glossary** ist das Glossar für REDAXO 6: Begriffe mit Schreibweisen, Kurztext und Erklärung als YForm-Tabelle,
automatisch im Text markiert (Hinweis beim Darüberfahren oder Antippen), Übersicht A–Z und Detailseiten über das Modul
„Glossar“. Composer: `klxm/glossary`, verlangt PHP ^8.5, `redaxo/core` ^6 und `yakamara/yform` 6; schlägt
`klxm/routes` (schöne Adressen, Sitemap, schema.org) und `klxm/tiptap` (Editor für die Erklärung) vor. Läuft ohne
fluid; `klxm/fluid_plus` verlangt es und bindet es ein (Schnellglossar, Element „Glossar“, Erklärung aus fluid-Blöcken).
Stammt aus KLXM Studio (`Core\Glossary`) und war bis fluid 1.0.0-beta.27 Teil von fluid.

## Aufbau

- `src/` (Namespace `Klxm\Glossary\`):
  - `GlossaryAddon` – Boot, Backend-Seite „Glossar → Einstellungen“ (nur Admins).
  - `Glossary` – Fassade: `terms()`, `current()`, `termUrl()`, `annotate()`, Boot mit und ohne routes,
    `Glossary::$store` für eine andere Datenquelle.
  - `Annotator` – markiert Begriffe im fertigen HTML (aus KLXM Studio übernommen, Regeln im Docblock).
  - `GlossaryStore` (Schnittstelle) und `YFormGlossaryStore` (Standard), `GlossaryTable` (`#[AsTable('rex_glossary')]`),
    `Field/Language` (Sprachfeld), `Settings` (Formular des Cores, Config-Namespace `glossary`, `Settings::$fixed`).
  - `Module/GlossaryModule` – `#[AsModule('glossary.list')]`, Ausgabe über `views/glossary.php`.
  - `TakeOver` – übernimmt einmalig Begriffe und Einstellungen aus `rex_fluid_glossary`.
- `assets/glossary.css`, `assets/glossary.js` (Hinweisfenster per Popover), `views/`, `pages/`, `lang/`,
  `docs/screenshots/`, `tests/Unit/AnnotatorTest.php`.
- Extension Points (Strings) für andere AddOns: `GLOSSARY_PAGE_MODULES`, `GLOSSARY_ANNOTATE`, `GLOSSARY_ASSETS`,
  `GLOSSARY_TEXT_FIELD`, `GLOSSARY_LONG_HTML`. Mit routes zusätzlich `StructuredGraph` von routes (`DefinedTerm`).

## Regeln

- Anmeldung über Attribut-Klassen wie im Core (`#[AsModule]`, bei YForm `#[AsTable]`). Bekommt das Glossar eigene
  Attribute, tragen sie den AddOn-Namen (`#[AsGlossary…]`).
- **Optionale Pakete nur mit `class_exists`-Guard:** routes (`Router`, `Routes`), tiptap (`Klxm\Tiptap\YForm\Editor`),
  YForm-Klassen (`GlossaryTable` endet ohne YForm sofort). Ohne routes gilt `{seite}?begriff={slug}`.
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen). Backend in der Sprache des Profils, Übersicht,
  Detailseite und Hinweise in der Sprache der Seite (`Glossary::locale()`), Konsole englisch.
- Code-Kommentare und Commit-Texte englisch; `CHANGELOG.md` und README deutsch.
- Backend nur mit Komponenten und Styles des Cores; alle KLXM-AddOns einheitlich aufgebaut. Begriffe pflegt die
  Redaktion auf der Website (fluid plus) oder in YForm. Für Nutzer heißt es „Elemente“.
- CSP: keine Inline-Skripte, keine `style`-Attribute im Frontend-HTML; Markup schlicht und semantisch (Klassen `glossary__*`
  in der Übersicht, `gl-*` im Text und Hinweisfenster wie in KLXM Studio), Kits gestalten sie. Jede Ausgabe mit
  `escape()`; Quellen-Links im Hinweisfenster nur, wenn `Annotator::safeLink()` sie zulässt (http/https).
- Nie markieren in Links, Überschriften, Buttons, Navigation, Kopf, Fuß, Code und Bereichen mit
  `data-glossary="off"` – neue Ausnahmen mit Test in `AnnotatorTest`.
- Testdateien des Cores (`tests/`, `.tools/fixtures` von redaxo/core) nie ändern.
- Paketnamen nie umbenennen, veröffentlichte Tags nie verschieben; neue Version `1.0.0-beta.N`, Release auf GitHub
  mit Text aus `CHANGELOG.md`.
- README: Hinweis „Kompatibel mit fluid“ und Screenshots (`docs/screenshots/`); GitHub-Beschreibung beginnt mit
  „REDAXO 6 AddOn :: “.
- Keine Geheimnisse oder Kundendaten in Code, Tests, Beispielen und Commits (Begriffe in Tests erfunden oder allgemein).

## Prüfen vor dem Commit

- `php -l` auf geänderte PHP-Dateien.
- Tests: `composer install`, dann `REDAXO_BOOTSTRAP=/pfad/.tools/bootstrap.php vendor/bin/phpunit -c phpunit.dist.xml`
  – ohne `REDAXO_BOOTSTRAP` bricht `tests/bootstrap.php` ab. Die Tests lesen nur, sie ändern keine Daten.
- In einer Installation mit YForm prüfen: `bin/console migrate` legt `rex_glossary` an; Übersicht, Detailseite und
  Markieren mit und ohne routes ansehen.
- Eintrag in `CHANGELOG.md`, README nachziehen.

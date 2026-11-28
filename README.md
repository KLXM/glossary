# glossary – Glossar für REDAXO 6

Ein Glossar für jede REDAXO-6-Website, mit oder ohne fluid:

- **Begriffe** mit Schreibweisen, Kurztext und Erklärung, je Sprache oder für alle Sprachen, als YForm-Tabelle
  (YForm → Glossar).
- **Automatisch markieren** (abschaltbar): beim ersten Vorkommen auf einer Seite oder je Abschnitt, mit einer Erklärung
  beim Darüberfahren oder Antippen. Nie in Links, Überschriften, Buttons, Navigation, Kopf, Fuß und Code. Abschalten
  für einen Bereich mit `data-glossary="off"`.
- **Übersicht und Detailseiten** mit dem Modul „Glossar“: A–Z, je Begriff eine eigene Seite.
- **Mit [routes](https://github.com/KLXM/routes):** schöne Adressen (`/glossar/barrierefreiheit`), Sitemap und
  schema.org (`DefinedTerm`, `DefinedTermSet`). Ohne routes: `?begriff=…`.
- **Mit [tiptap](https://github.com/KLXM/tiptap):** Text-Editor für die Erklärung.
- **Mit [fluid plus](https://github.com/KLXM/fluid_plus):** Schnellglossar im Editor auf der Website, Element
  „Glossar“, Erklärung aus fluid-Blöcken, Begriffe in interaktiven Bildern.

> **Kompatibel mit [fluid](https://github.com/KLXM/fluid)**, dem Bearbeiten direkt auf der Website für REDAXO 6. Das Glossar funktioniert auch ohne fluid. Mit [fluid plus](https://github.com/KLXM/fluid_plus) ist es eingebunden: Schnellglossar im Editor, Element „Glossar“, Erklärung aus fluid-Blöcken, Begriffe in interaktiven Bildern.

## Installation

```bash
composer require klxm/glossary
php bin/console migrate
```

Einstellungen unter **AddOns → Glossar** (nur Admins): automatisch markieren, wie markiert wird, Seite mit dem
Glossar. Im Code: `Klxm\Glossary\Settings::$fixed = new Settings(…)` in `Project::configure()`.

## Für Entwickler

```php
use Klxm\Glossary\Glossary;

Glossary::terms();                 // Begriffe der aktuellen Sprache mit Adresse
Glossary::current();               // Begriff der aktuellen Detailseite oder null
Glossary::$store = new MyStore();  // eigene Datenquelle (GlossaryStore)
```

Extension Points für andere AddOns: `GLOSSARY_PAGE_MODULES`, `GLOSSARY_ANNOTATE`, `GLOSSARY_ASSETS`,
`GLOSSARY_TEXT_FIELD`, `GLOSSARY_LONG_HTML`.

## Herkunft

Aus KLXM Studio (Core\Glossary). Bis fluid 1.0.0-beta.27 Teil von fluid. Begriffe und Einstellungen werden beim
ersten Aufruf übernommen, die alte Tabelle `rex_fluid_glossary` bleibt.

## Lizenz

MIT, © KLXM Crossmedia GmbH

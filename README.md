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

## So sieht es aus

| Markierter Begriff mit Erklärung | Übersicht A–Z |
|---|---|
| ![Begriff „Alternativtext“ im Text markiert, darunter das Hinweisfenster mit dem Kurztext](docs/screenshots/tooltip.png) | ![Glossar-Seite mit Buchstabenleiste und Begriffen von A bis W](docs/screenshots/overview.png) |

| Detailseite eines Begriffs | Begriffe im Backend (YForm) |
|---|---|
| ![Detailseite „WCAG“ mit Schreibweise und Kurztext](docs/screenshots/detail.png) | ![Liste der Begriffe in YForm mit Suche nach Begriff, Online und Sprache](docs/screenshots/backend-terms.png) |

| Begriff bearbeiten | Einstellungen |
|---|---|
| ![Formular eines Begriffs: Begriff, Schreibweisen, Kurztext, Erklärung mit dem Text-Editor von tiptap](docs/screenshots/backend-term.png) | ![Einstellungen: automatisch markieren, wie markiert wird, Seite mit dem Glossar](docs/screenshots/backend-settings.png) |

Die Bilder zeigen eine Website ohne fluid, nur mit REDAXO 6, YForm, routes und tiptap.

**Mit fluid** übernimmt das Kit die Gestaltung der Erklärungen, hier auf [fluid.klxm.de](https://fluid.klxm.de):

![Begriff „REDAXO“ auf fluid.klxm.de markiert, Erklärung im Stil des Kits](docs/screenshots/fluid-kit-tooltip.png)

## Installation

```bash
composer require klxm/glossary
php bin/console migrate
```

Einstellungen unter **AddOns → Glossar** (nur Admins): automatisch markieren, wie markiert wird, Seite mit dem
Glossar. Im Code: in `Project::configure()` ein `Settings`-Objekt anlegen, Eigenschaften setzen (`$s = new Settings(); $s->autoMark = true;`) und `Settings::$fixed = $s` zuweisen.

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

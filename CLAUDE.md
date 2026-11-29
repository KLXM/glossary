@AGENTS.md

# klxm/glossary – Orientierung für Claude Code

- Einstieg: `src/Glossary.php` (Docblock oben: Daten, Markieren, Übersicht/Detailseiten, Extension Points; `boot()`
  mit `bootRoutes()` bzw. `?begriff=` ohne routes) und `src/Annotator.php` (Regeln fürs Markieren).
- Daten: `src/GlossaryTable.php` (YForm-Felder), `src/YFormGlossaryStore.php` (Lesen, Anlegen, Rechte); eine
  andere Quelle implementiert `GlossaryStore` und wird in `Project::configure()` mit `Glossary::$store = new …;` gesetzt.
- Ausgabe: `views/glossary.php` (Übersicht A–Z und Detailseite), `assets/glossary.css` / `glossary.js`
  (Hinweisfenster). Ein anderes AddOn kann eigene Assets über `GLOSSARY_ASSETS` liefern.
- Einstellungen im Code: `Settings::$fixed` mit einem `Settings`-Objekt (öffentliche Eigenschaften `autoMark`,
  `mode` = `page`|`section`, `page` = Artikel); die Backend-Seite zeigt sie dann nur an.
- Verhältnis zu fluid plus: Dessen `GlossaryBridge` nutzt alle fünf Extension Points (Element „Glossar“ als
  Übersicht, Markieren beim Bearbeiten aus, Assets des Kits, Erklärung aus fluid-Blöcken). Änderungen an diesen
  Verträgen dort nachziehen.
- Lokale Testinstallation: ein REDAXO 6 mit YForm 6 (optional routes und tiptap), das AddOn per
  Composer-Pfad-Repository einbinden, `bin/console migrate`, eine Seite mit dem Modul „Glossar“ anlegen und in den
  Einstellungen als Glossar-Seite wählen. Neue Attribut-Klassen erst nach `bin/console cache:clear` sichtbar.
- Unit-Tests (`tests/Unit/AnnotatorTest.php`) laufen ohne Datenbank, brauchen aber den Bootstrap einer Installation.

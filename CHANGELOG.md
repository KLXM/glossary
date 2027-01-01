# Changelog

## 1.0.0-beta.5 – 2027-01-01

- Entfernt: Übernahme von Begriffen und Einstellungen aus fluid (`rex_fluid_glossary`) und der Zweig für das frühere
  Routing von routes (Detailseiten `{seite}/{slug}`, Sitemap, `DefinedTerm`) – routes hat keinen eigenen Router mehr.
  Detailseiten haben die Adresse `{seite}?begriff={slug}`.

## 1.0.0-beta.4 – 2026-12-23

- An den REDAXO-Core angepasst (#6906, typisierte Extension Points für Start, Ausgabe und Sitzung): Tooltips und Start hängen an `ResponseOutputFilter` und `AddonsBooted`. **Verlangt** REDAXO-Core 6.x ab #6906.

## 1.0.0-beta.3 – 2026-12-08

- Composer-Angaben englisch, Hinweise auf das frühere routes entfernt.
- Doku: Screenshots, README korrigiert.

## 1.0.0-beta.2 – 2026-11-28

- Behoben: Die Einstellungsseite brach ab (fehlende `pages/index.php`), die Auswahl „Markieren“ zeigte Übersetzungsschlüssel.
- Detailseite: Der Begriff ist eine Überschrift zweiter Ebene, die erste gehört dem Template.
- README mit Screenshots und dem Hinweis „Kompatibel mit fluid“.

## 1.0.0-beta.1 – 2026-11-28

- Erste Fassung als eigenes AddOn (bisher Teil von fluid): YForm-Tabelle `rex_glossary`, Markieren im Text, Modul „Glossar“, Einstellungen im Backend, mit routes schöne Adressen, Sitemap und schema.org. Übernimmt Begriffe und Einstellungen aus fluid.

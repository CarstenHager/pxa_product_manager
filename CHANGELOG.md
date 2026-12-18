# Changelog (Fork für TYPO3 v14)

## 14.0.0-beta3

- **Attributwerte speichern (Fehlerbehebung):** Die TCA-Typen je Attribut
  werden beim Aufbau des TCA erzeugt (`BeforeTcaOverridesEvent`) statt pro
  Request nach dem Laden des TCA-Schemas. Vorher hat der DataHandler jeden
  Attributwert als Text verarbeitet, weil die Typen im Schema fehlten
  (betroffen u. a. Datum, Bild/Datei, Auswahl, Link).
- Der TCA-Cache (`core`) wird nach Änderungen an Attributen und Optionen
  geleert, nicht mehr vorab die gesamte Cache-Gruppe `system`.
- TCA, TCA-Overrides und FlexForms in v14-Syntax; keine automatischen
  TCA-Migrationen mehr nötig. Das migrierte TCA ist unverändert.
- `PriceFormatter` mit Constructor-Injection.
- Ungenutzte `flexform_pi1.xml`, `ext_typoscript_setup.txt` (vom Core
  nicht mehr gelesen) und Beta-Notizen entfernt.

## 14.0.0-beta2

- CType-Registrierung der Plugins und Upgrade-Wizard
  `pxaProductManagerListTypeToCType` für bestehende `list_type`-Elemente
- Site Sets `pixelant/pxa-product-manager`, `…-sitemap`, `…-swiper`
- FlexForm-Auswahl der Modi über die PSR-14-FlexForm-Events
  (die entfernte `flexParsing`-Hook-API wird nicht mehr verwendet)
- Doctrine DBAL 4, ViewFactory- und Fluid-5-Anpassungen der ViewHelper
- `FILE:`-Präfix für die FlexForm-Pfade der vier Plugins
- `NewAttributeRelationRecordsDataProvider`: `getStructureLevelFromStructure()`

Solr wird nicht unterstützt und nicht als Service geladen.

## Offen

- `composer.json` composer-only machen (`extra.typo3/cms.Package.providesPackages`)
  und `ext_emconf.php` entfernen – erst nach Test der Abhängigkeitsauflösung
  im Classic-Modus.
- `public: true` in `Services.yaml` auf die per `makeInstance()` geholten
  Dienste reduzieren.
- Codeception-Tests (Stand v11) durch Funktionstests ersetzen.

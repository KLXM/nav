# AGENTS.md – Regeln für Beiträge (Menschen und KI)

**klxm/nav** liefert die Navigation von REDAXO 6 als Baum typisierter Einträge (Kategorien, auf Wunsch Artikel,
virtuelle Einträge für Datensätze) und Werkzeuge, ihn aufzulösen – **die Ausgabe ist Code des Projekts**. Composer:
`klxm/nav`, verlangt nur `redaxo/core` ^6. Läuft ohne fluid; die Menüs der Kits in fluid plus bauen darauf auf, routes
liefert Start und Ausschluss anderer Websites, für yrewrite übernimmt nav das selbst. Nachfolger von `klxm/navigation_array` (Konflikt in `composer.json`).

## Grundsatz

- nav liefert **Daten und Werkzeuge**, kein Markup. Neue Wünsche werden Felder am Eintrag, Optionen, Werkzeuge oder
  Extension Points – Markup nur als Rezept im README. `NavMenu`/`NavBreadcrumb` bleiben einfache Ausgaben und werden
  nicht ausgebaut.
- Einträge sind Objekte (`NavItem`, `readonly`) – weniger Speicher als Arrays; `toArray()` für reine Arrays.

## Aufbau

- `src/` (Namespace `Klxm\Nav\`): `Nav` (Optionen im Konstruktor; `items()`, `walk()`, `flatten()`, `find()`,
  `branch()`, `siblings()`, `prev()`, `next()`, `breadcrumb()`, `jsonLd()`, `toArray()`), `NavItem`, `NavCrumb`,
  `NavMeta` (`#[AsMetaSchema(MetaEntity::Category)]`: `nav_hidden`, `nav_title` (übersetzt), `nav_link`, `nav_url`,
  `nav_blank`), `NavCache` (Bäume je Aufruf, `@internal`), `NavAddon` (`#[AsExtension]`: Cache leeren bei Änderungen
  der Struktur), `NavYRewrite` (`#[AsExtension]`, nur mit yrewrite aktiv: Start = `mount_id` der aktuellen Domain,
  andere Domains weglassen; yrewrite ist kein Pflichtpaket – nur innerhalb der Methoden ansprechen).
- `src/ExtensionPoint/`: `NavItemGenerated`, `NavStart`, `NavCategoryCheck`.
- `src/Component/`: `NavMenu`, `NavBreadcrumb` (`Renderable` mit `.view.php`).
- `tests/Integration/` (PHPUnit gegen eine laufende Installation, ändert keine Daten), `lang/`, `docs/screenshots/`.

## Regeln

- Erweiterung über Klassen-Extension-Points und Attribute des Cores (`#[AsExtension]`, `#[AsMetaSchema]`); eigene
  Namen beginnen mit `Nav`.
- Mittel des Cores nutzen statt nachbauen (`isPermitted()`, `isOnlineIncludingParents()`, `getClosestValue()`,
  `getUrl()`).
- Texte nur über `lang/de_de.lang` und `lang/en_gb.lang` (beide pflegen); Besuchertexte in der Sprache der Seite.
- Felder mit internen Links bekommen die Linkauswahl des Cores (`ArticlePicker`).
- Code-Kommentare und Commit-Texte englisch; `CHANGELOG.md` und README deutsch.
- Ausgabe der Komponenten: alles escapen, keine Inline-Skripte außer JSON-LD, keine `style`-Attribute; aktuelle Seite
  mit `aria-current="page"`.
- Testdateien des Cores (`tests/`, `.tools/fixtures`) nie ändern.
- Paketnamen nie umbenennen, veröffentlichte Tags nie verschieben; Version `1.0.0-beta.N`, Release auf GitHub mit Text
  aus `CHANGELOG.md`.
- README: Hinweis „Kompatibel mit fluid“ und Screenshots; GitHub-Beschreibung beginnt mit „REDAXO 6 AddOn :: “.

## Prüfen vor dem Commit

- `php -l` auf geänderte PHP-Dateien (auch `*.view.php`).
- Tests: `REDAXO_BOOTSTRAP=/pfad/.tools/bootstrap.php vendor/bin/phpunit -c /pfad/zu/nav/phpunit.dist.xml`.
- Nach Änderungen an `NavMeta`: `php bin/console migrate`.
- CHANGELOG und README (Optionen, Werkzeuge, Beispiele, Extension Points) nachziehen.

# Changelog

## 1.0.0-beta.3 – 2026-12-08

- Ausführliche README: Begriffe, alle Optionen und Werkzeuge mit Beispielen, Rezepte (Menüs, Seitennavigation, Brotkrumen, Sitemap, Sprachumschalter, JSON), Datensätze, Websites, Rechte.
- Composer-Angaben englisch, Hinweise auf das frühere routes entfernt.

## 1.0.0-beta.2 – 2026-11-30

- **yrewrite:** Ist yrewrite installiert, beginnt `new Nav()` beim Startpunkt (`mount_id`) der aktuellen Domain, und die Startpunkte der anderen Domains fehlen im Menü – wie `setStart(-1)` in navigation_array für REDAXO 5. Ohne yrewrite ändert sich nichts; mit routes kommt das wie bisher von routes.
- `composer.json`: yrewrite und routes als Vorschläge.

## 1.0.0-beta.1 – 2026-11-30

Erste Version – der Nachfolger von navigation_array für REDAXO 6 mit geschärfter Aufgabe: die Navigation als Baum
typisierter Einträge und Werkzeuge, ihn aufzulösen; die Ausgabe ist eigener Code.

- **Aus navigation_array übernommen** (umbenannt, siehe „Umstieg“ im README): `Nav` mit `items()`, `walk()`, `find()`,
  `breadcrumb()`, `jsonLd()`, Einträge `NavItem`, Brotkrumen `NavCrumb`, Metafeld „Nicht in der Navigation zeigen“
  (dieselbe Spalte `meta_nav_hidden`, die Werte bleiben), Extension Points `NavItemGenerated` und `NavStart`, einfache
  Ausgaben `NavMenu` und `NavBreadcrumb`.
- **Neue Werkzeuge:** `flatten()` (alle Einträge der Reihe nach), `branch()` (Ebene im Zweig der aktuellen Seite),
  `siblings()`, `prev()`, `next()`, `toArray()` (reine Arrays); Option `activeOnly` für aufklappende Seitennavigationen.
- **Datensätze als Einträge:** virtuelle Einträge (`NavItem::virtual()`, `withChildren()`) – ein AddOn hängt Datensätze
  mit Detailseite unter ihre Übersicht; ist einer die aktuelle Seite, wird die Übersicht aktiv.
- **Mehrere Websites:** neuer Extension Point `NavCategoryCheck` – mit klxm/routes beginnt die Navigation beim
  Seitenbaum der aktuellen Website und lässt die anderen weg, ohne eigenen Code.
- **Neue Metafelder:** „Titel in der Navigation“ (je Sprache, `$item->label`), „Link in der Navigation“ (Linkauswahl),
  „Externe Adresse in der Navigation“ (`$item->external`), „Link in neuem Fenster öffnen“ (`$item->target`).
- **Online samt Eltern:** `find()` liefert nichts für Kategorien, deren Eltern offline sind.
- **Einmal je Aufruf:** gleiche Navigationen teilen den Baum (Kopf, Handy-Menü, Fuß, Brotkrumen); Änderungen der
  Struktur verwerfen ihn.
- **Doku:** Vergleich mit `CategoryNavigation` des Cores, Rezepte (Ausklappmenü, Seitennavigation, Fußmenü, Blättern,
  JSON), „Menü leer – warum?“. Tests mit PHPUnit.

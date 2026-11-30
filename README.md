# nav für REDAXO 6

**Die Navigation als Baum typisierter Einträge – und Werkzeuge, ihn aufzulösen. Die Ausgabe ist dein Code.**

nav liest den Seitenbaum von REDAXO 6 und gibt ihn dir als Einträge zurück: Kategorien, auf Wunsch ihre Artikel,
Datensätze mit Detailseite, jeweils mit Adresse, Menütitel, Link-Ziel und der Information, ob ein Eintrag die aktuelle
Seite ist oder auf dem Weg dorthin liegt. Daraus baust du Hauptmenü, Handy-Menü, Seitennavigation, Brotkrumen,
Inhaltsverzeichnis oder JSON für JavaScript – mit genau dem Markup, das dein Template braucht.

> **Kompatibel mit [fluid](https://github.com/KLXM/fluid)**, dem Bearbeiten direkt auf der Website für REDAXO 6. nav
> funktioniert auch ohne fluid. Mit fluid steuert der Seitenbaum „nicht im Menü“, die Menüs der Kits in
> [fluid plus](https://github.com/KLXM/fluid_plus) bauen auf nav auf, Änderungen erscheinen sofort.

> [!NOTE]
> nav ist der Nachfolger von [navigation_array](https://github.com/KLXM/navigation_array) für REDAXO 6 (siehe
> [Umstieg](#umstieg-von-navigation_array)). Die Fassung für REDAXO 5 pflegt Friends Of REDAXO unter
> [FriendsOfREDAXO/navigation_array](https://github.com/FriendsOfREDAXO/navigation_array).

![Menü auf fluid.klxm.de mit aufgeklapptem Bereich „REDAXO 6“ – gebaut aus nav](docs/screenshots/menu.png)

## Inhalt

- [Installation](#installation)
- [In fünf Minuten zum Menü](#in-fünf-minuten-zum-menü)
- [Grundbegriffe](#grundbegriffe) – Baum, Eintrag, aktiv und aktuell, Ebenen
- [Optionen](#optionen) – was in den Baum kommt
- [Werkzeuge](#werkzeuge) – den Baum auflösen
- [Der Eintrag `NavItem`](#der-eintrag-navitem)
- [Metafelder für Redakteure](#metafelder-für-redakteure) – Menütitel, Link-Ziel, ausblenden
- [Rezepte](#rezepte) – Hauptmenü, Handy-Menü, Seitennavigation, Brotkrumen, Sitemap, Sprachwechsel, JSON …
- [Datensätze als Einträge](#datensätze-als-einträge)
- [Mehrere Websites und Domains](#mehrere-websites-und-domains) – routes, yrewrite
- [Geschützte Bereiche](#geschützte-bereiche)
- [Einfache Ausgaben](#einfache-ausgaben) – `NavMenu`, `NavBreadcrumb`
- [Extension Points](#extension-points)
- [nav und der Core](#nav-und-der-core) · [Leistung](#leistung) · [Menü leer – warum?](#menü-leer--warum)
- [Umstieg von navigation_array](#umstieg-von-navigation_array)

## Installation

```bash
composer require klxm/nav:^1.0@beta
php bin/console migrate
```

Voraussetzungen: PHP 8.5, REDAXO 6. Keine Einstellungen, keine eigenen Tabellen – `migrate` legt nur die
[Metafelder](#metafelder-für-redakteure) an den Kategorien an.

## In fünf Minuten zum Menü

Im Template:

```php
<?php

use Klxm\Nav\Nav;
use Klxm\Nav\NavItem;

use function Redaxo\Core\View\escape;

$nav = new Nav(depth: 1);   // erste Ebene und eine darunter
?>
<nav aria-label="Hauptmenü">
    <ul>
        <?= $nav->walk(static fn (NavItem $item, Closure $children): string => '<li' . ($item->active ? ' class="active"' : '') . '>'
            . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>'
            . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '')
            . '</li>') ?>
    </ul>
</nav>
```

Das ist alles: Offline-Seiten, Seiten ohne Recht und ausgeblendete Seiten fehlen von selbst, die aktuelle Seite trägt
`aria-current="page"`, der Weg dorthin die Klasse `active`. Wer gar kein eigenes Markup schreiben möchte, nimmt
[`NavMenu`](#einfache-ausgaben).

## Grundbegriffe

**Baum.** `new Nav()` beschreibt, *welcher* Teil des Seitenbaums gebraucht wird (Start, Tiefe, Filter …). Gebaut wird er
erst, wenn du ein Werkzeug aufrufst – und dann nur einmal je Aufruf der Seite, egal wie oft ihn Kopf, Fuß und
Brotkrumen verwenden.

**Eintrag.** Jeder Knoten ist ein `NavItem`: ein Objekt mit festen Eigenschaften (`label`, `url`, `children` …). Objekte
statt Arrays, weil sie bei großen Bäumen nur etwa die Hälfte an Speicher brauchen und Tippfehler sofort auffallen. Wer ein
reines PHP-Array möchte, ruft `toArray()` auf.

**Aktiv und aktuell.**

```
Start
├── Leistungen          active   (liegt auf dem Weg zur aktuellen Seite)
│   ├── Beratung        active
│   │   └── Workshops   active + current   (die aktuelle Seite)
│   └── Umsetzung
└── Kontakt
```

- `current` – genau die Seite, die gerade aufgerufen ist (bzw. ihre Kategorie).
- `active` – die aktuelle Seite *und* alle Einträge darüber. Gut für aufgeklappte Untermenüs und hervorgehobene
  Hauptpunkte.

**Ebenen.** `level` zählt ab 0 für die erste Ebene der Navigation (nicht des ganzen Seitenbaums). `depth` gibt an, wie
viele Ebenen *unter* der ersten mitkommen: `depth: 0` = nur die erste, `depth: 1` = erste und zweite.

## Optionen

Alle Optionen sind benannte Argumente des Konstruktors. `Nav` ist `readonly` – für eine andere Navigation legst du
einfach eine weitere an.

| Option | Standard | Wirkung |
|---|---|---|
| `start` | `null` | wo der Baum beginnt (siehe unten) |
| `depth` | `4` | Ebenen unterhalb der ersten (`0` = nur die erste) |
| `activeOnly` | `false` | unterhalb der ersten Ebene nur der Zweig der aktuellen Seite |
| `ignoreOffline` | `true` | Offline-Kategorien und -Artikel weglassen |
| `exclude` | `[]` | Kategorien samt Unterkategorien weglassen |
| `filter` | `null` | `fn (Category $cat): bool` – `false` lässt die Kategorie samt Unterkategorien weg |
| `data` | `null` | `fn (Category $cat): array` – eigene Daten je Eintrag (`$item->data`) |
| `articles` | `false` | die Artikel jeder Kategorie (ohne Startartikel) als `$item->articles` |
| `languageId` | aktuelle | Sprache der Navigation |
| `hidden` | `false` | auch Kategorien mit „Nicht in der Navigation zeigen“ |

### `start` – wo der Baum beginnt

```php
new Nav();                    // Start der aktuellen Website: mit routes oder yrewrite deren Seitenbaum, sonst die oberste Ebene
new Nav(start: 0);            // immer die oberste Ebene, auch bei mehreren Websites
new Nav(start: 12);           // die Unterkategorien von Kategorie 12
new Nav(start: [8, 9, 10]);   // genau diese Kategorien, in dieser Reihenfolge (z. B. ein Fußmenü)
```

### `depth` und `activeOnly` – wie tief

```php
new Nav(depth: 0);                    // nur die Hauptpunkte
new Nav(depth: 2);                    // drei Ebenen, alle aufgeklappt (z. B. ein Mega-Menü)
new Nav(depth: 3, activeOnly: true);  // Hauptpunkte, darunter nur der Zweig der aktuellen Seite (aufklappende Seitennavigation)
```

### `exclude`, `filter`, `hidden` – was wegfällt

```php
use Redaxo\Core\Content\Category;

new Nav(exclude: [4, 17]);   // Kategorie 4 und 17 samt Unterseiten

// nur Kategorien mit dem Template „landing“ weglassen
new Nav(filter: static fn (Category $cat): bool => 'landing' !== $cat->getStartArticle()->templateKey);

// eigenes Metafeld: nur Seiten mit „im Fußmenü“
new Nav(start: 0, depth: 0, filter: static fn (Category $cat): bool => (bool) $cat->getValue('meta_in_footer'));

new Nav(hidden: true);       // auch Seiten mit „Nicht in der Navigation zeigen“ (z. B. für eine vollständige Sitemap)
```

### `data` – eigene Daten je Eintrag

```php
$nav = new Nav(depth: 1, data: static fn (Category $cat): array => [
    'icon' => (string) $cat->getValue('meta_icon'),
    'teaser' => (string) $cat->getStartArticle()->getValue('meta_teaser'),
]);

foreach ($nav->items() as $item) {
    echo $item->data['icon'] . ' ' . $item->label;
}
```

### `articles` und `languageId`

```php
// eine Kategorie mit ihren Artikeln (ohne Startartikel), z. B. für eine Dokumentation
foreach (new Nav(start: [20], depth: 0, articles: true)->items()[0]->articles ?? [] as $article) {
    echo $article->label . ' ' . $article->url;   // $article->current, $article->isArticle() === true
}

// Navigation in einer anderen Sprache (z. B. für einen Sprachwechsler mit Vorschau)
new Nav(languageId: 2);
```

## Werkzeuge

| Methode | Ergebnis |
|---|---|
| `items()` | die Einträge der ersten Ebene, jeder mit seinen Kindern |
| `walk(Closure)` | Ausgabe, verschachtelt – der Callback bekommt den Eintrag und eine Closure für seine Kinder |
| `flatten()` | alle Einträge der Reihe nach (Tiefe zuerst) |
| `find($category = null)` | der Eintrag der aktuellen oder einer bestimmten Kategorie, mit Kindern |
| `branch($level = 1)` | die Einträge einer Ebene im Zweig der aktuellen Seite |
| `siblings($category = null)` | die Einträge derselben Ebene (die Kategorie selbst eingeschlossen) |
| `prev($category = null)`, `next(…)` | vorheriger und nächster Eintrag derselben Ebene |
| `breadcrumb($category = null, NavCrumb ...$append)` | der Pfad von oben bis zur Seite, als `NavCrumb` |
| `jsonLd(…)` | Brotkrumen als Schema.org `BreadcrumbList` (`<script type="application/ld+json">`) |
| `toArray()` | der Baum als reines PHP-Array |

`$category` ist überall eine `Category`, eine ID oder `null` für die aktuelle Seite.

### `items()` – selbst durchlaufen

```php
foreach (new Nav(depth: 1)->items() as $item) {
    echo $item->label;
    foreach ($item->children as $child) {
        echo ' – ' . $child->label;
    }
}
```

### `walk()` – verschachtelt ausgeben

Der Callback rendert *einen* Eintrag. `$children()` rendert dessen Kinder mit demselben Callback – du musst dich nicht
um Ebenen kümmern. Was der Callback zurückgibt, setzt `walk()` zusammen.

```php
echo '<ul>' . $nav->walk(static fn (NavItem $item, Closure $children): string => '<li>'
    . escape($item->label)
    . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '')
    . '</li>') . '</ul>';
```

Ohne Ausgabe, z. B. zum Sammeln, gibt der Callback `''` zurück und ruft `$children()` auf, um tiefer zu gehen.

### `flatten()` – alles in einer Liste

```php
// alle Adressen
$urls = array_map(static fn (NavItem $i): string => $i->url, new Nav(depth: 10)->flatten());

// eingerückt nach Ebene
foreach (new Nav(depth: 3)->flatten() as $item) {
    echo str_repeat('  ', $item->level) . $item->label . "\n";
}
```

### `find()` – ein bestimmter Eintrag

```php
$here = $nav->find();          // die aktuelle Seite mit ihren Unterseiten
$about = $nav->find(12);       // Kategorie 12 – auch wenn sie außerhalb von `start` liegt

foreach ($here?->children ?? [] as $child) {
    echo $child->label;        // Unterseiten der aktuellen Seite, z. B. als Kacheln
}
```

`depth` zählt bei `find()` (und `branch()`) ab dem gefundenen Eintrag – für Unterseiten mindestens `depth: 1`.
`find()` liefert `null` für Kategorien, die offline sind (auch wenn nur eine Elternkategorie offline ist), kein Recht
haben oder ausgeblendet sind.

### `branch()` – der Zweig der aktuellen Seite

`branch(1)` liefert die zweite Ebene unter dem Hauptbereich der aktuellen Seite, `branch(2)` die dritte Ebene unter dem
Unterbereich – egal, wie tief die aktuelle Seite liegt.

```php
// Seite „Leistungen › Beratung › Workshops“ ist aktuell
new Nav()->branch(1);   // Beratung, Umsetzung, …   (Kinder von „Leistungen“)
new Nav()->branch(2);   // Workshops, …             (Kinder von „Beratung“)
```

Ohne aktuelle Seite (z. B. auf der Konsole) oder auf der Startseite ist das Ergebnis leer.

### `siblings()`, `prev()`, `next()` – Nachbarn

```php
$nav = new Nav();
$nav->siblings();   // alle Seiten neben der aktuellen (sie selbst eingeschlossen)
$nav->prev();       // vorherige Seite derselben Ebene oder null
$nav->next(12);     // die Seite nach Kategorie 12 oder null
```

### `breadcrumb()` und `jsonLd()` – der Pfad

```php
foreach (new Nav()->breadcrumb() as $crumb) {
    // $crumb->name, $crumb->url, $crumb->current (nur der letzte), $crumb->category
}
```

Für die aktuelle Seite endet der Pfad mit dem aktuellen Artikel, wenn er nicht der Startartikel seiner Kategorie ist.
Eigene Einträge hängst du an – z. B. den Datensatz einer Detailseite: `breadcrumb(null, new NavCrumb($title, $url))`.
`jsonLd()` gibt denselben Pfad als strukturierte Daten aus, mit absoluten Adressen.

### `toArray()` – reine Arrays

```php
$array = new Nav(depth: 1)->toArray();
// [['id' => 3, 'label' => 'Leistungen', 'url' => '/leistungen', 'active' => true, 'children' => [...], ...], ...]

echo json_encode(new Nav(depth: 1)->items());   // dasselbe als JSON – NavItem ist JsonSerializable
```

## Der Eintrag `NavItem`

| Eigenschaft / Methode | Inhalt |
|---|---|
| `label` | Text fürs Menü: „Titel in der Navigation“, sonst der Name – **im Menü immer `label` nehmen** |
| `name` | Name der Seite (z. B. für `title`-Attribute oder Brotkrumen) |
| `url` | Adresse – oder das Link-Ziel aus den Metafeldern |
| `target`, `external` | `_blank` bei „Link in neuem Fenster öffnen“; `true`, wenn die Adresse auf eine andere Website führt |
| `active`, `current` | auf dem Weg zur aktuellen Seite / die aktuelle Seite (siehe [Grundbegriffe](#grundbegriffe)) |
| `level`, `path` | Ebene in dieser Navigation (0 = erste) und IDs der Elternkategorien |
| `id`, `parentId` | ID der Kategorie und ihrer Elternkategorie (0 auf oberster Ebene des Seitenbaums) |
| `children`, `hasChildren()` | Einträge der nächsten Ebene |
| `articles`, `isArticle()` | Artikel der Kategorie (Option `articles`); der Eintrag selbst ist ein Artikel |
| `isVirtual()` | Eintrag ohne Kategorie, z. B. ein [Datensatz](#datensätze-als-einträge) |
| `data` | eigene Daten (Option `data`, [Extension Point](#navitemgenerated)) |
| `element` | die `Category` (bzw. der `Article`) selbst, `null` bei virtuellen Einträgen – z. B. für `getValue()` |
| `withData(array)`, `withChildren(array)` | Kopie mit ergänzten Daten bzw. anderen Kindern |
| `toArray()` | der Eintrag als Array, rekursiv |
| `NavItem::virtual(…)` | erzeugt einen [virtuellen Eintrag](#datensätze-als-einträge) |

Ein Link, der alle Möglichkeiten der Redakteure berücksichtigt:

```php
$link = static fn (NavItem $item): string => '<a href="' . escape($item->url) . '"'
    . ($item->current ? ' aria-current="page"' : '')
    . ('' !== $item->target ? ' target="_blank" rel="noopener"' : '')
    . '>' . escape($item->label) . '</a>';
```

## Metafelder für Redakteure

nav bringt diese Felder für Kategorien mit (Backend → Kategorie bearbeiten → Metadaten; „nicht im Menü“ mit fluid auch im
Seitenbaum der Website):

| Feld | Spalte | Wirkung im Eintrag |
|---|---|---|
| Nicht in der Navigation zeigen | `meta_nav_hidden` | die Kategorie fehlt samt Unterseiten – sie bleibt online, an ihrer Stelle und in den Brotkrumen |
| Titel in der Navigation | `meta_nav_title` (je Sprache) | `label` – z. B. „Team“ statt „Unser Team und unsere Geschichte“ |
| Link in der Navigation | `meta_nav_link` | `url` zeigt auf diese Seite (Linkauswahl) – z. B. ein Menüpunkt, der in einen anderen Bereich führt |
| Externe Adresse in der Navigation | `meta_nav_url` | `url` ist diese Adresse, `external` ist `true` – Vorrang vor dem Link |
| Link in neuem Fenster öffnen | `meta_nav_blank` | `target` ist `_blank` |

Damit das wirkt, muss dein Menü `label`, `url` und `target` des Eintrags verwenden (siehe Link oben). Im Code:

```php
use Klxm\Nav\NavMeta;
use Redaxo\Core\Content\CategoryHandler;

NavMeta::of($category)->navHidden;                                    // lesen
NavMeta::of($category)->navTitle;
CategoryHandler::edit($id, $languageId, [], ['nav_hidden' => true]);  // setzen
```

## Rezepte

Alle Rezepte setzen voraus:

```php
use Klxm\Nav\Nav;
use Klxm\Nav\NavItem;

use function Redaxo\Core\View\escape;
```

### Hauptmenü mit Untermenüs – ohne JavaScript

`<details>`/`<summary>` bringen Tastaturbedienung und den Zustand für Screenreader mit:

```php
$nav = new Nav(depth: 1);

echo '<nav aria-label="Hauptmenü"><ul class="menu">' . $nav->walk(static fn (NavItem $item, Closure $children): string => $item->hasChildren()
    ? '<li><details' . ($item->active ? ' open' : '') . '><summary>' . escape($item->label) . '</summary><ul>'
        . '<li><a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>Übersicht</a></li>'
        . $children() . '</ul></details></li>'
    : '<li><a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '')
        . ('' !== $item->target ? ' target="_blank" rel="noopener"' : '') . '>' . escape($item->label) . '</a></li>') . '</ul></nav>';
```

Der Hauptpunkt mit Untermenü bekommt den Eintrag „Übersicht“, damit seine eigene Seite erreichbar bleibt.

### Hauptmenü mit Button und `aria-expanded`

Wenn das Untermenü beim Überfahren aufgehen soll, eignet sich das Muster „Disclosure“: ein Button schaltet die Liste.

```php
echo '<nav aria-label="Hauptmenü"><ul class="menu">' . $nav->walk(static function (NavItem $item, Closure $children): string {
    if (!$item->hasChildren() || $item->level > 0) {
        return '<li><a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a></li>';
    }
    $id = 'sub-' . $item->id;

    return '<li class="has-sub' . ($item->active ? ' active' : '') . '">'
        . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>'
        . '<button type="button" aria-expanded="false" aria-controls="' . $id . '"><span class="visually-hidden">Untermenü ' . escape($item->label) . '</span></button>'
        . '<ul id="' . $id . '" hidden>' . $children() . '</ul></li>';
}) . '</ul></nav>';
```

Dazu ein paar Zeilen in einer Skriptdatei des Projekts:

```js
document.querySelectorAll('.menu [aria-controls]').forEach((btn) => btn.addEventListener('click', () => {
  const open = btn.getAttribute('aria-expanded') !== 'true';
  btn.setAttribute('aria-expanded', String(open));
  document.getElementById(btn.getAttribute('aria-controls')).hidden = !open;
}));
```

### Handy-Menü mit `popover`

Das HTML-Attribut `popover` öffnet und schließt das Menü ohne eigenes Skript (Escape und Klick daneben inklusive):

```php
<button type="button" popovertarget="mobile-menu">Menü</button>
<nav id="mobile-menu" popover aria-label="Hauptmenü">
    <ul><?= new Nav(depth: 2)->walk(static fn (NavItem $item, Closure $children): string => '<li>'
        . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>'
        . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '') . '</li>') ?></ul>
</nav>
```

Kopf- und Handy-Menü mit denselben Optionen teilen sich den Baum – nav baut ihn nur einmal.

### Mega-Menü mit Symbol und Text je Bereich

```php
use Redaxo\Core\Content\Category;

$nav = new Nav(depth: 2, data: static fn (Category $cat): array => ['teaser' => (string) $cat->getStartArticle()->getValue('meta_teaser')]);

foreach ($nav->items() as $main) {
    echo '<section class="mega"><h2>' . escape($main->label) . '</h2>';
    foreach ($main->children as $column) {
        echo '<div><a href="' . escape($column->url) . '"><strong>' . escape($column->label) . '</strong></a>';
        echo '<p>' . escape($column->data['teaser']) . '</p><ul>';
        foreach ($column->children as $link) {
            echo '<li><a href="' . escape($link->url) . '">' . escape($link->label) . '</a></li>';
        }
        echo '</ul></div>';
    }
    echo '</section>';
}
```

### Seitennavigation des aktuellen Bereichs

Links neben dem Inhalt: die Unterseiten des Hauptbereichs, aufgeklappt nur entlang der aktuellen Seite.

```php
$side = new Nav(activeOnly: true);
$render = static fn (array $items): string => '<ul>' . implode('', array_map(static fn (NavItem $item): string => '<li>'
    . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>'
    . '</li>', $items)) . '</ul>';

if ([] !== $items = $side->branch(1)) {
    echo '<nav aria-label="In diesem Bereich">' . $render($items) . '</nav>';
}
```

Mit verschachtelten Ebenen: statt `$render` den Teilbaum per `walk()`-Callback ausgeben – oder `find($id)->children`
des Hauptbereichs mit `activeOnly: true` durchlaufen.

### Unterseiten als Kacheln

Am Ende einer Übersichtsseite die Unterseiten zeigen:

```php
foreach (new Nav(depth: 1)->find()?->children ?? [] as $child) {
    echo '<a class="card" href="' . escape($child->url) . '"><h3>' . escape($child->label) . '</h3></a>';
}
```

`find()` ohne Argument nimmt die aktuelle Seite. `depth` zählt ab dem gefundenen Eintrag: `depth: 1` bringt seine
direkten Unterseiten mit.

### Brotkrumen

```php
$crumbs = new Nav()->breadcrumb();

echo '<nav aria-label="Sie sind hier"><ol class="breadcrumb">';
foreach ($crumbs as $crumb) {
    echo $crumb->current
        ? '<li><span aria-current="page">' . escape($crumb->name) . '</span></li>'
        : '<li><a href="' . escape($crumb->url) . '">' . escape($crumb->name) . '</a></li>';
}
echo '</ol></nav>';
```

Auf einer Detailseite mit eigenem letzten Eintrag und strukturierten Daten im `<head>`:

```php
use Klxm\Nav\NavCrumb;

$record = new NavCrumb($project->getValue('title'), $project->getUrl());
echo new Nav()->jsonLd(null, $record);          // im <head>
$crumbs = new Nav()->breadcrumb(null, $record); // im <body>
```

### Fußmenü

Aus festen Seiten:

```php
echo '<ul class="footer-menu">' . new Nav(start: [8, 9, 10], depth: 0)->walk(static fn (NavItem $item): string
    => '<li><a href="' . escape($item->url) . '">' . escape($item->label) . '</a></li>') . '</ul>';
```

Oder per Metafeld, das Redakteure selbst setzen (eigenes Metafeld `meta_in_footer` als Checkbox):

```php
new Nav(start: 0, depth: 0, hidden: true, filter: static fn (Category $cat): bool => (bool) $cat->getValue('meta_in_footer'));
```

`hidden: true` lässt auch Seiten zu, die im Hauptmenü ausgeblendet sind – typisch für Impressum und Datenschutz.

### Blättern: vorherige und nächste Seite

```php
$nav = new Nav();
echo '<nav class="pager" aria-label="Blättern">';
if ($prev = $nav->prev()) {
    echo '<a rel="prev" href="' . escape($prev->url) . '">← ' . escape($prev->label) . '</a>';
}
if ($next = $nav->next()) {
    echo '<a rel="next" href="' . escape($next->url) . '">' . escape($next->label) . ' →</a>';
}
echo '</nav>';
```

### Inhaltsverzeichnis der ganzen Website

```php
$sitemap = new Nav(start: 0, depth: 10);

echo '<ol class="sitemap">' . $sitemap->walk(static fn (NavItem $item, Closure $children): string => '<li>'
    . '<a href="' . escape($item->url) . '">' . escape($item->label) . '</a>'
    . ($item->hasChildren() ? '<ol>' . $children() . '</ol>' : '') . '</li>') . '</ol>';
```

Die XML-Sitemap für Suchmaschinen liefern routes oder yrewrite; nav ist für die sichtbare Seite.

### Auswahlfeld „Springe zu …“

```php
echo '<select onchange="location = this.value">';   // oder per Skriptdatei
foreach (new Nav(depth: 2)->flatten() as $item) {
    echo '<option value="' . escape($item->url) . '"' . ($item->current ? ' selected' : '') . '>'
        . str_repeat('– ', $item->level) . escape($item->label) . '</option>';
}
echo '</select>';
```

### Sprachwechsel

Die Sprachen kommen aus dem Core; nav braucht man dafür nicht – hier der Vollständigkeit halber:

```php
use Redaxo\Core\Content\Article;
use Redaxo\Core\Language\Language;

foreach (Language::getAll(true) as $language) {
    $article = Article::get(Article::getCurrentId(), $language->id);
    if ($article?->isOnline()) {
        echo '<a href="' . escape($article->getUrl()) . '" hreflang="' . escape($language->code) . '" lang="' . escape($language->code) . '"'
            . ($language->id === Language::getCurrentId() ? ' aria-current="true"' : '') . '>' . escape($language->name) . '</a>';
    }
}
```

### Symbol oder Farbe je Bereich, geerbt

`getClosestValue()` des Cores holt einen Metawert von der Kategorie oder ihrer nächsten Elternkategorie – so genügt es,
die Farbe am Hauptbereich zu setzen:

```php
$nav = new Nav(depth: 2, data: static fn (Category $cat): array => ['color' => (string) $cat->getClosestValue('meta_color')]);

echo $nav->walk(static fn (NavItem $item, Closure $children): string => '<li data-color="' . escape($item->data['color']) . '">'
    . escape($item->label) . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '') . '</li>');
```

### Zähler an Menüpunkten

Daten, die nicht aus der Kategorie kommen (Anzahl Artikel im Shop, neue Meldungen …), ergänzt ein Extension Point für
alle Navigationen auf einmal:

```php
use Klxm\Nav\ExtensionPoint\NavItemGenerated;
use Redaxo\Core\ExtensionPoint\Extension;

Extension::register(NavItemGenerated::class, static fn (NavItemGenerated $ep): NavItem
    => $ep->subject->withData(['count' => MyShop::countIn($ep->subject->id)]));

// im Menü
$count = (int) ($item->data['count'] ?? 0);
echo escape($item->label) . ($count > 0 ? ' <span class="badge">' . $count . '</span>' : '');
```

### JSON für JavaScript

```php
header('Content-Type: application/json');
echo json_encode(new Nav(depth: 2)->items());
```

Ergebnis je Eintrag: `id`, `parentId`, `name`, `label`, `url`, `target`, `external`, `level`, `path`, `active`,
`current`, `article`, `virtual`, `children`, `articles`, `data`. Ein Menü in Vue, Alpine oder Web Components liest
damit denselben Baum wie das Template.

## Datensätze als Einträge

Datensätze mit eigener Detailseite – Projekte, Produkte, Kapitel einer Wissensdatenbank – erscheinen als *virtuelle
Einträge* unter ihrer Übersichtsseite. Sie kommen dann in jedem Menü, in `flatten()`, in `toArray()` und im JSON vor.

Ein AddOn oder das Projekt hängt sie über den Extension Point `NavItemGenerated` an:

```php
use Klxm\Nav\ExtensionPoint\NavItemGenerated;
use Klxm\Nav\NavItem;
use Redaxo\Core\ExtensionPoint\Extension;

Extension::register(NavItemGenerated::class, static function (NavItemGenerated $ep): NavItem {
    $item = $ep->subject;
    if (42 !== $item->id) {   // Kategorie „Projekte“
        return $item;
    }
    $records = array_map(static fn (Project $p): NavItem => NavItem::virtual(
        $p->title,
        $p->url(),
        $item->level + 1,
        current: $p->isCurrent(),        // ist die Detailseite dieses Datensatzes aufgerufen?
        data: ['record' => $p->id],
    ), Project::all());

    return $item->withChildren([...$item->children, ...$records]);
});
```

- `NavItem::virtual($name, $url, $level, current:, children:, data:)` – auch verschachtelt, z. B. Kapitel und
  Unterkapitel; ein virtueller Eintrag ist `active`, wenn er oder eines seiner Kinder `current` ist.
- `withChildren()` setzt die Übersicht auf `active` und nimmt ihr `current`, wenn ein Datensatz die aktuelle Seite ist –
  genau wie bei echten Unterseiten.
- In Brotkrumen hängst du den Datensatz mit `breadcrumb(null, new NavCrumb(…))` an.

fluid macht das für Datenlisten mit „Einträge im Menü zeigen“.

## Mehrere Websites und Domains

`new Nav()` beginnt von selbst beim Seitenbaum der aktuellen Website, und die Seitenbäume der anderen fehlen im Menü –
ohne eigenen Code, mit beiden AddOns für Adressen:

- **[yrewrite](https://github.com/yakamara/yrewrite)** (Yakamara): Start ist der Startpunkt (`mount_id`) der aktuellen
  Domain, die Startpunkte der anderen Domains fehlen – wie `setStart(-1)` in navigation_array für REDAXO 5. nav meldet
  das selbst an, sobald yrewrite installiert ist.
- **[routes](https://github.com/KLXM/routes)** (KLXM): Start ist der Startpunkt der aktuellen Website, eine einzelne
  Seite (Landingpage) hat keine Navigation. routes meldet das an.

```php
new Nav();          // Menü der aktuellen Website bzw. Domain
new Nav(start: 0);  // der ganze Baum, über alle Websites hinweg (z. B. eine interne Übersicht)
```

Für eigene Lösungen gibt es die Extension Points [`NavStart`](#navstart) und [`NavCategoryCheck`](#navcategorycheck).

## Geschützte Bereiche

nav fragt für jede Kategorie `Category::isPermitted()` des Cores. Ein Login-AddOn – oder das Projekt – entscheidet über
den Extension Point `CategoryPermissionCheck` des Cores, was ein Besucher sehen darf; nav und alle anderen Navigationen
halten sich daran:

```php
use Redaxo\Core\Content\ExtensionPoint\CategoryPermissionCheck;
use Redaxo\Core\ExtensionPoint\Extension;

// Bereich „Intern“ (Kategorie 30) nur für angemeldete Mitglieder
Extension::register(CategoryPermissionCheck::class, static fn (CategoryPermissionCheck $ep): bool
    => $ep->subject && ((30 !== $ep->category->id && !in_array(30, $ep->category->path, true)) || MyLogin::isMember()));
```

Soll ein Bereich nur im Menü fehlen, aber erreichbar bleiben, ist „Nicht in der Navigation zeigen“ der richtige Weg.

## Einfache Ausgaben

Für die häufigsten Fälle zwei fertige Ausgaben nach dem Muster des Cores (`Renderable`, View-Datei daneben):

```php
use Klxm\Nav\Component\NavBreadcrumb;
use Klxm\Nav\Component\NavMenu;

echo new NavMenu(new Nav(depth: 1), label: 'Hauptmenü', activeClass: 'is-active', class: 'menu')->render();
echo new NavBreadcrumb(new Nav(), label: 'Sie sind hier', jsonLd: true)->render();
```

- `NavMenu` gibt `<nav><ul>…</ul></nav>` aus: `label` und `target` des Eintrags, die aktuelle Seite mit
  `aria-current="page"`, der Weg dorthin mit `activeClass`.
- `NavBreadcrumb` gibt `<nav><ol>…</ol></nav>` aus, auf Wunsch samt JSON-LD; eigene letzte Einträge über
  `append: [new NavCrumb(…)]`.

Eigenes Markup im Projekt, ohne die Klassen anzufassen:

```php
use Redaxo\Core\View\ViewResolver;

ViewResolver::override(NavMenu::class, __DIR__ . '/views/nav-menu.php');   // z. B. in Project::boot()
```

Alles darüber hinaus baust du mit `walk()` – siehe [Rezepte](#rezepte).

## Extension Points

Extension Points sind wie im Core von REDAXO 6 Klassen – registriert wird mit dem Klassennamen, im Projekt z. B. in
`Project::boot()` oder per `#[AsExtension]` an einer statischen Methode.

### `NavItemGenerated`

Jeder Eintrag einer Kategorie, nachdem er gebaut ist. Rückgabe: der Eintrag, auf Wunsch mit `withData()` oder
`withChildren()` ergänzt (siehe [Zähler](#zähler-an-menüpunkten), [Datensätze](#datensätze-als-einträge)).

### `NavStart`

Start einer Navigation ohne `start`. Rückgabe wie die Option `start`; eine leere Liste bedeutet „keine Navigation“.
Eigenschaften: `subject`, `articleId`, `languageId`. routes und yrewrite (über nav) registrieren ihn.

```php
use Klxm\Nav\ExtensionPoint\NavStart;

#[AsExtension]
public static function navStart(NavStart $ep): int|array
{
    return MyDomains::mountId($ep->articleId) ?? $ep->subject;
}
```

### `NavCategoryCheck`

Gehört eine Kategorie in die Navigation der aktuellen Seite? `false` lässt sie samt Unterseiten weg. Anders als
`CategoryPermissionCheck` des Cores (Rechte, überall) wirkt er nur auf Navigationen – routes und yrewrite lassen damit
die Seitenbäume anderer Websites bzw. Domains weg. Eigenschaften: `subject`, `category`, `articleId`.

```php
use Klxm\Nav\ExtensionPoint\NavCategoryCheck;

Extension::register(NavCategoryCheck::class, static fn (NavCategoryCheck $ep): bool
    => $ep->subject && 'archiv' !== $ep->category->getStartArticle()->templateKey);
```

## nav und der Core

Der Core von REDAXO 6 bringt `CategoryNavigation` mit, den Nachfolger von `rex_navigation`. Wann was?

| | `CategoryNavigation` (Core) | nav |
|---|---|---|
| Ergebnis | fertiges HTML (`rex-navi1`, `rex-current` …) | Einträge – die Ausgabe ist dein Code |
| Rechte (`isPermitted()`) | werden nicht geprüft | geprüft |
| Menütitel, Link-Ziel, ausblenden | nein | Metafelder |
| Daten je Eintrag | Callbacks ändern Attribute | `data`, `withData()`, Extension Point |
| Artikel, Datensätze | nein | `articles: true`, virtuelle Einträge |
| Werkzeuge | – | `find()`, `branch()`, `siblings()`, `flatten()`, `prev()`/`next()` … |
| Brotkrumen | HTML | Einträge, JSON-LD |
| Mehrere Websites/Domains | nein | mit routes oder yrewrite von selbst |

nav baut auf den Mitteln des Cores auf: `Category::getChildren()`, `isPermitted()`, `isOnlineIncludingParents()`,
`getClosestValue()`, Adressen über `getUrl()` (dort hängen routes und yrewrite).

## Leistung

- Der Baum wird je Aufruf nur einmal gebaut: Navigationen mit denselben Optionen teilen ihn (mit eigenen Closures für
  `filter` oder `data` je Instanz). Ändert sich die Struktur im selben Aufruf, verwirft nav ihn.
- Einträge sind Objekte mit festen Eigenschaften: bei 11.000 Einträgen etwa 6 MB statt 11 MB als Arrays.
- Bei großen Seitenbäumen: `depth` so klein wie nötig; für Seitennavigationen `activeOnly` oder `branch()` statt des
  ganzen Baums.

## Menü leer – warum?

- **Offline:** Die Kategorie oder eine ihrer Eltern ist offline (oder `ignoreOffline: false` setzen).
- **Rechte:** Ein Login-AddOn verweigert sie über `CategoryPermissionCheck`.
- **Ausgeblendet:** „Nicht in der Navigation zeigen“ ist gesetzt (mit fluid: „nicht im Menü“ im Seitenbaum).
- **Andere Website oder Domain:** Mit routes oder yrewrite zeigt das Menü nur den Seitenbaum der aktuellen Website bzw.
  Domain; eine Landingpage (routes) hat keins. `start: 0` zeigt alles.
- **Start ohne Unterkategorien:** `start: 12` liefert die *Unterkategorien* von 12 – für die Kategorie selbst
  `start: [12]`.
- **Artikel statt Kategorien:** Seiten, die Artikel (keine Kategorien) sind, kommen nur mit `articles: true`.

## Umstieg von navigation_array

nav ist navigation_array für REDAXO 6 mit geschärfter Aufgabe. „Nicht in der Navigation zeigen“ bleibt dieselbe Spalte –
die Werte bleiben erhalten.

```bash
composer remove klxm/navigation_array
composer require klxm/nav:^1.0@beta
php bin/console migrate
```

| navigation_array | nav |
|---|---|
| `Klxm\NavigationArray\Navigation` | `Klxm\Nav\Nav` |
| `NavigationItem` | `NavItem` (dazu `label`, `target`, `external`, `isVirtual()`, `withChildren()`, `toArray()`) |
| `BreadcrumbItem` | `NavCrumb` |
| `NavigationMeta` | `NavMeta` (dazu Titel, Link, externe Adresse, neues Fenster) |
| `NavigationItemGenerated`, `NavigationStart` | `NavItemGenerated`, `NavStart`; neu `NavCategoryCheck` |
| `NavigationMenu`, `NavigationBreadcrumb` | `NavMenu`, `NavBreadcrumb` |
| `$item->name` im Menü | `$item->label` (berücksichtigt „Titel in der Navigation“) |

Aus REDAXO 5 (`BuildArray::create()->setDepth(2)->…->generate()`) wird `new Nav(depth: 2)->items()`: Optionen statt
Setter, Einträge statt Arrays, `walk()` mit Closure für die Kinder, `setStart(-1)` übernimmt yrewrite von selbst,
Komponenten statt Fragment.

## Lizenz

MIT – siehe [LICENSE](LICENSE). Ein Projekt von [KLXM Crossmedia](https://klxm.de), hervorgegangen aus navigation_array
von [Friends Of REDAXO](https://github.com/FriendsOfREDAXO/navigation_array).

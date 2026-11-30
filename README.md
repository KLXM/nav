# nav für REDAXO 6

**Die Navigation als Baum typisierter Einträge – und Werkzeuge, ihn aufzulösen. Die Ausgabe ist dein Code.**

Kategorien (auf Wunsch mit ihren Artikeln), Datensätze mit Detailseite, der aktuelle Pfad, Menütitel und Link-Ziele,
Brotkrumen und strukturierte Daten (Schema.org `BreadcrumbList`). Dazu zwei einfache Ausgaben für Menü und Brotkrumen.

> **Kompatibel mit [fluid](https://github.com/KLXM/fluid)**, dem Bearbeiten direkt auf der Website für REDAXO 6. nav
> funktioniert auch ohne fluid. Mit fluid steuert der Seitenbaum „nicht im Menü“, die Menüs der Kits in
> [fluid plus](https://github.com/KLXM/fluid_plus) bauen darauf auf, Änderungen erscheinen sofort.

> [!NOTE]
> nav ist der Nachfolger von [navigation_array](https://github.com/KLXM/navigation_array) für REDAXO 6 (siehe
> [Umstieg](#umstieg-von-navigation_array)). Die Fassung für REDAXO 5 pflegt Friends Of REDAXO unter
> [FriendsOfREDAXO/navigation_array](https://github.com/FriendsOfREDAXO/navigation_array).

## So sieht es aus

![Menü auf fluid.klxm.de mit aufgeklapptem Bereich „REDAXO 6“ – gebaut aus nav](docs/screenshots/menu.png)

## Installation

```bash
composer require klxm/nav:^1.0@beta
php bin/console migrate
```

Voraussetzungen: PHP 8.5, REDAXO 6. Keine Einstellungen, keine eigenen Tabellen – nur Metafelder an Kategorien.

## Schnellstart

```php
use Klxm\Nav\Nav;
use Klxm\Nav\NavItem;

use function Redaxo\Core\View\escape;

$nav = new Nav(depth: 1);   // erste Ebene und eine darunter

echo '<nav><ul>' . $nav->walk(static fn (NavItem $item, Closure $children): string => '<li' . ($item->active ? ' class="active"' : '') . '>'
    . '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>'
    . ($item->hasChildren() ? '<ul>' . $children() . '</ul>' : '')
    . '</li>') . '</ul></nav>';
```

`walk()` ruft deinen Callback je Eintrag auf und gibt ihm eine Closure, die die Kinder genauso rendert – verschachteltes
Markup ohne Buchhaltung über Ebenen. Wer lieber selbst durchläuft, nimmt `items()`.

## Optionen

Alle Optionen sind benannte Argumente des Konstruktors (`Nav` ist `readonly`):

| Option | Standard | Wirkung |
|---|---|---|
| `start` | `null` | `null` = Start der aktuellen Website (mit routes oder yrewrite deren Seitenbaum, sonst oberste Ebene), `0` = oberste Ebene, eine ID = deren Unterkategorien, `[1, 5, 12]` = genau diese Kategorien |
| `depth` | `4` | Ebenen unterhalb der ersten (`0` = nur die erste) |
| `activeOnly` | `false` | unterhalb der ersten Ebene nur der Zweig der aktuellen Seite (aufklappende Seitennavigation) |
| `ignoreOffline` | `true` | Offline-Kategorien und -Artikel weglassen |
| `exclude` | `[]` | Kategorien samt Unterkategorien weglassen |
| `filter` | `null` | `fn (Category $cat): bool` – `false` lässt die Kategorie samt Unterkategorien weg |
| `data` | `null` | `fn (Category $cat): array` – eigene Daten je Eintrag (`$item->data`) |
| `articles` | `false` | Artikel jeder Kategorie (ohne Startartikel) als `$item->articles` |
| `languageId` | aktuelle | Sprache der Navigation |
| `hidden` | `false` | auch Kategorien mit „Nicht in der Navigation zeigen“ |

Immer weggelassen: Kategorien ohne Recht (`Category::isPermitted()` des Cores – dort hängen sich Login-AddOns ein) und
Kategorien, die nicht zu dieser Navigation gehören (Extension Point [`NavCategoryCheck`](#navcategorycheck), z. B. die
Seitenbäume anderer Websites).

## Werkzeuge

| Methode | Ergebnis |
|---|---|
| `items(): list<NavItem>` | die Einträge der ersten Ebene mit ihren Kindern |
| `walk(Closure $callback): string` | Ausgabe, verschachtelt (siehe Schnellstart) |
| `flatten(): list<NavItem>` | alle Einträge der Reihe nach (Tiefe zuerst) – Sitemap, Suche, Auswahlfeld |
| `find(Category\|int\|null $category = null): ?NavItem` | Eintrag der aktuellen oder angegebenen Kategorie mit Kindern – auch außerhalb des Starts |
| `branch(int $level = 1): list<NavItem>` | die Einträge einer Ebene im Zweig der aktuellen Seite: `branch(1)` = zweite Ebene unter dem Hauptbereich |
| `siblings(Category\|int\|null $category = null): list<NavItem>` | die Einträge derselben Ebene (die Kategorie selbst eingeschlossen) |
| `prev(…)`, `next(…): ?NavItem` | vorheriger und nächster Eintrag derselben Ebene – zum Blättern |
| `breadcrumb(Category\|int\|null $category = null, NavCrumb ...$append): list<NavCrumb>` | Pfad von oben bis zur Kategorie, für die aktuelle Seite mit dem aktuellen Artikel am Ende; eigene Einträge danach |
| `jsonLd(…): string` | Brotkrumen als `<script type="application/ld+json">` mit absoluten Adressen |
| `toArray(): list<array>` | der Baum als reine PHP-Arrays |

### `NavItem`

| Eigenschaft / Methode | Inhalt |
|---|---|
| `id`, `parentId`, `name`, `url` | wie die Kategorie (`parentId` 0 auf oberster Ebene) |
| `label` | Text fürs Menü: „Titel in der Navigation“, sonst der Name |
| `target`, `external` | `_blank` bei „Link in neuem Fenster öffnen“; `true`, wenn die Adresse auf eine andere Website führt |
| `level`, `path` | Ebene (0 = erste) und IDs der Elternkategorien |
| `active`, `current` | im Pfad der aktuellen Seite / die aktuelle Seite |
| `children`, `hasChildren()` | Einträge der nächsten Ebene |
| `articles`, `isArticle()` | Artikel der Kategorie (mit `articles: true`) |
| `isVirtual()` | Eintrag ohne Kategorie, z. B. ein Datensatz ([siehe unten](#datensätze-als-einträge)) |
| `data`, `withData()`, `withChildren()` | eigene Daten; Kopien mit ergänzten Daten oder anderen Kindern |
| `element` | die `Category` (bzw. der `Article`) selbst, `null` bei virtuellen Einträgen |
| `toArray()` | der Eintrag als Array, rekursiv; `json_encode()` funktioniert direkt |

**Objekte statt Arrays:** Einträge sind Objekte mit festen Eigenschaften. Bei 11.000 Einträgen brauchen sie rund 6 MB statt
11 MB als assoziative Arrays und lesen sich etwas schneller; Tippfehler fallen sofort auf. Wer Arrays braucht, nimmt
`toArray()`.

## Metafelder der Kategorie

nav bringt für Kategorien diese Felder mit (Backend: Kategorie bearbeiten; mit fluid teils im Seitenbaum):

| Feld | Spalte | Wirkung |
|---|---|---|
| Nicht in der Navigation zeigen | `meta_nav_hidden` | Die Navigation lässt die Kategorie samt Unterseiten weg. Sie bleibt online, an ihrer Stelle und in den Brotkrumen. |
| Titel in der Navigation | `meta_nav_title` (je Sprache) | kurzer Name im Menü (`$item->label`) |
| Link in der Navigation | `meta_nav_link` | Linkauswahl: der Menüpunkt führt auf diese Seite statt auf die Kategorie |
| Externe Adresse in der Navigation | `meta_nav_url` | der Menüpunkt führt auf diese Adresse (`$item->external`), Vorrang vor dem Link |
| Link in neuem Fenster öffnen | `meta_nav_blank` | `$item->target === '_blank'` |

```php
use Klxm\Nav\NavMeta;
use Redaxo\Core\Content\CategoryHandler;

NavMeta::of($category)->navHidden;                                   // lesen
CategoryHandler::edit($id, $languageId, [], ['nav_hidden' => true]); // setzen
```

## Beispiele

### Ausklappmenü (barrierefrei, ohne Skript)

```php
echo '<nav aria-label="Hauptmenü"><ul class="menu">' . $nav->walk(static fn (NavItem $item, Closure $children): string => $item->hasChildren()
    ? '<li><details' . ($item->active ? ' open' : '') . '><summary>' . escape($item->label) . '</summary><ul>'
        . '<li><a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>Übersicht</a></li>'
        . $children() . '</ul></details></li>'
    : '<li><a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '')
        . ('' !== $item->target ? ' target="_blank" rel="noopener"' : '') . '>' . escape($item->label) . '</a></li>') . '</ul></nav>';
```

`<details>`/`<summary>` bringen Tastatur und Screenreader-Status mit. Wer lieber einen Button mit `aria-expanded` baut,
schreibt den Teil im Callback entsprechend.

### Seitennavigation des aktuellen Bereichs

```php
$side = new Nav(activeOnly: true);

foreach ($side->branch(1) as $item) {   // zweite Ebene unter dem Hauptbereich der aktuellen Seite
    echo '<a href="' . escape($item->url) . '"' . ($item->current ? ' aria-current="page"' : '') . '>' . escape($item->label) . '</a>';
}
```

### Fußmenü aus festen Seiten

```php
echo '<ul>' . new Nav(start: [8, 9, 10], depth: 0)->walk(static fn (NavItem $item): string
    => '<li><a href="' . escape($item->url) . '">' . escape($item->label) . '</a></li>') . '</ul>';
```

### Blättern: vorherige und nächste Seite

```php
$nav = new Nav();
if ($prev = $nav->prev()) {
    echo '<a rel="prev" href="' . escape($prev->url) . '">← ' . escape($prev->label) . '</a>';
}
if ($next = $nav->next()) {
    echo '<a rel="next" href="' . escape($next->url) . '">' . escape($next->label) . ' →</a>';
}
```

### Flache Liste und JSON

```php
$urls = array_map(static fn (NavItem $i): string => $i->url, new Nav(depth: 10)->flatten());

header('Content-Type: application/json');
echo json_encode(new Nav(depth: 2)->items());   // oder ->toArray() für ein PHP-Array
```

### Eigene Daten, auch geerbt

`getClosestValue()` des Cores holt einen Metawert von der Kategorie oder ihrer nächsten Elternkategorie – z. B. eine
Farbe je Bereich:

```php
$nav = new Nav(depth: 2, data: static fn (Category $cat): array => ['color' => (string) $cat->getClosestValue('cat_color')]);
```

### Brotkrumen und strukturierte Daten

```php
use Klxm\Nav\NavCrumb;

$nav = new Nav();
foreach ($nav->breadcrumb() as $crumb) {
    echo $crumb->current
        ? '<span aria-current="page">' . escape($crumb->name) . '</span>'
        : '<a href="' . escape($crumb->url) . '">' . escape($crumb->name) . '</a> › ';
}

// mit eigenem letzten Eintrag, z. B. dem Datensatz einer Detailseite
echo $nav->jsonLd(null, new NavCrumb($record->get('title'), $detailUrl));
```

## Datensätze als Einträge

Einträge ohne Kategorie – Datensätze mit Detailseite, Kapitel einer Wissensdatenbank – hängt ein AddOn über den Extension
Point `NavItemGenerated` unter ihre Übersichtsseite. Sie erscheinen dann in jedem Menü, in `flatten()` und im JSON:

```php
use Klxm\Nav\ExtensionPoint\NavItemGenerated;
use Klxm\Nav\NavItem;

Extension::register(NavItemGenerated::class, static function (NavItemGenerated $ep): NavItem {
    $item = $ep->subject;
    if (OVERVIEW_ID !== $item->id) {
        return $item;
    }
    $records = array_map(static fn ($r): NavItem => NavItem::virtual($r->title, $r->url(), $item->level + 1, current: $r->isCurrent()), MyTable::all());

    return $item->withChildren([...$item->children, ...$records]);
});
```

Ist ein Datensatz die aktuelle Seite, wird seine Übersicht `active` (nicht `current`) – wie bei echten Unterseiten.
fluid macht das so für Datenlisten mit „Einträge im Menü zeigen“.

## Mehrere Websites und Domains

`new Nav()` beginnt von selbst beim Seitenbaum der aktuellen Website, und die Seitenbäume der anderen fehlen im Menü –
ohne eigenen Code, mit beiden AddOns für Adressen:

- **[yrewrite](https://github.com/yakamara/yrewrite)** (Yakamara): Start ist der Startpunkt (`mount_id`) der aktuellen
  Domain, die Startpunkte der anderen Domains fehlen – wie `setStart(-1)` in navigation_array für REDAXO 5. nav meldet
  das selbst an, sobald yrewrite installiert ist.
- **[routes](https://github.com/KLXM/routes)** (KLXM): Start ist der Startpunkt der aktuellen Website, eine einzelne
  Seite (Landingpage) hat keine Navigation. routes meldet das an.

Für eigene Lösungen gibt es die Extension Points [`NavStart`](#navstart) und [`NavCategoryCheck`](#navcategorycheck).
`start: 0` liefert immer den ganzen Baum.

## Einfache Ausgaben

Für die häufigsten Fälle zwei fertige Ausgaben nach dem Muster des Cores (`Renderable`, View-Datei daneben):

```php
use Klxm\Nav\Component\NavBreadcrumb;
use Klxm\Nav\Component\NavMenu;

echo new NavMenu(new Nav(depth: 1), label: 'Hauptmenü', activeClass: 'is-active')->render();
echo new NavBreadcrumb(new Nav(), label: 'Sie sind hier', jsonLd: true)->render();
```

`NavMenu` gibt `<nav><ul>…</ul></nav>` aus, die aktuelle Seite mit `aria-current="page"`. `NavBreadcrumb` gibt
`<nav><ol>…</ol></nav>` aus, auf Wunsch samt JSON-LD. Eigenes Markup im Projekt, ohne die Klassen anzufassen:

```php
use Redaxo\Core\View\ViewResolver;

ViewResolver::override(NavMenu::class, __DIR__ . '/views/nav-menu.php');
```

Alles darüber hinaus schreibst du mit `walk()` selbst – siehe [Beispiele](#beispiele).

## Extension Points

Extension Points sind wie im Core von REDAXO 6 Klassen – registriert wird mit dem Klassennamen.

### `NavItemGenerated`

Jeder Eintrag einer Kategorie, nachdem er gebaut ist: eigene Daten (`withData()`) oder weitere Kinder (`withChildren()`).

```php
Extension::register(NavItemGenerated::class, static fn (NavItemGenerated $ep): NavItem
    => $ep->subject->withData(['badge' => MyShop::countIn($ep->subject->id)]));
```

### `NavStart`

Start einer Navigation ohne `start`: der Seitenbaum der aktuellen Website. routes registriert ihn, für yrewrite nav selbst. Rückgabe wie die Option
`start`; eine leere Liste bedeutet: keine Navigation. Eigenschaften: `subject`, `articleId`, `languageId`.

### `NavCategoryCheck`

Gehört eine Kategorie in die Navigation der aktuellen Seite? `false` lässt sie samt Unterseiten weg. Anders als
`CategoryPermissionCheck` des Cores (Rechte, überall) wirkt er nur auf Navigationen – routes und yrewrite lassen damit
die Seitenbäume anderer Websites bzw. Domains weg. Eigenschaften: `subject`, `category`, `articleId`.

## nav und der Core

Der Core von REDAXO 6 bringt `CategoryNavigation` mit, den Nachfolger von `rex_navigation`. Wann was?

| | `CategoryNavigation` (Core) | nav |
|---|---|---|
| Ergebnis | fertiges HTML (`rex-navi1`, `rex-current` …) | Einträge – die Ausgabe ist dein Code |
| Rechte (`isPermitted()`) | werden nicht geprüft | geprüft |
| Daten je Eintrag | Callbacks ändern Attribute | `data`, `withData()`, Metafelder, eigene Felder |
| Artikel, Datensätze | nein | `articles: true`, virtuelle Einträge |
| Brotkrumen | HTML | Einträge, JSON-LD |
| Mehrere Websites/Domains | nein | mit routes oder yrewrite von selbst |

nav baut auf den Mitteln des Cores auf: `Category::getChildren()`, `isPermitted()`, `isOnlineIncludingParents()`,
`getClosestValue()`, Adressen über `getUrl()` (dort hängt routes).

## Leistung

Der Baum wird je Aufruf nur einmal gebaut: Kopf, Handy-Menü, Fuß und Brotkrumen mit denselben Optionen teilen ihn
(Navigationen mit eigenen Closures je Instanz). Ändert sich die Struktur im selben Aufruf, verwirft nav ihn. Für große
Seitenbäume: `depth` so klein wie nötig, `activeOnly` oder `branch()` für Seitennavigationen.

## Menü leer – warum?

- **Offline:** Kategorien und ihre Eltern müssen online sein (oder `ignoreOffline: false`).
- **Rechte:** Ein Login-AddOn verweigert sie über `CategoryPermissionCheck`.
- **Ausgeblendet:** „Nicht in der Navigation zeigen“ ist gesetzt (mit fluid: „nicht im Menü“ im Seitenbaum).
- **Andere Website oder Domain:** Mit routes oder yrewrite zeigt das Menü nur den Seitenbaum der aktuellen Website bzw.
  Domain; eine Landingpage (routes) hat keins.
- **Start:** `start` zeigt auf eine Kategorie ohne Unterkategorien – `depth: 0` und `start: [id]` zeigt sie selbst.

## Umstieg von navigation_array

nav ist navigation_array für REDAXO 6 mit geschärfter Aufgabe. Die Metafelder bleiben dieselben Spalten – „Nicht in der
Navigation zeigen“ behält seine Werte.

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

Aus REDAXO 5 (`BuildArray::create()->setDepth(2)->…->generate()`) wird `new Nav(depth: 2)->items()` – Optionen statt
Setter, Einträge statt Arrays, `walk()` mit Closure für die Kinder, Komponenten statt Fragment.

## Lizenz

MIT – siehe [LICENSE](LICENSE). Ein Projekt von [KLXM Crossmedia](https://klxm.de), hervorgegangen aus navigation_array
von [Friends Of REDAXO](https://github.com/FriendsOfREDAXO/navigation_array).

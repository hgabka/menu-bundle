# hgabka/menu-bundle

Nyelvenként külön, többszintű menük Sonata admin fa-szerkesztővel. A menüket a konfiguráció adja (pl. `main`, `footer`), minden beállított nyelvhez külön menü jön létre.

## Telepítés

```bash
composer require hgabka/menu-bundle
```

```php
// config/bundles.php
Hgabka\MenuBundle\HgabkaMenuBundle::class => ['all' => true],
```

A bundle a Gedmo fa (nested set) listenert használja (`stof_doctrine_extensions`: `tree: true`), és a `hgabka/node-bundle` URL-választóját (belső oldal, külső cím, e-mail). Migráció: `doctrine:migrations:diff`, két új tábla: `hg_menu_menu`, `hg_menu_menu_item`.

## Konfiguráció

```yaml
# config/packages/hgabka_menu.yaml
hgabka_menu:
    menus:                      # név: címke (fordítási kulcs, a messages domainből)
        main: app.menu.main
        footer:                 # ikonnal
            label: app.menu.footer
            icon: 'fa fa-link'  # CSS osztály; alapból "fa fa-sitemap"
    locales: []                 # alapból a "requiredlocales" nyelvei
    template: '@HgabkaMenu/Menu/menu.html.twig'
```

A `menus` megadható sima névlistaként is (`[main, footer]`). Alapértelmezés: egyetlen `main` menü.

A hiányzó menük (új menünév vagy új nyelv esetén) létrejönnek, amikor valaki megnyitja őket az oldalsó menüből vagy a vezérlőpultról, vagy parancsból:

```bash
bin/console hgabka:menu:sync
```

## Admin

- **Oldalsó menü**: a „Menük” alatt minden menühöz egy link a fa-szerkesztőre, több nyelv esetén nyelvenként (pl. „Lábléc menü - magyar”, „Lábléc menü - angol”). A fa gyökere a menü nevét és ikonját mutatja.
- **Vezérlőpult**: a „Menük” sorban minden menühöz (nyelvenként) egy gomb, ugyanoda. Menülista nincs: a `hg_menu.admin.menu` listája az első menü szerkesztőjébe irányít; létrehozás, szerkesztés és törlés nincs, a menüket a konfiguráció adja.
- **Menüpontok** (`hg_menu.admin.menu_item`): a menü fa-szerkesztője, **bal oldalt a fa**, jobbra a kiválasztott elem űrlapja. Húzással átrendezés, új alelem, törlés. A vissza gomb a vezérlőpultra visz. Menüválasztás nélkül az első menüre irányít.

Egy elem mezői: cím, hivatkozás (belső oldal, külső cím vagy e-mail), megnyitás új ablakban, látható. A cím csak belső oldal esetén hagyható üresen, ilyenkor az oldal címe jelenik meg.

### Szerepkörök

A szerepkörök a service id-ból jönnek (Sonata szerepkör-kezelő):

| Admin | Szerepkörök |
| --- | --- |
| Menük | `ROLE_HG_MENU_ADMIN_MENU_{LIST,ALL}` |
| Menüpontok | `ROLE_HG_MENU_ADMIN_MENU_ITEM_{LIST,CREATE,EDIT,DELETE,REORDER,ALL}` |

```yaml
# security.yaml
role_hierarchy:
    ROLE_MENU_ADMIN:
        - ROLE_HG_MENU_ADMIN_MENU_ALL
        - ROLE_HG_MENU_ADMIN_MENU_ITEM_ALL
    ROLE_ADMIN:
        - ROLE_HG_MENU_ADMIN_MENU_ALL
        - ROLE_HG_MENU_ADMIN_MENU_ITEM_ALL
```

## Megjelenítés

```twig
{# kész <ul>/<li> kimenet, az aktuális nyelv menüje #}
{{ hgabka_menu('main') }}
{{ hgabka_menu('footer', {class: 'footer-menu', locale: 'en'}) }}

{# saját markup: MenuNode objektumok fája #}
{% for item in hgabka_menu_items('main') %}
    <a href="{{ item.url }}"{{ item.active ? ' class="active"' }}>{{ item.title }}</a>
    {% for child in item.children %} ... {% endfor %}
{% endfor %}
```

Opciók: `template` (saját sablon; változói: `name`, `items`, `class`), `locale`, `class` (a gyökérlista css osztálya).

Egy `MenuNode` mezői: `id`, `title`, `url`, `newWindow`, `active` (az elem oldala az aktuális), `hasActiveChild`, `children`, `level`; `hasChildren()`.

A kimenetből kimarad az offline elem, és az offline vagy törölt oldalra mutató elem is, az alelemeivel együtt. A belső hivatkozásokat (`[NT12]`) egy lekérdezés oldja fel, az URL a node-bundle `URLHelper`-éből jön. Az `<li>` osztályai: `menu-item`, `menu-level-N`, `active`, `active-parent`, `has-children`.

## Headless JSON API

Opt-in: az útvonalakat a kívánt prefixszel kell importálni.

```yaml
hgabka_menu_api:
    resource: '@HgabkaMenuBundle/config/routing_api.yaml'
    prefix: /api/v1
```

| Végpont | Válasz |
| --- | --- |
| `GET /menus` | `{menus, locales}` |
| `GET /menus/{name}/{locale}` | `{name, locale, items: [{id, title, url, newWindow, children}]}`; az `url` a Symfony oldal címe |

Ha a node-bundle (8.24) is telepítve van, a végpontok bekerülnek a `GET /openapi.json` leírásba, a hibák JSON-ok és a válaszok sütimentesek.

## Változások

### 8.12.0

- Headless API: a szerkesztett menük (lásd [Headless JSON API](#headless-json-api)).

### 8.11.0

- A menük az oldalsó menüben, a „Menük” alatt és a vezérlőpulton is egyenként jelennek meg (nyelvenként), és egyből a fa-szerkesztőre visznek. A menülista megszűnt.
- A menühöz ikon adható a konfigurációban (`{label, icon}`); a fa gyökere a menü nevét és ikonját mutatja. Követelmény: `hgabka/utils-bundle` ^8.17.0.
- A breadcrumbből kikerült a „Menük” elem, a vissza gomb a vezérlőpultra visz.

### 8.10.6

- A `hgabka_menu.menus` kulcsai (a menük nevei) kötőjellel együtt maradnak meg: a Symfony konfig a tömbkulcsokban a kötőjelet aláhúzásra cserélte, így a `footer-menu` `footer_menu` lett volna, és a `hgabka_menu('footer-menu')` nem találta volna. (Ha egy projekt kötőjeles nevet adott meg, a menü eddig aláhúzással mentődött: az átállás új, üres menüt hoz létre a kötőjeles néven. A mostani projektekben ilyen nincs.)

### 8.10.5

- A nyelvek `list<string>` típusúak, a felesleges `is_string()` ellenőrzés kikerült.

### 8.10.4

- Deprecationök: a Doctrine leképezésből kikerült az `alias` opció (DoctrineBundle 3.4), a `MenuItemRepository` `SortDirection`-t használ (Doctrine ORM), a `menu.html.twig` `??` kifejezése explicit zárójelet kapott (Twig 3.15). Javítás: a menü sablon megadott `class` értéke eddig hozzáfűzte a menü nevét (`nav nav--topmain`), most a megadott osztály kerül a listára, és csak az alapértelmezés `menu menu-<név>`. Követelmény: `hgabka/utils-bundle` ^8.12.0.

### 8.10.3
- `ide-twig.json`: a PhpStorm is megtalálja a `@HgabkaMenu` sablonokat.

### 8.10.2
- A menük listájában nem szerepel a nyelv oszlop, ha csak egy nyelv van beállítva.

### 8.10.1
- A menüpont hivatkozásánál a típus-legördülőben a telefonszám is választható (`tel:` link). Minimum `hgabka/node-bundle` ^8.11.3.

### 8.10.0
- Első kiadás.

# Queries and Visibility — Query scopes and preview

All models use `ScopableQuery` via `Model::query()`. This query automatically detects model capabilities and exposes chainable filtering scopes.

## Basic scopes

### `active(bool $active = true)`

Filters by `active` field. Available if the model has an `active` property.

```php
Content::query()->active()->all();               // active
Content::query()->active(active: false)->all();  // inactive
```

Scope parameters are read by name: pass them as **named arguments**. A positional argument is ignored (`active(false)` still filters the active rows, `language('fr')` filters nothing).

### `language(string $languageId)`

Filters by language. Available if the model has a `languageId` property.

```php
Content::query()->language(languageId: 'fr')->all();
```

### `atDate(string $date)`

Sets a reference date for `available()` and `publishable()`. Does NOT filter on its own.

```php
Content::query()->atDate(date: '2025-06-15')->available()->all();
```

## Composed scopes

### `available(bool $available = true)`

Filters available records: active AND within their publication window (`dateStart` ≤ now ≤ `dateEnd`).

```php
Content::query()->available()->all();
```

Behavior:
- If the model has no dates (Tag, Menu…) → equivalent to `active()`.
- `dateStart` and `dateEnd` accept `null` (= no bound).

### `publishable(bool $publishable = true)`

Like `available()`, but also checks that **all ancestors** in the tree are active and within their dates. The ancestor check applies to tree-structured models (Content, Tag, Menu, LlmMenu).

```php
Content::query()->publishable()->all();  // self + all ancestors OK
```

On a non-tree model, `publishable()` behaves like `available()`.

## Combining

Scopes combine freely:

```php
Content::query()
    ->language(languageId: 'fr')
    ->publishable()
    ->roots()            // tree filter
    ->orderBy(['name' => SORT_ASC])
    ->all();
```

## Preview mode

The `PreviewManager` allows viewing unpublished content.

### Configuration

Nothing to call: the `available()` and `publishable()` scopes read `PreviewManagerInterface` from `Blackcube\Injector\Injector` when the container has one. The package DI binds it to `PreviewManager`, so `Injector::init($container)` at bootstrap is enough. The `PreviewManager` reads preview state (active flag + simulated date) from the session via `PreviewContextInterface`.

### Scope behavior in preview mode

| Situation | `available()` / `publishable()` |
|---|---|
| Preview OFF | Normal filter (active + dates) |
| Preview ON, no simulated date | No filter (everything is visible) |
| Preview ON, with simulated date | Filters by dates only (no `active` filter) |

```php
$previewManager->isActive(): bool
$previewManager->getSimulateDate(): ?string  // e.g. '2025-12-25 00:00:00'
```

## Tree queries

`ScopableQuery` integrates tree filters. See [tree-structure.md](tree-structure.md) for details.

```php
Content::query()->roots()->active()->all();
Content::query()->forNode($parent)->children()->publishable()->all();
```

## Cache scope

### `cache(?int $ttl = null, ?Dependency $dependency = null)`

Enables query-level caching with a per-table dependency.

```php
Content::query()->publishable()->cache(ttl: 3600)->all();
```

Cache key: `dcore.{tableName}.{sha1(method:rawSql)}`. Dependency: `QueryCache::forTable($tableName)` — invalidated when `MAX(dateUpdate)` changes on the table.

Entity classes (in `Entities/`) use `->publishable()->cache(ttl: 3600)` by default, with two exceptions: `Entities\LlmMenu` caches without `publishable()`, `Entities\Addon` adds neither. Model classes (in `Models/`) do NOT cache.

## Query factory

`ScopableQuery::createFor()` auto-detects model capabilities and returns the right query type:

| Model implements | Query class |
|---|---|
| (none) | `ScopableQuery` |
| `ElasticInterface` | `ElasticQuery` |
| `HazeltreeInterface` | `HazeltreeQuery` |
| Both | `ElasticHazeltreeQuery` |

## Elastic queries

`ElasticQuery` allows filtering on dynamic JSON properties. Virtual JSON columns are accessible in `andWhere()` conditions.

## Pagination

`ActiveQueryPaginator` provides page-based pagination for any `ActiveQuery`.

```php
$paginator = (new ActiveQueryPaginator($query))
    ->withPageSize(20)
    ->withCurrentPage(1);

$items = $paginator->read();               // iterable for current page
$total = $paginator->getTotalItems();       // total record count
$pages = $paginator->getTotalPages();       // total page count
$paginator->isOnLastPage(): bool
$paginator->isPaginationRequired(): bool    // true if more than one page
```

Navigation:

```php
$next = $paginator->nextPage();         // ?static (null if last page)
$prev = $paginator->previousPage();     // ?static (null if first page)
```

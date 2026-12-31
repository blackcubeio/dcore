# Installation

```bash
composer require blackcube/dcore
```

## Requirements

- PHP 8.2+
- Relational DB with JSON support

## Configuration

The package uses `config-plugin` for automatic Yii3 registration. Four files are auto-loaded:

- `config/common/params.php` — parameters: the `addons` and `upgrades` lists of `blackcube/dcore`, filled by the add-ons and the modules
- `config/console/params.php` — the `upgrade` console command
- `config/common/di.php` — DI container definitions
- `config/common/bootstrap.php` — registers the `QueryExpressions` builders on the connection

### DI bindings

| Interface | Default implementation |
|---|---|
| `SlugGeneratorInterface` | `HazeltreeSlugGenerator` |
| `PreviewManagerInterface` | `PreviewManager` |
| `PreviewContextInterface` | `PreviewContext` |
| `JsonLdBuilderInterface` | `JsonLdBuilder` |

## Migrations

The application registers the migration namespace in its own params:

```php
'yiisoft/db-migration' => [
    'sourceNamespaces' => [
        'Blackcube\Dcore\Migrations',
    ],
],
```

Run migrations to create the 26 CMS tables and the 2 translation tables (`yii_source_message`, `yii_message`):

```bash
php yii.php migrate:up
```

On an existing base, apply the upgrades the installed packages declare before the migrations (see [Add-ons and upgrades](addons.md)):

```bash
php yii.php upgrade
php yii.php migrate:up
```

## Translations

The translation tables are read by `yiisoft/translator-message-db`; each package seeds its own categories in them.
dcore seeds `dcore-schemas`: the labels, hints and option titles of the built-in schemas, from
`src/i18n/schemas/<locale>.php` (de, en, es, fr, it, pt). Its config declares the category to the translator, read
from the database through `Yiisoft\Translator\Message\Db\MessageSource`, which the application configures.

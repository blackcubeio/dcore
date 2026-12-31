# dcore — Integration

## Split

- Package: the models, entities, queries, scopes, services, helpers, attributes, the 28 migrations, the `upgrade` console command, the config-plugin files, the schema label translations.
- Application: the database connection, the container services listed below, `Injector::init($container)`, the migration namespace in its params, the HTTP layer (`blackcube/ssr` for the front, `blackcube/dboard` for the admin), the `PROJECT` parameters.

## Yii (config-plugin)

`config/configuration.php`: `params` → `common/params.php` (returns `'blackcube/dcore' => ['addons' => [], 'upgrades' => []]`), `params-console` → `console/params.php` (registers the `upgrade` command), `di` → `common/di.php`, `bootstrap` → `common/bootstrap.php`, source directory `config`.

DI (`config/common/di.php:29-44`): the four bindings below (`:29-32`), plus `Services\AddonService` built with the `addons` list of the params and `Services\DatabaseUpgrade` built with the `upgrades` list (`:33-44`, see `addons.md`).

| Interface | Implementation |
|---|---|
| `Interfaces\SlugGeneratorInterface` | `Services\HazeltreeSlugGenerator` |
| `Interfaces\PreviewManagerInterface` | `Services\PreviewManager` (needs `PreviewContextInterface`) |
| `Interfaces\PreviewContextInterface` | `Services\PreviewContext` (needs `Yiisoft\Session\SessionInterface`) |
| `Interfaces\JsonLdBuilderInterface` | `Services\JsonLdBuilder` |

Bootstrap (`config/common/bootstrap.php:15-21`): `QueryExpressions::register($container->get(ConnectionInterface::class))` when the container has a connection.

## What the container must provide

| Service | Used by |
|---|---|
| `Yiisoft\Db\Connection\ConnectionInterface`, plus `ConnectionProvider::set()` for `yiisoft/active-record` | every model, `ReusableDependency`, `PublishableScope`, `ImportService` |
| `Blackcube\Injector\Injector::init($container)` | `ScopableQuery` (cache), the scopes (preview), `ReusableDependency`, `FileFormatter`, `ElasticMdService` (logger, `FileService`), `CacheFile` of `blackcube/fileprovider` |
| `Yiisoft\Cache\CacheInterface` (optional) | cached Entity queries; without it every query runs uncached |
| `Yiisoft\Session\SessionInterface` | `PreviewContext` |
| `Blackcube\FileProvider\Interfaces\FileProviderInterface` (config-plugin of `blackcube/fileprovider`) | `FileService` |
| `Interfaces\SsrRouteProviderInterface` (implemented by `blackcube/ssr`) | `HandlerDescriptorFactory` |
| `Psr\Log\LoggerInterface` (optional) | `ImportService`, `ElasticMdService` |
| `Services\FileService`, `MapperService`, `ImportService`, `ElasticMdService`, `XeoRefreshService`, `HandlerDescriptorFactory`, `Services\Xeo\*` | autowired, no definition in the package |

Migrations: add `Blackcube\Dcore\Migrations` to `yiisoft/db-migration` `sourceNamespaces` and run `php yii.php migrate:up` (`docs/installation.md:30-46`); on an existing base, `php yii.php upgrade` first (`docs/installation.md:48-53`). Parameters: `PROJECT` / `NAME` and `PROJECT` / `SUMMARY` rows in `parameters` feed `llms.txt`; a name ending with a dot and a language id in upper case (`SUMMARY.FR`) holds the value served in that language.

## Who uses what

| Consumer | Layer |
|---|---|
| `blackcube/ssr` (front) | `Entities\*`, `Helpers\Xeo`, `HandlerDescriptorFactory`, `Services\Xeo\*`, `JsonLdBuilder` |
| `blackcube/dboard` (admin) | `Models\*`, `FileService`, `XeoRefreshService`, `ImportService`, `ElasticMdService`, `MapperService`, `HazeltreeSlugGenerator`, `PreviewManager::SESSION_KEY` |
| `blackcube/mcp` | `Models\*`, `MapperService::describe()` / `export()`, `ElasticMdService`, `XeoRefreshService`, `Helpers\Element` with `ModelKind::Model` |
| `blackcube/graphql` | `Entities\*` |

## Tests

Three Codeception suites, `Unit`, `Models`, `Migration` (`tests/*.suite.yml`, `Asserts` module), run with `vendor/bin/codecept run`; the database connection and the query expression builders come from `tests/Support/MysqlHelper.php` (`createConnection()`); `tests/_bootstrap.php` loads the autoloader and `.env`.

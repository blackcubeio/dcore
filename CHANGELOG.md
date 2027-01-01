# Changelog

All notable changes to this project will be documented in this file.

## [2.1.0] - 2027-01-01

### Added

- `M000000000028UpdateTypes` adds the `noLanguage` column to `types`, false by default: the language of an element of
  the type is not forced on the request. `Type::isNoLanguage()` and `Type::setNoLanguage()` read and write it.
- `HandlerDescriptor::isNoLanguage()`: what the type of the element says of it, carried by `HandlerDescriptorFactory`;
  false for a descriptor without a type.

## [2.0.0] - 2026-12-23

### Added

- `M000000000026CreateTranslations` creates the translation tables `yii_source_message` and `yii_message`, read by
  `yiisoft/translator-message-db`; each package seeds its own categories in them.
- `M000000000027SeedSchemaTranslations` seeds the `dcore-schemas` category from `src/i18n/schemas/<locale>.php`: the
  labels, hints and option titles of the built-in schemas. The config declares `translation.dcore-schemas` to the
  translator.

### Changed

- The major version follows the Blackcube 2.0.0 packages.
- Requires `blackcube/active-record`, `blackcube/fileprovider` and `blackcube/injector` `^2.0`.
- Declares the packages its code uses and used to receive through other dependencies: `yiisoft/session`.
- Requires `yiisoft/definitions`, `yiisoft/translator` and `yiisoft/translator-message-db`, for the `dcore-schemas`
  category.
- Requires `yiisoft/event-dispatcher`, which the models use through `EventsTrait`; it was only a development dependency.
- No longer requires `yiisoft/log` and `yiisoft/log-target-file`: the code logs through `psr/log` only.

### Fixed

- `LlmsService` leaves out of `llms.txt` and `llms-full.txt` a menu node whose content or tag is not published, with
  its descendants: the node wrote its section heading with nothing under it.

## [1.1.1] - 2026-12-03

### Added

- A parameter may be given per language. `ParameterHelper::get()` takes an optional language id: it reads the name ending with a dot and that id in upper case (`SUMMARY.FR`) first, and falls back to the plain name. `llms.txt` and `llms-full.txt` read `PROJECT` / `NAME` and `PROJECT` / `SUMMARY` in the language of the root they serve.

### Fixed

- In the markdown of a content, a title that holds a line break stays on its heading line, and its highlighted or underlined words come out as plain text.

## [1.1.0] - 2026-12-02

### Changed

- The built-in `Section` bloc schema is a heading: `level` and `title`. It no longer carries the `description` text, and its Markdown mapping follows.

## [1.0.3] - 2026-11-12

### Added

- The add-on registry. An add-on declares itself in its own params (`'blackcube/dcore' => ['addons' => [id => class]]`) and carries `Addons\AddonInterface`: its name, its Composer package, the namespace of its migrations. The `addons` table (`M000000000025CreateAddons`, model `Addon`) holds the active ones, a row is an active add-on. `Services\AddonService` reads the declared, the active and the orphan add-ons, and activates, updates, deactivates or forgets one: activation plays the migrations of its namespace in order then writes its row with the installed version, deactivation reverts them most recent first and is refused before anything is touched when one of them is not revertible.
- Database upgrades. A module declares its upgrades in its params (`'blackcube/dcore' => ['upgrades' => [class]]`), each an `Interfaces\UpgradeInterface` whose `apply()` is idempotent. `Services\DatabaseUpgrade` keeps the applied ones in the `upgrades` table (model `Upgrade`) it creates itself, since `upgrade` runs before `migrate:up`. `Upgrades\MigrationRenameUpgrade` rewrites the migration history after migration classes were renamed in a package, without running any migration. The console command `upgrade` (`Commands\UpgradeCommand`, group `params-console`) applies the pending upgrades and prints `ok` for the recorded ones.
- `yiisoft/yii-console` and `yiisoft/injector` are dependencies of the package.

### Changed

- `Interfaces\SsrRouteProviderInterface` carries `getErrorHandlerInfo(int $statusCode): ?array`, the error handler behind a status code. An implementation outside `blackcube/ssr` adds the method.

## [1.0.2] - 2026-10-28

### Fixed
- JSON-LD `WebSite` carries `name` (label of the GlobalXeo entry, no longer the site name of the host) and `url` (base URL of the host).

## [1.0.1] - 2026-10-27

### Fixed
- JSON-LD `Organization` carries `name` (label of the GlobalXeo entry) and `url` (base URL of the host).

## [1.0.0] - 2026-10-25

Initial release.

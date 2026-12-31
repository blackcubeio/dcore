# dcore — Add-ons and upgrades

## Add-on

A Composer package declared in the params under `'blackcube/dcore' => ['addons' => ['<id>' => <class>]]` (`config/common/params.php:11-18`). The id is the primary key of the registry (string 32); the class implements `Addons\AddonInterface` (`src/Addons/AddonInterface.php:22-38`), three `public static` methods:

| Method | Role |
|---|---|
| `getName(): string` | name shown to the administrator |
| `getPackage(): string` | Composer package name, used to read the installed version |
| `getMigrationsNamespace(): ?string` | namespace of its migrations, `null` without a table of its own |

Declared = available. Active = a row in the `addons` table (`id`, `version`, `dateCreate`, `dateUpdate`; no `active` column), models `Models\Addon` and `Entities\Addon` (`src/Models/BaseAddon.php:27-73`). `Entities\Addon` does not override `query()`: no `publishable()`, no cache (`src/Entities/Addon.php:24-27`).

## `Services\AddonService` (`src/Services/AddonService.php`)

Built by the DI with the `addons` list of the params (`config/common/di.php:33-38`). The registry is read on each call.

| Method | Behaviour |
|---|---|
| `getDeclared(): array` | id => class, as the params carry them (`:52`) |
| `isDeclared(string $id): bool` | declared and the class implements `AddonInterface` (`:60-64`) |
| `getClass(string $id): string` | `InvalidArgumentException('Unknown add-on "<id>".')` when not declared (`:71-77`) |
| `getName(string $id): string` | the add-on name, the id itself for a row that is not declared any more (`:82-89`) |
| `hasRegistry(): bool` | whether the `addons` table exists (`:94-97`) |
| `isActive(string $id): bool` | declared, registry present, row found (`:102-109`) |
| `getActive(): array` | id => class of the rows that are declared (`:116-129`) |
| `getOrphans(): array` | ids of the rows that are not declared any more (`:136-149`) |
| `getInstalledVersion(string $id): ?string` | `Composer\InstalledVersions::getPrettyVersion()`, `null` when the package is not installed (`:154-162`) |
| `hasPendingMigrations(string $id): bool` | new migrations in the add-on namespace (`:167-171`) |
| `activate(string $id): void` | `RuntimeException` when already active or when the `addons` table is missing; plays the new migrations in order, then writes the row with the installed version (`:178-190`) |
| `update(string $id): void` | `RuntimeException` when not active; plays the new migrations, records the installed version (`:195-202`) |
| `deactivate(string $id): void` | checks that every applied migration of the namespace implements `RevertibleMigrationInterface` (`RuntimeException` otherwise, before anything is reverted), reverts them most recent first, deletes the row (`:208-214`, `:273-289`) |
| `forget(string $id): void` | deletes the row, tables untouched (`:219-223`) |

Migrations of an add-on are played by `activate()` / `update()` through a `MigrationService` limited to its namespace (`:291-296`): the namespace is not listed in the application `sourceNamespaces`. A migration failing at activation stops the run: the ones already played stay in the history, no row is written.

## Migration numbering

Class names are `M` + 12 digits; the first digit is the module type: `0` dcore, `1` dboard, `6` application, `8` add-ons (`docs/addons.md`, section "Numbering of the migrations").

## Upgrades

A change of the base that is not a migration. Declared under `'blackcube/dcore' => ['upgrades' => [<class>, …]]`; the class implements `Interfaces\UpgradeInterface`, one method `apply(): void`, idempotent (`src/Interfaces/UpgradeInterface.php:21-27`).

`Services\DatabaseUpgrade` (`src/Services/DatabaseUpgrade.php`), built by the DI with the `upgrades` list (`config/common/di.php:39-44`): history in the `upgrades` table (`name` string 180 primary key = the class, `applyTime` integer), model `Models\Upgrade` (no Entity, no date attributes, no `#[ResetQueryCacheOnWrite]`). The service creates the table itself when it is missing (`checkTable()`, `:113-127`).

| Method | Behaviour |
|---|---|
| `getDeclared(): array` | the declared classes, each once, in declaration order (`:49-52`) |
| `getApplied(): array` | class => timestamp, oldest first (`:59-69`) |
| `getPending(): array` | declared and not applied (`:76-86`) |
| `isApplied(string $class): bool` | (`:88-92`) |
| `apply(string $class): void` | `InvalidArgumentException` when the class is not an `UpgradeInterface`; when not recorded yet: builds it through `Yiisoft\Injector\Injector::make()`, calls `apply()`, records it (`:97-111`) |

`Upgrades\MigrationRenameUpgrade` (abstract, `src/Upgrades/MigrationRenameUpgrade.php:27-70`): `abstract protected getRenames(): array` (old migration class => new one); `apply()` replaces in the migration history only the old names still present and whose new name is absent, oldest first, through `Migrator::updateHistory()`; no migration runs.

Console command `upgrade` (`Commands\UpgradeCommand`, registered in `config/console/params.php:13-19`): prints `No upgrade declared.` for an empty list; for each declared class, `<class>: ok` when recorded, else applies it and prints `<class>: applied` (`src/Commands/UpgradeCommand.php:41-60`). On an existing base after a package update: `composer update`, `php yii.php upgrade`, `php yii.php migrate:up`.

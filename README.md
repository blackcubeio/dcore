# Blackcube dcore

[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)
[![Packagist Version](https://img.shields.io/packagist/v/blackcube/dcore.svg)](https://packagist.org/packages/blackcube/dcore)

dcore is the data layer of Blackcube CMS — models, trees, dynamic properties, SEO, translations. **Dynamic properties are described by JSON Schema and stored in one JSON column of the row: no EAV.** The database is your own: your server, your backups.

It is consumed by four packages on top:

- **[blackcube/dboard](https://github.com/blackcubeio/dboard)** — admin backoffice (content editing, CRUD)
- **[blackcube/ssr](https://github.com/blackcubeio/ssr)** — public front (routing, SEO, handlers)
- **[blackcube/mcp](https://github.com/blackcubeio/mcp)** — MCP server for the admin data layer
- **[blackcube/graphql](https://github.com/blackcubeio/graphql)** — read-only GraphQL API

You do not consume dcore directly. Pick dboard for admin, ssr for front, or both.

## Where dcore sits

```
┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐
│ dboard           │  │ ssr              │  │ graphql          │  │ mcp              │
│ admin panel      │  │ public front     │  │ read-only API    │  │ MCP server       │
└─────────┬────────┘  └─────────┬────────┘  └─────────┬────────┘  └─────────┬────────┘
          └─────────────────────┴──────────┬──────────┴─────────────────────┘
                                           ↓
                                     ┌──────────┐
                                     │  dcore   │  ← data layer
                                     └──────────┘
                                           ↓
                                          DB
```

## Requirements

- PHP 8.2+
- MySQL or MariaDB

## Installation

```bash
composer require blackcube/dcore
```

## Getting started

dcore is not used alone. Start with a starter:

| Framework | Starter |
|---|---|
| Yii3 | [blackcubeio/starter](https://github.com/blackcubeio/starter) |
| Slim | [blackcubeio/slim-starter](https://github.com/blackcubeio/slim-starter) |
| Laravel | [blackcubeio/laravel-starter](https://github.com/blackcubeio/laravel-starter) |

Each starter shows how to wire ssr into its framework, how to write handlers with `#[RoutingHandler]`, and how to consume dcore data.

The same starter exists for [NestJS](https://github.com/blackcubeio/nestjs-starter) and [Rust](https://github.com/blackcubeio/rust-starter), on the ports of dcore listed under [Related packages](#related-packages).

## Why dcore?

**Trees without recursion.** Content, Tag, Menu and LlmMenu are tree-structured via [Hazeltree](https://github.com/blackcubeio/active-record) (`blackcube/active-record`) — one query, no cache.

**Dynamic properties without EAV.** A JSON Schema describes and validates them, one JSON column of the row (`_extras`) stores them, and they are read, written and queried by name via [Elastic](https://github.com/blackcubeio/active-record) (`blackcube/active-record`).

**SEO is built in.** Per-URL metadata (Xeo), global config (GlobalXeo), JSON-LD, sitemap.xml, robots.txt, llms.txt, llms-full.txt and a Markdown version of each content and tag — not bolted on after.

**Multilingual by design.** Translation groups link Contents, and Tags, across languages. Not an afterthought.

## Capabilities per model

| Model | Tree | Dynamic properties | Blocs | Tags | Authors |
|---|---|---|---|---|---|
| `Content` | yes | yes | yes | yes | yes |
| `Tag` | yes | yes | yes | no | yes |
| `Bloc` | no | yes | no | no | no |
| `Menu` | yes | no | no | no | no |
| `LlmMenu` | yes | no | no | no | no |
| `GlobalXeo` | no | yes | no | no | no |

## Models vs Entities

dcore provides two namespaces for each model:

| Namespace | Default scope | Use case |
|---|---|---|
| `Blackcube\Dcore\Models\Content` | none | Admin, backoffice |
| `Blackcube\Dcore\Entities\Content` | `->publishable()` | Frontend, public rendering |

Entities extend Models and override `query()` to automatically filter by publishable status (active + dates + ancestors), except `LlmMenu`, cached without `publishable()`, and `Addon`, which does not override `query()`. Use Models when you need full access, Entities when you render for visitors.

## Architecture

### Models

| Model | Table | Description |
|---|---|---|
| `Content` | `contents` | Editorial content. Tree-structured, typed, multilingual. |
| `Tag` | `tags` | Taxonomy. Tree-structured, typed. |
| `Bloc` | `blocs` | Reusable content brick. Carries dynamic properties. |
| `Menu` | `menus` | Navigation item. Tree-structured, linked to host and language. |
| `LlmMenu` | `llmMenus` | llms.txt navigation entry. Tree-structured (3 levels), references a Content or Tag. |
| `Slug` | `slugs` | URL (host + path). Can be a redirect. |
| `Host` | `hosts` | Domain. `id=1` = wildcard. |
| `Type` | `types` | Content/tag type. Carries SSR handler and allowed schemas. |
| `Language` | `languages` | Available language. String PK. |
| `ElasticSchema` | `elasticSchemas` | JSON Schema for dynamic properties. |
| `Author` | `authors` | Author (schema.org Person). |
| `Xeo` | `xeos` | Per-URL SEO metadata. |
| `GlobalXeo` | `globalXeos` | Global SEO per host + kind. |
| `Sitemap` | `sitemaps` | Per-URL sitemap configuration. |
| `Parameter` | `parameters` | Key-value parameters per domain. |
| `ContentTranslationGroup` | `contentTranslationGroups` | Translation group linking Contents. |
| `TagTranslationGroup` | `tagTranslationGroups` | Translation group linking Tags. |

### Services

| Service | Role |
|---|---|
| `HandlerDescriptorFactory` | CMS element → SSR handler resolution: builds the `HandlerDescriptor` (class, mode, data) of a Content or Tag. CMS routing entry point. |
| `PreviewManager` | Reads preview state (active flag + date simulation) from session. |
| `HazeltreeSlugGenerator` | Automatic slug generation based on tree position. |
| `AddonService` | Registry of the add-ons: declared by their params, active when their row exists. Activation plays their migrations, deactivation reverts them. |
| `DatabaseUpgrade` | Applies the upgrades the modules declare and records them; behind the `upgrade` console command. |

## Add-ons and upgrades

An add-on is a Composer package that declares itself in its params under `'blackcube/dcore' => ['addons' => [id => class]]`; dboard shows it and activates it, dcore plays its migrations and keeps the active ones in the `addons` table. A module declares its database upgrades under `'blackcube/dcore' => ['upgrades' => [class]]`; the `upgrade` command applies the pending ones before `migrate:up`. See [Add-ons and upgrades](docs/addons.md).

## Related packages

| Package | |
|---|---|
| [`@blackcube/dcore`](https://www.npmjs.com/package/@blackcube/dcore) ([GitHub](https://github.com/blackcubeio/nodejs-dcore)) | the port for Node |
| [`blackcube-dcore`](https://crates.io/crates/blackcube-dcore) ([GitHub](https://github.com/blackcubeio/rust-dcore)) | the port for Rust |

## Documentation

Detailed documentation:

- [API overview](docs/index.md)
- [Add-ons and upgrades](docs/addons.md)
- [llm-doc/](llm-doc/index.md) for LLMs

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).

## Author

Philippe Gaultier <philippe@blackcube.io>

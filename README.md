# Blackcube dcore

[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)
[![Packagist Version](https://img.shields.io/packagist/v/blackcube/dcore.svg)](https://packagist.org/packages/blackcube/dcore)

dcore is the data layer of Blackcube CMS — models, trees, dynamic properties, SEO, translations. **JSON Schema + virtual columns, no EAV.** Your data stays yours: your own tables, your server, your backups.

It is consumed by four packages on top:

- **[blackcube/dboard](https://github.com/blackcubeio/dboard)** — admin backoffice (content editing, CRUD)
- **[blackcube/ssr](https://github.com/blackcubeio/ssr)** — public front (routing, SEO, handlers)
- **[blackcube/mcp](https://github.com/blackcubeio/mcp)** — MCP server for the admin data layer
- **[blackcube/graphql](https://github.com/blackcubeio/graphql)** — read-only GraphQL API

You do not consume dcore directly. Pick dboard for admin, ssr for front, or both.

## Where dcore sits

```
┌────────────────────────┐    ┌────────────────────────┐
│ dboard                 │    │ ssr                    │
│ admin backoffice       │    │ public front           │
│ (editing, CRUD)        │    │ (routing, SEO, handlers)│
└──────────┬─────────────┘    └───────────┬────────────┘
           │                              │
           └──────────────┬───────────────┘
                          ↓
                    ┌──────────┐
                    │  dcore   │  ← data layer
                    └──────────┘
                          ↓
                         DB
```

## Requirements

- PHP 8.2+
- Relational DB with JSON support

## Installation

```bash
composer require blackcube/dcore
```

## Getting started

dcore is not used alone. Start with a demo app:

| Framework | Demo repo |
|---|---|
| Yii3 | [blackcube/yii-app](https://github.com/blackcubeio/yii-app) |
| Slim | [blackcube/slim-app](https://github.com/blackcubeio/slim-app) |
| Laravel | [blackcube/laravel-app](https://github.com/blackcubeio/laravel-app) |

Each demo shows how to wire ssr into its framework, how to write handlers with `#[RoutingHandler]`, and how to consume dcore data.

## Why dcore?

| Approach | Problem |
|----------|---------|
| Full-stack CMS | Monolith. You want a page? Take the whole engine. |
| Headless CMS (SaaS) | Vendor lock-in. Your data lives elsewhere. |
| Raw DB access | 15 models, 8 pivots, tree management, JSON schema validation — from scratch? |
| **dcore** | None of the above |

**Trees without recursion.** Content, Tag, Menu and LlmMenu are tree-structured via [Hazeltree](https://github.com/blackcubeio/active-record) (`blackcube/active-record`) — one query, no cache.

**Dynamic properties without EAV.** JSON Schema validation, virtual columns, transparent queries via [Elastic](https://github.com/blackcubeio/active-record) (`blackcube/active-record`).

**SEO is built in.** Per-URL metadata (Xeo), global config (GlobalXeo), sitemap.xml, robots.txt — not bolted on after.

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

## Documentation

Detailed documentation:

- [API overview](docs/index.md)
- [Add-ons and upgrades](docs/addons.md)

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).

## Author

Philippe Gaultier <philippe@blackcube.io>

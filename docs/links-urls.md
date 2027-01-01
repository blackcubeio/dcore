# Links and URLs — Slugs, Link PSR-13, CMS routing

## Slug

A `Slug` represents a URL: a `Host` + a `path`. It can also be a redirect.

### Properties

| Method | Type | Description |
|---|---|---|
| `getId()` | `?int` | |
| `getHostId()` | `int` | FK to Host (default: 1 = wildcard) |
| `getPath()` | `string` | Relative path (e.g. `"blog/my-article"`) |
| `getTargetUrl()` | `?string` | Target URL if redirect |
| `getHttpCode()` | `?int` | HTTP code if redirect (301, 302…) |
| `isActive()` | `bool` | |

### Relations

```php
$slug->getHostQuery()     // associated Host
$slug->getContentQuery()  // Content linked to this URL
$slug->getTagQuery()      // Tag linked to this URL
$slug->getXeoQuery()      // Xeo (SEO) for this URL
$slug->getSitemapQuery()  // Sitemap configuration for this URL
```

### Polymorphism

```php
$slug->getElement(): Content|Tag|null  // returns the linked Content or Tag
```

### Generating a Link

```php
$link = $slug->getLink(): Link
```

- If the slug is a redirect (`targetUrl` + `httpCode` not null) → `Link` pointing to `targetUrl`.
- Otherwise → `Link` with protocol-relative URI template: `//{host}/path`.
- If `hostId > 1`, the `{host}` template is automatically resolved with the Host name.

### Accessing the Link from a Content or Tag

The path goes through the Slug:

```php
$link = $content->getLink();              // ?Link (PSR-13, via LinkTrait)
$link = $tag->getLink();                  // ?Link (PSR-13, via LinkTrait)
```

## Link (PSR-13)

`Link` implements `Psr\Link\EvolvableLinkInterface`. Immutable (each method returns a clone).

### Creation

```php
$link = new Link('canonical', 'https://example.com/page');
$link = new Link('', '//{host}/blog/article');  // URI template
```

### Reading

```php
$link->getHref(): string        // URL; the leading //{host} of a template is removed ('/blog/article')
$link->isTemplated(): bool      // true if contains {xxx}
$link->getRels(): array          // e.g. ['canonical']
$link->getAttributes(): array    // e.g. ['hrefLang' => 'fr']
```

### Mutation (immutable)

```php
$link->withHref('https://...'): static
$link->withTemplate('host', 'example.com'): static  // replaces {host} with value
$link->withRel('canonical'): static
$link->withoutRel('canonical'): static
$link->withAttribute('hrefLang', 'fr'): static
$link->withoutAttribute('hrefLang'): static
```

## Host — Multi-domain

A `Host` represents a domain.

| Method | Type | Description |
|---|---|---|
| `getId()` | `?int` | `1` = wildcard |
| `getName()` | `string` | Domain name (e.g. `"example.com"`) |
| `isActive()` | `bool` | |
| `getSiteName()` | `?string` | Site name (schema.org) |
| `getSiteAlternateName()` | `?string` | Alternate name |
| `getSiteDescription()` | `?string` | Site description |

Resolution: exact match on hostname, then fallback to `id=1`.

## Type and SSR handler

A `Type` associates an SSR handler with a content/tag.

| Method | Type | Description |
|---|---|---|
| `getName()` | `string` | Type name |
| `getHandler()` | `?string` | SSR handler identifier |
| `isContentAllowed()` | `bool` | Allowed for Content |
| `isTagAllowed()` | `bool` | Allowed for Tag |
| `isNoLanguage()` | `bool` | The language of an element of this type is not forced on the request (default `false`) |
| `getElasticSchemasQuery()` | `ActiveQueryInterface` | Allowed bloc schemas |

## Element helper — Route resolution

`Element` is a lightweight unified reference to a CMS element (Content or Tag).

### Factory methods

```php
Element::createFromRoute('dcore-c-42'): ?Element   // from route string
Element::createFromModel($content): Element          // from Content or Tag
Element::createFromSlug($slug): ?Element             // from Slug
```

Route format: `dcore-c-{id}` (Content) or `dcore-t-{id}` (Tag).

### Reading

```php
$element->getType(): string            // 'content' or 'tag'
$element->getId(): int
$element->getModel(): Content|Tag|null // lazy-loaded
$element->getModelQuery(): ?ScopableQuery
$element->toRoute(): string            // e.g. 'dcore-c-42'
```

## SsrRouteProviderInterface

Interface for exposing the SSR routes and their handlers, implemented by `blackcube/ssr`:

```php
interface SsrRouteProviderInterface
{
    public function getAvailableRoutes(): array;
    public function getHandlerInfo(string $route): ?array;
    public function getErrorHandlerInfo(int $statusCode): ?array;
    public function getErrorHandlerInfoByRoute(string $route): ?array;
}
```

## HandlerDescriptorFactory — CMS routing resolution

`HandlerDescriptorFactory` builds the `HandlerDescriptor` of a CMS element. It is a service: it receives the `SsrRouteProviderInterface` in its constructor and its methods are instance methods.

### Resolution by element

```php
$handlerDescriptorFactory->fromElement(Content|Tag $element): ?HandlerDescriptor
```

Resolution by path (host match, active Slug lookup, CMS element, Type handler) happens upstream in the SSR middleware, which then builds the descriptor from the element.

Special routes (`robots.txt`, `sitemap.xml`, `llms.txt`, `llms-full.txt`, `{slug}.md`) and redirects are detected upstream by the SSR middleware, which builds their descriptor with:

```php
$handlerDescriptorFactory->simple(string $class, string $mode, array $expects = [], ?Closure $dataLoader = null): HandlerDescriptor
```

### Resolution by error

```php
$handlerDescriptorFactory->fromError(string $route, string $languageId): ?HandlerDescriptor
```

Looks for the Type that carries handler `$route`, then takes the first active Content (then Tag) of that type in `$languageId`, or in any language when there is none.

### Reading the result

```php
$descriptor->getClass(): string      // handler FQCN
$descriptor->getMode(): string       // 'construct' or 'method'
$descriptor->getMethod(): ?string    // method name if mode is 'method'
$descriptor->getExpects(): array     // types expected by the handler
$descriptor->getData(): array        // lazy-loaded data for injection
```

### Configuration

```php
new HandlerDescriptorFactory(SsrRouteProviderInterface $routeProvider)
```

The route provider returns `?array{class, mode, method, expects}` for a given handler identifier (`getHandlerInfo()`, then `getErrorHandlerInfoByRoute()`). The container autowires the factory once `SsrRouteProviderInterface` is bound, which `blackcube/ssr` does.

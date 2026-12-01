# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What This Is

**emoti/common-resources** is a shared PHP library (`Emoti\CommonResources\`) for the Emoti microservices ecosystem. It serves two purposes:

1. **Shared PHP library** — Events, enums, DTOs, services, and traits consumed by multiple Laravel and no-framework PHP microservices via Composer symlink.
2. **Shared Docker infrastructure** — A central `docker-compose.yml` that runs RabbitMQ, Elasticsearch, and Traefik on a shared Docker network (`common-resources-network`) for local development.

**PHP:** ^8.3 (new code must run on 8.3: no 8.4-only APIs without a `PHP_VERSION_ID` guard) | **Key deps:** `php-amqplib`, `spatie/laravel-data`, `ramsey/uuid`, `aws/aws-sdk-php`

## Source Structure

```
src/
├── Queue/
│   ├── Events/          # Domain events (Product/, Order/, Location/, Cache/, System/)
│   │   └── AbstractEmotiEvent.php
│   ├── Publisher/       # RabbitMQPublisher + PublisherInterface
│   ├── Consumer/        # RabbitMQConsumer + ConsumerInterface
│   ├── Listeners/       # QueueJobMetricsSubscriber (Laravel queue events → queue job metrics)
│   └── Client/          # RabbitMQ connection setup
├── Enums/               # Type-safe constants (Lang, Site, ProductStatus, PromotionType, FeatureFlag, …)
├── DTO/                 # Data Transfer Objects (GeoJsonGeometryDTO, CreateOrderResult)
├── HomePage/            # Home page contract: HomePageType, HomePageSectionType, HomePageSnapshot
│   ├── HomeData/        # agcore home data (HomeData, MarketingCategory)
│   └── Sections/        # Section payloads (ProductCarousel, GiftFinder, TrustStrip, …) and TrustStripIcon
├── Database/            # RDS IAM auth: RdsIamMySqlConnector (apps bind it themselves), token provider — see docs/rds-iam-auth.md
├── Http/                # ServiceHttpClient for calls between services (gifts-cms, gifts-api, agcore), service key header names
├── Services/            # GeoJsonLineHelper, LocationsHelper, PdfService/
│   └── Monitoring/      # ErrorReporter + MetricsReporter abstractions over Sentry, QueueJobMetrics schema
├── Traits/              # SingletonTrait, ArrayableEnumTrait
├── Commands/            # ExternalQueueWork artisan command
└── CommonResourcesServiceProvider.php
```

## Architecture: Events & Message Broker

- **Exchange naming:** `{env}.gifts` (e.g. `local.gifts`, `production.gifts`)
- **External queue naming:** `{env}.{project_name}.external`
- All events extend `AbstractEmotiEvent` and mix in:
  - `ArrayableTrait` — array serialization
  - `DispatchableTrait` — `$event->dispatch(Site::PL)` sends to RabbitMQ
  - `ExtraPropertiesTrait` — dynamic extra properties
- Namespace visibility is enforced via `DaveLiddament\PhpLanguageExtensions\NamespaceVisibility` attributes — event internals are restricted to `Emoti\CommonResources\Queue`.

### Monitoring (Sentry) rule

`Services/Monitoring/SentryErrorReporter` and `SentryMetricsReporter` are the only classes that
may reference `\Sentry\*`. Everything else depends on `ErrorReporterInterface` /
`MetricsReporterInterface`. The queue job metric (`queue.job.processed`, one entry per attempt with
an `outcome` attribute) is emitted by `QueueJobMetrics` for both the Laravel queue and the external
consumer; the schema lives in its docblock, the Laravel outcome semantics in
`Queue/Listeners/QueueJobMetricsSubscriber`. There is no on/off flag in this package: the switch is
Sentry's `enable_metrics` option, enforced by `SentryMetricsReporter`. Consuming services must set
`metric_flush_threshold`, a constant `server_name` and
`'before_send_metric' => [SentryMetricsReporter::class, 'beforeSendMetric']` in their Sentry options.

### Publishing an event (Laravel)

```php
use Emoti\CommonResources\Queue\Events\Product\ProductUpdated;
use Emoti\CommonResources\Enums\Site;

$event = new ProductUpdated(productId: 123);
$event->dispatch(Site::PL);
```

### Consuming events (Laravel)

1. Publish config: `php artisan vendor:publish --provider="Emoti\CommonResources\CommonResourcesServiceProvider"`
2. Implement `EmotiListenerInterface` and register in `config/common-resources.php` under `bindings`.
3. Run: `php artisan common-resources:queue-external-work`

See `docs/message-broker.md` for full usage examples including no-framework apps.

## Local Development Setup

This package is developed via symlink in consuming projects — changes are live immediately.

```bash
# Start shared services (RabbitMQ, Elasticsearch, Traefik)
docker-compose up -d

# Stop services
docker-compose down
```

**To use this package locally in a consuming project:**

1. Place `common-resources/` next to the consuming project directory.
2. Mount in the consuming project's `docker-compose.yml`:
   ```yaml
   volumes:
     - ../common-resources:/var/www/common-resources:rw
   ```
3. Add to consuming project's `composer.json`:
   ```json
   "repositories": [{ "type": "path", "url": "../common-resources", "options": { "symlink": true } }]
   ```
4. `composer require emoti/common-resources:@dev`

## Services Reference

- **RabbitMQ** — `common-resources-rabbitmq-1:5672` | UI: http://localhost:15672 (user: dev, pass: dev)
- **Elasticsearch** — `common-resources-elasticsearch-1:9200` | UI: https://elasticvue.com/
- **Traefik** — UI: http://localhost:8081

## Tests

`composer test` runs the PHPUnit suite and reports the test count. Code quality also relies on PHP strict typing (all files use `declare(strict_types=1)`), interface contracts, and PHPStan with `dave-liddament/phpstan-php-language-extensions`.

## Adding a New Event

1. Create a class in `src/Queue/Events/{Domain}/` extending `AbstractEmotiEvent`.
2. Add the required constructor properties and use the standard traits.
3. Update consuming services' `config/common-resources.php` bindings.

### Do NOT put `$site` in an event constructor

`AbstractEmotiEvent` already carries the site: `dispatch(Site $site)` stamps it via
`setSite()`, `toArray()` writes it at **envelope** level, and `fromArray()` restores it from
there — so a constructor parameter adds a second copy of one fact. It also lands `site`
inside the `data` payload, which is not where consumers should read it from.

Consequence for consumers, and the reason this is easy to get wrong: with no constructor
parameter, `site` is `ExtraPropertiesTrait`'s **protected** property, so a consumer reads
`$event->site()` — not `$event->site`. Both spellings exist across this library today
(`OrderDeleted` and `OrderRestored` are correct; `OrderPaid` and `OrderCancelled` still take
the parameter), so copying an existing event is not a reliable guide. Follow this section.

Same rule for `eventId` and `sendAt`: the traits own them, `dispatch()` sets them. In a test
that does not call `dispatch()`, call `setSite()` / `setEventId()` / `setSendAt()` by hand
before `toArray()` — otherwise `toArray()` throws on the uninitialized `sendAt`.

## December code freeze

In November and December, production gets only the changes that must go live.
The team agrees on the exact freeze dates each year. Full rules:
https://emotigroup.atlassian.net/wiki/spaces/NNN/pages/1436909569

The freeze is on when agcore has a `next` branch
(`git ls-remote --heads git@ssh-gitlab.emoti.dev:emoti/gifts/agcore.git next`).
When it is on:

- New tags of this repo are allowed.
- Consumer repos bump the version only on their `next` branch, unless the
  bump must go to production. Ask the user.

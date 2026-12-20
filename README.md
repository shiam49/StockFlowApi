# StockFlow

StockFlow is a REST API for order and inventory management, built with modern PHP.

The focus is on clean, testable and reusable code that follows the SOLID
principles. Business rules don't depend on the framework, the ORM or
the database, so each part can be tested on its own and replaced later
without rewriting the rest.

## Tech stack
- PHP 8.4, Slim 4, PHP-DI
- MySQL 8.4, Doctrine ORM, Redis
- Monolog
- PHPUnit, PHPStan, PHP-CS-Fixer
- Docker Compose, GitHub Actions

## Quick start

**Requirements:** Docker with Docker Compose and `make` (optional). Every command runs in Docker 
and `make` lists them all and each one is a short Docker Compose command in the `Makefile`.

```bash
cp .env.example .env
# Set JWT_SECRET in .env, e.g. to the output of: openssl rand -base64 32
make setup        # build and start the containers, install, migrate
curl localhost:8080/v1/health
```

The API is available at [http://localhost:8080](http://localhost:8080/v1/health). You can change the port using `APP_PORT` in `.env`.

Run the following command to create an admin account. You will be prompted to enter a password:

```bash
make create-admin EMAIL=admin@example.com
```

## Architecture

The code is split into these layers:

| Layer          | Responsibility                                      |
| -------------- | --------------------------------------------------- |
| Domain         | Business rules, entities and value objects          |
| Application    | Use cases, DTOs and repository contracts            |
| Infrastructure | Doctrine, MySQL, Redis, logging, external adapters  |
| Http           | REST API (Slim): routes, actions, middleware        |
| Console        | CLI commands                                        |

- **Domain** depends on nothing: no framework, no ORM, no database.
- **Application** Depends only on Domain. It contains the use cases 
(such as `CreateProduct`) and defines interfaces (such as `ProductRepositoryInterface`) 
that Infrastructure implements. Each use case that changes data runs in a single database transaction.
- **Infrastructure:** Implements the interfaces defined by Application and
  connects the app to MySQL, Redis, and other external services.
  If we need to change the database, ORM, cache, or another external service
  in the future, only this layer (and its configuration) needs to change.
  The other layers remain unchanged.
- **Http / Console**: the entry points (Slim actions, CLI commands). They
  turn a request into a use-case call and the result into a response.

Domain and Application do not depend on Slim, Doctrine ORM, MySQL, or
Redis. `config/definitions.php` connects each interface to its implementation.

In the future, if we replace Slim with another framework, such as Laravel
or Symfony, the Domain and Application layers will remain unchanged,
along with their unit tests.

## Highlights

- **Security:**
  - Passwords are stored as Argon2id hashes, never as plain text.
  - Login gives the client a short-lived access token (a JWT, valid for
    15 minutes) and a refresh token to get new access tokens. Logout
    revokes the refresh token.
  - Refresh tokens are stored only as hashes and work only once. If an
    old one is used again, it was probably stolen, so the API ends that
    whole login.
  - Each route checks the caller's role (customer or admin), and the use
    cases check ownership. Customers can only see and change their own
    orders. Another customer's order returns 404, so its existence isn't
    revealed (protection against IDOR).
  - Login gives the same error and takes the same time whether the email
    exists or not (a dummy hash is checked). Registration does say when
    an email is taken, but it is rate limited.
  - Login, registration and token refresh are rate limited per IP
    address, which makes guessing passwords very slow.
  - All database queries use parameters (Doctrine), so SQL injection
    isn't possible.
  - Error responses never show stack traces or SQL when debug mode is off.
  - Secrets come from environment variables; the app refuses to start
    with a JWT secret shorter than 32 bytes.

- **Tested at every layer:** about 456 test methods.
  - **Unit tests** check the business rules and use cases with small in-memory
    repositories instead of a database, so they run very quckly.
  - **Integration tests** run against a real MySQL and Redis. They use their
    own test databases (`stockflow_test` in MySQL, database 1 in Redis),
    so they never touch real data.
  - Every endpoint is tested through HTTP.
  - The test database is built from the migrations, so the migrations are
    tested too.
  - Each database test runs in a transaction that is rolled back
    afterwards, so tests never see each other's data.
- **Performance and scalability:**
  - The API keeps no login sessions on the server (the JWT says who the
    caller is), so we can run several API containers behind a load
    balancer.
  - Lists use cursor pagination and indexes that match their filters, so
    later pages stay as fast as the first one even with large dataset.
  - Product data is cached in Redis to reduce database queries.
- **Preventing overselling:** when a customer places an order, the API locks the
  stock rows of the ordered products in the database
  (`SELECT ... FOR UPDATE`). This prevents two customers from buying the same last item. Stock rows are always locked by product ID to prevent deadlocks. Everything runs in one transaction: either all items are reserved, or none are.
- **Safe retries:** if the connection drops while creating an order, the client can send the same request again with the same
  `Idempotency-Key`. The API recognises the key and returns the existing order instead of creating a new one. So there is no dublicate order.
- **Order lifecycle:** an order goes through fixed steps: draft → placed → paid → shipped. It can be cancelled at any step before it is shipped. The allowed moves are defined in the `OrderStatus` enum and checked by the `Order` entity, not in the HTTP code. Any other move, such as shipping an order that isn't paid, is refused with 409 Conflict.
- **Clear errors:** every error comes back in the same JSON format (RFC 9457
  Problem Details), with a status code and a message the client can show.
  Internal details such as stack traces or SQL never reach the client.

## Project structure

Domain and Application code is grouped by business module, so everything
about one module lives together.

```
src/
├── Domain/           business rules, grouped by module
│   ├── Category/     Category, CategoryId
│   ├── Customer/     Customer, CustomerId, Email
│   ├── Inventory/    StockItem (stock of one product), StockMovement (history)
│   ├── Order/        Order, OrderLine (price copied when added), OrderStatus
│   ├── Product/      Product, ProductId, Sku
│   ├── Shared/       Money, EntityId (base class of all ID classes)
│   └── User/         User, UserId, Role, Password (rules for new passwords), RefreshToken
├── Application/      use cases and repository interfaces, grouped by module (Audit/: audit log, Queue/: background jobs, RateLimit/)
├── Infrastructure/   database, cache, logging
│   ├── Doctrine/     repositories, audit log, transactions, health check, cache invalidation, demo data (Seed/)
│   │   └── Mapping/  Doctrine XML mapping, one file per entity or value object
│   ├── Redis/        cache, health check, job queue, rate limiter
│   └── Security/     password hashing (Argon2id), access tokens (JWT): issue and verify
├── Http/Api/         REST API
│   ├── Action/       one class per endpoint
│   ├── Request/      request DTOs: read and validate the input
│   ├── Response/     JSON responses
│   ├── Validation/   field errors (422)
│   ├── Pagination/   opaque cursors
│   ├── Error/        RFC 9457 problem details
│   └── Middleware/   JSON checks, request logging, authentication, roles, rate limits
└── Console/          CLI commands (users:create-admin, jobs:work, db:seed)
config/
├── migrations.php    Doctrine Migrations settings
└── routes.php        all routes, grouped by API version (/v1)
migrations/           database migrations, one per table change
bin/
└── console           command-line entry point (migrations, admin, worker)
tests/
├── Unit/             fast tests, no database (use cases with in-memory repositories)
└── Integration/      tests against MySQL (test database)
docker/
└── mysql/init/       creates the test database on first start
docs/
├── openapi.yaml      API contract (OpenAPI 3.1)
```

The API is versioned in the URL (`/v1/...`), so clients keep working when a
breaking change comes. The code is not split into version folders up front:
if a v2 is ever needed, only the endpoints that change get new actions, and
the `/v2` route group in `config/routes.php` points to them.

## API

An overview of the StockFlow API, including available endpoints, request formats, access permissions, 
and rate limits. See [`openapi.yaml`](openapi.yaml) for the full API specification.

To view it in Swagger UI at http://localhost:8081, run:

```bash
make swagger-ui
```

### Endpoints

All endpoints are under `/v1`, take and return JSON, and identify resources
by UUID v7. Who may call which endpoint is described in [Access](#access).


`OpenApiSpecTest` checks that the OpenAPI spec matches the actual API:
- Every route in `config/routes.php` is documented, and no extra routes are listed.
- All `$ref` references point to existing definitions.
- The access token requirements are correct for each endpoint.


| Method | Path                                  | Description                                   |
| ------ | ------------------------------------- | --------------------------------------------- |
| GET    | `/v1/health`                          | Health check: database and Redis              |
| POST   | `/v1/register`                        | Sign up: creates a customer and its user      |
| POST   | `/v1/login`                           | Log in: returns an access and a refresh token |
| POST   | `/v1/token/refresh`                   | New tokens for a refresh token (used once)    |
| POST   | `/v1/logout`                          | Revoke the refresh tokens of that login       |
| POST   | `/v1/categories`                      | Create a category                             |
| POST   | `/v1/customers`                       | Create a customer (name, unique email)        |
| POST   | `/v1/products`                        | Create a product                              |
| GET    | `/v1/products`                        | List products (filters, cursor pagination)    |
| GET    | `/v1/products/{id}`                   | Get one product                               |
| PATCH  | `/v1/products/{id}`                   | Change name, price and/or category            |
| DELETE | `/v1/products/{id}`                   | Deactivate a product (soft delete, 204)       |
| POST   | `/v1/products/{id}/activate`          | Bring a deactivated product back              |
| GET    | `/v1/products/{id}/stock`             | Stock: on hand, reserved, available           |
| POST   | `/v1/products/{id}/stock-movements`   | Add or remove stock, with a reason            |
| GET    | `/v1/orders`                          | List orders (filters, cursor pagination)      |
| POST   | `/v1/orders`                          | Create a draft order with its lines           |
| GET    | `/v1/orders/{id}`                     | One order with its lines                      |
| POST   | `/v1/orders/{id}/place`               | Place a draft order and reserve its stock     |
| POST   | `/v1/orders/{id}/pay`                 | Mark a placed order as paid                   |
| POST   | `/v1/orders/{id}/ship`                | Ship a paid order; its units leave the stock  |
| POST   | `/v1/orders/{id}/cancel`              | Cancel an order and release its stock         ||


### Access

Protected endpoints need an access token from `POST /v1/login` in the
header `Authorization: Bearer <accessToken>`.

| Who                         | Endpoints                                                                 |
|-----------------------------|---------------------------------------------------------------------------|
| Anyone                      | health, register, login, token refresh, logout, `GET` products            |
| Logged in (customer, admin) | orders: list, read, create, place, cancel                                 |
| Admins only                 | categories, customers, product changes, stock, pay and ship orders        |

- **401** when the token is missing, malformed, forged or expired (with
  `WWW-Authenticate: Bearer`); **403** when a customer calls an admin endpoint.
- Two middlewares in `config/routes.php` do the checks before any action
  runs: `AuthenticationMiddleware` verifies the token (signature, issuer,
  expiry) and `RequireRoleMiddleware` checks the role.
- The role is read from the token, without a database query. A role change
  takes effect when the user gets a new access token (within 15 minutes).
- Admins are created on the command line, never through the API. The
  command asks for the password twice without showing it:

  ```bash
  docker compose run --rm app php bin/console users:create-admin admin@example.com
  ```

### Rate limiting

Login, registration and token refresh are limited per client IP. This
slows down password guessing and stops scripts from creating accounts in
a loop.

| Endpoint                 | Requests per IP per minute | Setting (`.env`)           |
|--------------------------|----------------------------|----------------------------|
| `POST /v1/login`         | 10                         | `RATE_LIMIT_LOGIN`         |
| `POST /v1/register`      | 5                          | `RATE_LIMIT_REGISTER`      |
| `POST /v1/token/refresh` | 30                         | `RATE_LIMIT_TOKEN_REFRESH` |

- **Too many requests:** Returns 429 Too Many Requests with a Retry-After header showing how many seconds to wait. The action is not executed. Failed login attempts also count.
- **Redis fixed-window counter:** Redis keeps a separate counter for each endpoint and IP address. Each request increases the counter using the atomic INCR command. The first request starts a 60-second window using EXPIRE. When the window expires, the counter starts again at zero.
- **Window limitation:** A client can make more requests around the boundary between two windows (up to nearly twice the limit). This is acceptable for basic protection against password guessing.
- **If Redis is down:** Requests are allowed and a warning is logged. A Redis outage must not
block everyone from logging in.
- **Behind a load balancer:** The client IP is taken from `REMOTE_ADDR` This works with the included
nginx setup. Behind a load balancer, all requests would appear to come 
from the balancer's IP. so every client would share one limit. 
In that case the real IP has to be read from a header (such as `X-Forwarded-For`) 
that only the trusted proxy may set. When using a load balancer, add the following three 
lines to the `server` block in `docker/nginx/default.conf`:

```nginx
set_real_ip_from  10.0.0.0/16;     # the load balancer's network (example)
real_ip_header    X-Forwarded-For;
real_ip_recursive on;
```

- Only requests from the trusted network may set the client IP; a fake
  `X-Forwarded-For` from anyone else is ignored.
- nginx then passes the real client IP to PHP as `REMOTE_ADDR`, so the
  PHP code doesn't change.
- Replace `10.0.0.0/16` with the real network of your load balancer.

## Caching

MySQL is the source of truth; Redis only speeds up reads.

- `GET /v1/products/{id}` is cached in Redis for up to 5  minutes, as plain
  data (`ProductViewDto`), never as a Doctrine entity. Lists are not cached.
- When a product changes (PATCH, DELETE, activate), a Doctrine listener
  deletes its cache entry, so the next read loads the new data from MySQL.
- Small gap: Doctrine has no "after commit" event, so the entry is deleted
  just *before* the commit. A read in that exact moment can cache the old
  data again. The 5-minute expiry makes sure it doesn't stay wrong for long.
- If Redis is unreachable, every cache call is logged as a warning and
  treated as a miss, so requests are served from MySQL.
- Keys look like `stockflow:product:<id>` (prefix from `REDIS_PREFIX`).
  Tests use Redis database 1 (`REDIS_DATABASE`), so they never touch the
  dev cache.

## Database indexes

Indexes follow the queries the API really runs. Every list query filters by
exact values, sorts by ID and pages with `id > ?` (products) or `id < ?`
(orders). InnoDB adds the primary key to every index, so an index on
`(category_id, active)` is really `(category_id, active, id)`: MySQL jumps to
the matching rows, already sorted by ID, and stops after one page. No full
scan, no sort.

| Query                                              | Index used                                      |
|----------------------------------------------------|-------------------------------------------------|
| `GET /v1/products` (no filter)                     | primary key                                     |
| `GET /v1/products?categoryId=…`                    | foreign key index on `category_id` (Doctrine's) |
| `GET /v1/products?categoryId=…&active=…`           | `idx_products_category_active`                  |
| `GET /v1/products?active=…`                        | `idx_products_active`                           |
| `GET /v1/orders` (admin, no filter)                | primary key                                     |
| `GET /v1/orders` (customer, or admin `?customerId=…`) | foreign key index on `customer_id` (Doctrine's) |
| `GET /v1/orders?status=…` (with a customer)        | `idx_orders_customer_status`                    |
| `GET /v1/orders?status=…` (admin, all customers)   | `idx_orders_status`                             |

Lookups by unique value (SKU, email, refresh token hash) use their unique
indexes; an order's lines use the foreign key index on `order_lines.order_id`;
an audit history uses `idx_audit_log_subject`.

Doctrine keeps a single-column index for each foreign key, even next to a
composite index that starts with the same column. Here they are useful: the
"category only" and "customer only" lists need exactly that index.

On a nearly empty table MySQL may still choose a full scan, because that is
cheaper there; the plan is only meaningful with realistic data.

## Tests and quality check

| Suite       | Number | What it covers                                                                 | Needs          |
| ----------- | ------ | ------------------------------------------------------------------------------ | -------------- |
| Unit        | 261   | Domain rules, use cases with in-memory repositories, actions, middleware, error handling | nothing |
| Integration | 195   | Repositories and migrations, every endpoint through the full app, console commands, Redis cache, queue and rate limiter, the OpenAPI spec against the routes | MySQL, Redis |


- **Test database:** the integration tests use their own database
  (`DB_TEST_NAME`). Its schema is rebuilt from the migrations once per run,
  so the migrations are tested too, and every test runs in a transaction
  that is rolled back.
- **Static analysis:** PHPStan at level `max`; code style: PHP-CS-Fixer
  with PER-CS.
- **CI:** GitHub Actions runs `composer validate --strict` and
  `composer quality` on every push to `main` and every pull request, with
  MySQL 8.4 and Redis 8.2 as services.

```bash
make test             # run all tests
make test-unit        # run unit tests only (no MySQL or Redis needed)
make test-integration # run integration tests only
make phpstan          # static analysis (PHPStan)
make cs               # code style check (make cs-fix fixes it)
make quality          # code style, PHPStan and all tests, as in CI
```

**Other available commands:** `make up`, `make down`, `make logs`, `make shell`
(a shell in the app container), `make migrate`.
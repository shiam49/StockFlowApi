<?php

declare(strict_types=1);

use Doctrine\Common\EventManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\EntityManager\ExistingEntityManager;
use Doctrine\Migrations\Configuration\Migration\PhpFile;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Makamay\StockFlow\Application\Cache\CacheInterface;
use Makamay\StockFlow\Application\Category\CategoryRepositoryInterface;
use Makamay\StockFlow\Application\Customer\CustomerRepositoryInterface;
use Makamay\StockFlow\Application\Inventory\StockItemRepositoryInterface;
use Makamay\StockFlow\Application\Inventory\StockMovementRepositoryInterface;
use Makamay\StockFlow\Application\Order\IdempotencyKeyRepositoryInterface;
use Makamay\StockFlow\Application\Order\OrderRepositoryInterface;
use Makamay\StockFlow\Application\Product\CachedProductReader;
use Makamay\StockFlow\Application\Product\ProductReader;
use Makamay\StockFlow\Application\Product\ProductReaderInterface;
use Makamay\StockFlow\Application\Product\ProductRepositoryInterface;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Application\User\AccessTokenIssuerInterface;
use Makamay\StockFlow\Application\User\AccessTokenVerifierInterface;
use Makamay\StockFlow\Application\User\PasswordHasherInterface;
use Makamay\StockFlow\Application\User\RefreshTokenIssuer;
use Makamay\StockFlow\Application\User\RefreshTokenRepositoryInterface;
use Makamay\StockFlow\Application\User\UserRepositoryInterface;
use Makamay\StockFlow\Http\Api\Action\HealthAction;
use Makamay\StockFlow\Http\Api\Middleware\RateLimitMiddleware;
use Makamay\StockFlow\Http\Api\Response\JsonResponseWriter;
use Makamay\StockFlow\Infrastructure\Doctrine\CategoryRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\CustomerRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\DatabaseHealthCheck;
use Makamay\StockFlow\Infrastructure\Doctrine\DoctrineTransactionManager;
use Makamay\StockFlow\Infrastructure\Doctrine\IdempotencyKeyRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\OrderRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\ProductCacheInvalidator;
use Makamay\StockFlow\Infrastructure\Doctrine\ProductRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\RefreshTokenRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\StockItemRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\StockMovementRepository;
use Makamay\StockFlow\Infrastructure\Doctrine\UserRepository;
use Makamay\StockFlow\Infrastructure\Redis\RedisCache;
use Makamay\StockFlow\Infrastructure\Redis\RedisHealthCheck;
use Makamay\StockFlow\Infrastructure\Redis\RedisRateLimiter;
use Makamay\StockFlow\Infrastructure\Security\Argon2idPasswordHasher;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenIssuer;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenVerifier;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\UidProcessor;
use Predis\Client;
use Predis\ClientInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\get;

/**
 * Container definitions for PHP-DI.
 *
 * Classes with type-hinted constructors are autowired, so they need no entry.
 * Only list what the container cannot work out on its own: settings,
 * interface-to-class bindings and factories for third-party services.
 */

return [
    'settings' => require __DIR__ . '/settings.php',

    // Adds the same random ID ("uid") to every log record. PHP-FPM builds the
    // container once per request, so the ID identifies one request.
    // RequestLoggingMiddleware returns it to the client as X-Request-Id.
    UidProcessor::class => static fn(): UidProcessor => new UidProcessor(16),

    // The application logger. Code depends on the PSR-3 LoggerInterface,
    // so Monolog could be swapped without touching it.
    LoggerInterface::class => static function (ContainerInterface $container, UidProcessor $uidProcessor): LoggerInterface {
        /** @var array{logger: array{name: string, stream: string, level: Level}} $settings */
        $settings = $container->get('settings');

        $handler = new StreamHandler($settings['logger']['stream'], $settings['logger']['level']);
        $handler->setFormatter(new LineFormatter(ignoreEmptyContextAndExtra: true, includeStacktraces: true));

        return new Logger($settings['logger']['name'], [$handler], [$uidProcessor]);
    },

    // Doctrine's EntityManager. Entities are mapped with XML files in
    // src/Infrastructure/Doctrine/Mapping, so Domain classes stay plain PHP.
    // Creating it opens no database connection; Doctrine connects on first use.
    EntityManagerInterface::class => static function (ContainerInterface $container, ProductCacheInvalidator $productCacheInvalidator): EntityManagerInterface {
        /** @var array{app: array{debug: bool}, db: array{host: string, port: int, name: string, user: string, password: string}} $settings */
        $settings = $container->get('settings');

        // In debug mode Doctrine caches the mapping only in memory,
        // so changes to the XML files apply immediately.
        $config = ORMSetup::createXMLMetadataConfig(
            [dirname(__DIR__) . '/src/Infrastructure/Doctrine/Mapping'],
            $settings['app']['debug'],
        );
        // Lazy loading uses PHP 8.4 native lazy objects instead of generated proxy classes.
        $config->enableNativeLazyObjects(true);

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'host' => $settings['db']['host'],
            'port' => $settings['db']['port'],
            'dbname' => $settings['db']['name'],
            'user' => $settings['db']['user'],
            'password' => $settings['db']['password'],
            'charset' => 'utf8mb4',
        ], $config);

        // Deletes a product's cache entry when a flush changes the product.
        $eventManager = new EventManager();
        $eventManager->addEventListener([Events::postUpdate, Events::postFlush], $productCacheInvalidator);

        return new EntityManager($connection, $config, $eventManager);
    },

    // Doctrine Migrations, used by the migrations:* commands in bin/console.
    // It compares the XML mapping with the database for migrations:diff.
    DependencyFactory::class => static function (EntityManagerInterface $entityManager): DependencyFactory {
        return DependencyFactory::fromEntityManager(
            new PhpFile(__DIR__ . '/migrations.php'),
            new ExistingEntityManager($entityManager),
        );
    },

    // The database connection Doctrine uses, for code that runs plain SQL.
    Connection::class => static fn(EntityManagerInterface $entityManager): Connection => $entityManager->getConnection(),

    // The Redis client (Predis). It connects on the first command, not here.
    // Short timeouts: an unreachable Redis server costs at most half a
    // second per call instead of Predis's default of five.
    ClientInterface::class => static function (ContainerInterface $container): ClientInterface {
        /** @var array{redis: array{host: string, port: int, database: int, prefix: string}} $settings */
        $settings = $container->get('settings');

        return new Client(
            [
                'scheme' => 'tcp',
                'host' => $settings['redis']['host'],
                'port' => $settings['redis']['port'],
                'database' => $settings['redis']['database'],
                'timeout' => 0.5,
                'read_write_timeout' => 0.5,
            ],
            // Predis adds the prefix to every key, e.g. "stockflow:product:<id>".
            ['prefix' => $settings['redis']['prefix']],
        );
    },

    // GET /v1/health runs these checks; the keys are the names in the response.
    // The API can't work without the database (required); without Redis it
    // only loses the cache (optional: reported, but the status stays 200).
    HealthAction::class => static fn(JsonResponseWriter $json, DatabaseHealthCheck $database, RedisHealthCheck $redis): HealthAction => new HealthAction(
        $json,
        ['database' => $database],
        ['redis' => $redis],
    ),

    // Use cases depend on the interface; Doctrine provides the implementation.
    TransactionManager::class => get(DoctrineTransactionManager::class),
    CategoryRepositoryInterface::class => get(CategoryRepository::class),
    ProductRepositoryInterface::class => get(ProductRepository::class),
    StockItemRepositoryInterface::class => get(StockItemRepository::class),
    StockMovementRepositoryInterface::class => get(StockMovementRepository::class),
    CustomerRepositoryInterface::class => get(CustomerRepository::class),
    OrderRepositoryInterface::class => get(OrderRepository::class),
    IdempotencyKeyRepositoryInterface::class => get(IdempotencyKeyRepository::class),
    UserRepositoryInterface::class => get(UserRepository::class),
    RefreshTokenRepositoryInterface::class => get(RefreshTokenRepository::class),

    // Passwords are hashed with Argon2id.
    PasswordHasherInterface::class => get(Argon2idPasswordHasher::class),

    // lcobucci/jwt setup: HS256 with JWT_SECRET, which both signs and verifies tokens.
    Configuration::class => static function (ContainerInterface $container): Configuration {
        /** @var array{jwt: array{secret: non-empty-string}} $settings */
        $settings = $container->get('settings');

        return Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($settings['jwt']['secret']));
    },

    // Access tokens are JWTs, valid for JWT_TTL_SECONDS.
    AccessTokenIssuerInterface::class => static function (ContainerInterface $container, Configuration $jwt): AccessTokenIssuerInterface {
        /** @var array{jwt: array{ttl_seconds: positive-int}} $settings */
        $settings = $container->get('settings');

        return new JwtAccessTokenIssuer($jwt, $settings['jwt']['ttl_seconds']);
    },
    AccessTokenVerifierInterface::class => get(JwtAccessTokenVerifier::class),

    // New refresh tokens are valid for REFRESH_TOKEN_TTL_SECONDS.
    RefreshTokenIssuer::class => static function (ContainerInterface $container, RefreshTokenRepositoryInterface $refreshTokens): RefreshTokenIssuer {
        /** @var array{refresh_tokens: array{ttl_seconds: positive-int}} $settings */
        $settings = $container->get('settings');

        return new RefreshTokenIssuer($refreshTokens, $settings['refresh_tokens']['ttl_seconds']);
    },

    // Rate limits are counted in Redis.
    RateLimiterInterface::class => get(RedisRateLimiter::class),

    // One rate limit middleware per limited route, used by name in
    // config/routes.php: requests per client IP per minute, from the settings.
    'rate_limit.login' => static function (ContainerInterface $container, RateLimiterInterface $limiter): RateLimitMiddleware {
        /** @var array{rate_limits: array{window_seconds: int, login: int}} $settings */
        $settings = $container->get('settings');

        return new RateLimitMiddleware($limiter, 'login', $settings['rate_limits']['login'], $settings['rate_limits']['window_seconds']);
    },

    'rate_limit.register' => static function (ContainerInterface $container, RateLimiterInterface $limiter): RateLimitMiddleware {
        /** @var array{rate_limits: array{window_seconds: int, register: int}} $settings */
        $settings = $container->get('settings');

        return new RateLimitMiddleware($limiter, 'register', $settings['rate_limits']['register'], $settings['rate_limits']['window_seconds']);
    },

    'rate_limit.token_refresh' => static function (ContainerInterface $container, RateLimiterInterface $limiter): RateLimitMiddleware {
        /** @var array{rate_limits: array{window_seconds: int, token_refresh: int}} $settings */
        $settings = $container->get('settings');

        return new RateLimitMiddleware($limiter, 'token_refresh', $settings['rate_limits']['token_refresh'], $settings['rate_limits']['window_seconds']);
    },

    // The cache is stored in Redis.
    CacheInterface::class => get(RedisCache::class),

    // Product reads (GET /v1/products/{id}) go through the cache; on a miss
    // the decorated ProductReader loads the product from the database.
    ProductReaderInterface::class => static fn(ProductReader $reader, CacheInterface $cache): ProductReaderInterface => new CachedProductReader($reader, $cache),
];

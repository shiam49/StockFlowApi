<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration;

use Doctrine\Migrations\DependencyFactory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\XmlDriver;
use Makamay\StockFlow\Application\Cache\CacheInterface;
use Makamay\StockFlow\Application\Product\CachedProductReader;
use Makamay\StockFlow\Application\Product\ProductReaderInterface;
use Makamay\StockFlow\Application\RateLimit\RateLimiterInterface;
use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Application\User\AccessTokenIssuerInterface;
use Makamay\StockFlow\Application\User\AccessTokenVerifierInterface;
use Makamay\StockFlow\Application\User\PasswordHasherInterface;
use Makamay\StockFlow\Http\Api\Middleware\RateLimitMiddleware;
use Makamay\StockFlow\Infrastructure\Doctrine\DoctrineTransactionManager;
use Makamay\StockFlow\Infrastructure\Redis\RedisCache;
use Makamay\StockFlow\Infrastructure\Redis\RedisRateLimiter;
use Makamay\StockFlow\Infrastructure\Security\Argon2idPasswordHasher;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenIssuer;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenVerifier;
use Monolog\Level;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Checks that config/bootstrap.php builds a working container.
 * The environment values come from phpunit.xml.dist.
 */
final class ContainerTest extends TestCase
{
    #[Test]
    public function bootstrap_returns_a_psr_container(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';

        self::assertInstanceOf(ContainerInterface::class, $container);
    }

    #[Test]
    public function settings_are_read_from_the_environment_with_the_right_types(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        $testDatabaseName = self::env('DB_TEST_NAME');
        $databaseHost = self::env('DB_HOST');
        $redisHost = self::env('REDIS_HOST');

        self::assertSame([
            'app' => [
                'env' => 'test',
                'debug' => true,
            ],
            'db' => [
                'host' => $databaseHost,
                'port' => 3306,
                'name' => $testDatabaseName,
                'user' => 'stockflow',
                'password' => 'secret',
            ],
            'redis' => [
                'host' => $redisHost,
                'port' => 6379,
                'database' => 1,
                'prefix' => self::env('REDIS_PREFIX'),
            ],
            'jwt' => [
                'secret' => 'test-only-secret-at-least-32-bytes-long',
                'ttl_seconds' => (int) self::env('JWT_TTL_SECONDS'),
            ],
            'refresh_tokens' => [
                'ttl_seconds' => (int) self::env('REFRESH_TOKEN_TTL_SECONDS'),
            ],
            'rate_limits' => [
                'window_seconds' => 60,
                'login' => 1000,
                'register' => 1000,
                'token_refresh' => 1000,
            ],
            'logger' => [
                'name' => 'stockflow',
                'stream' => 'php://memory',
                'level' => Level::Debug,
            ],
        ], $container->get('settings'));
    }

    #[Test]
    public function container_provides_a_psr_logger(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(LoggerInterface::class, $container->get(LoggerInterface::class));
    }

    #[Test]
    public function container_provides_a_doctrine_entity_manager_using_xml_mapping(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        $entityManager = $container->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        $configuration = $entityManager->getConfiguration();
        self::assertInstanceOf(XmlDriver::class, $configuration->getMetadataDriverImpl());
        self::assertTrue($configuration->isNativeLazyObjectsEnabled());

        // Connection settings come from the db settings; no connection is opened here.
        $params = $entityManager->getConnection()->getParams();
        $testDatabaseName = $_ENV['DB_TEST_NAME'] ?? $_SERVER['DB_TEST_NAME'] ?? null;
        self::assertSame('mysql', $params['host'] ?? null);
        self::assertSame(3306, $params['port'] ?? null);
        self::assertSame($testDatabaseName, $params['dbname'] ?? null);
        self::assertSame('stockflow', $params['user'] ?? null);
    }

    #[Test]
    public function container_provides_doctrine_migrations_reading_the_migrations_folder(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        $dependencyFactory = $container->get(DependencyFactory::class);
        self::assertInstanceOf(DependencyFactory::class, $dependencyFactory);

        self::assertSame(
            ['Makamay\\StockFlow\\Migrations' => dirname(__DIR__, 2) . '/migrations'],
            $dependencyFactory->getConfiguration()->getMigrationDirectories(),
        );
    }

    #[Test]
    public function container_provides_the_doctrine_transaction_manager(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(DoctrineTransactionManager::class, $container->get(TransactionManager::class));
    }

    #[Test]
    public function container_provides_the_jwt_access_token_verifier(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(JwtAccessTokenVerifier::class, $container->get(AccessTokenVerifierInterface::class));
    }

    #[Test]
    public function container_provides_the_jwt_access_token_issuer(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(JwtAccessTokenIssuer::class, $container->get(AccessTokenIssuerInterface::class));
    }

    #[Test]
    public function container_provides_the_redis_cache(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(RedisCache::class, $container->get(CacheInterface::class));
    }

    #[Test]
    public function container_provides_the_cached_product_reader(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(CachedProductReader::class, $container->get(ProductReaderInterface::class));
    }

    #[Test]
    public function container_provides_the_argon2id_password_hasher(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(Argon2idPasswordHasher::class, $container->get(PasswordHasherInterface::class));
    }

    #[Test]
    public function container_provides_the_redis_rate_limiter_and_the_route_middlewares(): void
    {
        $container = require dirname(__DIR__, 2) . '/config/bootstrap.php';
        self::assertInstanceOf(ContainerInterface::class, $container);

        self::assertInstanceOf(RedisRateLimiter::class, $container->get(RateLimiterInterface::class));
        self::assertInstanceOf(RateLimitMiddleware::class, $container->get('rate_limit.login'));
        self::assertInstanceOf(RateLimitMiddleware::class, $container->get('rate_limit.register'));
        self::assertInstanceOf(RateLimitMiddleware::class, $container->get('rate_limit.token_refresh'));
    }

    /**
     * Reads an environment variable the way config/settings.php does.
     */
    private static function env(string $name): string
    {
        $value = $_ENV[$name] ?? $_SERVER[$name] ?? null;
        self::assertIsString($value, sprintf('Environment variable "%s" is not set.', $name));

        return $value;
    }
}

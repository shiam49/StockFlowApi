<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Infrastructure\Security;

use DateTimeImmutable;
use Lcobucci\JWT\Builder;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Makamay\StockFlow\Application\User\InvalidAccessTokenException;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenIssuer;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenVerifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class JwtAccessTokenVerifierTest extends TestCase
{
    private const string SECRET = 'a-test-secret-that-is-at-least-32-bytes';

    private const string USER_ID = '0193a1d0-0000-7000-8000-000000000001';

    private const string CUSTOMER_ID = '0193a1d0-0000-7000-8000-000000000002';

    #[Test]
    public function a_token_from_the_issuer_gives_the_user_id_and_role(): void
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));
        $user = User::forCustomer(UserId::generate(), $customer, 'hash');
        $token = (new JwtAccessTokenIssuer(self::configuration(), 900))->issue($user)->value;

        $authenticated = (new JwtAccessTokenVerifier(self::configuration()))->verify($token);

        self::assertSame($user->id()->value, $authenticated->id->value);
        self::assertSame(Role::Customer, $authenticated->role);
        self::assertSame($customer->id()->value, $authenticated->customerId?->value);
    }

    #[Test]
    public function an_admin_token_gives_the_admin_role(): void
    {
        $admin = User::admin(UserId::generate(), Email::fromString('admin@example.com'), 'hash');
        $token = (new JwtAccessTokenIssuer(self::configuration(), 900))->issue($admin)->value;

        $authenticated = (new JwtAccessTokenVerifier(self::configuration()))->verify($token);

        self::assertTrue($authenticated->hasRole(Role::Admin));
        self::assertNull($authenticated->customerId);
    }

    #[Test]
    #[DataProvider('invalidTokens')]
    public function it_refuses_an_invalid_token(string $token): void
    {
        $this->expectException(InvalidAccessTokenException::class);
        $this->expectExceptionMessage('The access token is missing, invalid or has expired.');

        (new JwtAccessTokenVerifier(self::configuration()))->verify($token);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidTokens(): iterable
    {
        $userId = self::USER_ID;
        $now = new DateTimeImmutable('@' . time());

        yield 'empty' => [''];
        yield 'not a JWT' => ['not-a-token'];
        yield 'expired' => [self::token(static fn(Builder $b): Builder => $b
            ->issuedBy('stockflow')->relatedTo($userId)->withClaim('role', 'customer')
            ->issuedAt($now->modify('-1 hour'))->expiresAt($now->modify('-1 second')))];
        yield 'no expiry' => [self::token(static fn(Builder $b): Builder => $b
            ->issuedBy('stockflow')->relatedTo($userId)->withClaim('role', 'customer'))];
        yield 'other issuer' => [self::token(static fn(Builder $b): Builder => self::valid($b, $userId)->issuedBy('someone-else'))];
        yield 'unknown role' => [self::token(static fn(Builder $b): Builder => self::valid($b, $userId)->withClaim('role', 'superuser'))];
        yield 'subject not a user ID' => [self::token(static fn(Builder $b): Builder => self::valid($b, $userId)->relatedTo('42'))];
        yield 'customer without a customer ID' => [self::token(static fn(Builder $b): Builder => $b
            ->issuedBy('stockflow')->relatedTo($userId)->withClaim('role', 'customer')
            ->issuedAt($now)->expiresAt($now->modify('+15 minutes')))];
        yield 'customer ID not a UUID' => [self::token(static fn(Builder $b): Builder => self::valid($b, $userId)->withClaim('cid', '42'))];
        yield 'signed with another secret' => [self::token(
            static fn(Builder $b): Builder => self::valid($b, $userId),
            'another-secret-that-is-also-32-bytes-long',
        )];
        yield 'unsigned ("alg": "none")' => [self::unsignedToken($userId)];
    }

    /**
     * Valid claims of a customer (issuer, subject, role, customer ID,
     * 15 minutes); tests then change one.
     *
     * @param non-empty-string $userId
     */
    private static function valid(Builder $builder, string $userId): Builder
    {
        $now = new DateTimeImmutable('@' . time());

        return $builder
            ->issuedBy('stockflow')
            ->relatedTo($userId)
            ->withClaim('role', 'customer')
            ->withClaim('cid', self::CUSTOMER_ID)
            ->issuedAt($now)
            ->expiresAt($now->modify('+15 minutes'));
    }

    /**
     * @param callable(Builder): Builder $claims
     * @param non-empty-string $secret
     */
    private static function token(callable $claims, string $secret = self::SECRET): string
    {
        $configuration = self::configuration($secret);

        return $claims($configuration->builder())->getToken($configuration->signer(), $configuration->signingKey())->toString();
    }

    /**
     * A token that says it needs no signature, with an empty signature part.
     */
    private static function unsignedToken(string $userId): string
    {
        $encode = static fn(string $json): string => rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $claims = json_encode([
            'iss' => 'stockflow',
            'sub' => $userId,
            'role' => 'admin',
            'iat' => time(),
            'exp' => time() + 900,
        ], JSON_THROW_ON_ERROR);

        return $encode('{"typ":"JWT","alg":"none"}') . '.' . $encode($claims) . '.';
    }

    /**
     * @param non-empty-string $secret
     */
    private static function configuration(string $secret = self::SECRET): Configuration
    {
        return Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($secret));
    }
}

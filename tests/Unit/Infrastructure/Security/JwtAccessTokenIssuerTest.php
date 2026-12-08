<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Infrastructure\Security;

use DateTimeImmutable;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Infrastructure\Security\JwtAccessTokenIssuer;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class JwtAccessTokenIssuerTest extends TestCase
{
    private const string SECRET = 'a-test-secret-that-is-at-least-32-bytes';

    #[Test]
    public function it_issues_a_signed_jwt_with_the_users_id_and_role(): void
    {
        $user = self::user();

        $before = time();
        $accessToken = (new JwtAccessTokenIssuer(self::configuration(self::SECRET), 900))->issue($user);
        $after = time();

        self::assertSame(900, $accessToken->expiresInSeconds);

        $token = self::configuration(self::SECRET)->parser()->parse($accessToken->value);
        self::assertInstanceOf(UnencryptedToken::class, $token);
        self::assertSame('HS256', $token->headers()->get('alg'));
        self::assertTrue($token->hasBeenIssuedBy('stockflow'));
        self::assertSame($user->id()->value, $token->claims()->get('sub'));
        self::assertSame('customer', $token->claims()->get('role'));
        self::assertSame($user->customer()?->id()->value, $token->claims()->get('cid'));

        $issuedAt = $token->claims()->get('iat');
        $expiresAt = $token->claims()->get('exp');
        self::assertInstanceOf(DateTimeImmutable::class, $issuedAt);
        self::assertInstanceOf(DateTimeImmutable::class, $expiresAt);
        self::assertGreaterThanOrEqual($before, $issuedAt->getTimestamp());
        self::assertLessThanOrEqual($after, $issuedAt->getTimestamp());
        self::assertSame(900, $expiresAt->getTimestamp() - $issuedAt->getTimestamp());

        // Whole seconds in the token itself, not decimals.
        self::assertMatchesRegularExpression('/"iat":\d+,/', self::payloadJson($accessToken->value));
    }

    #[Test]
    public function an_admin_token_has_no_customer_id(): void
    {
        $admin = User::admin(UserId::generate(), Email::fromString('admin@example.com'), 'hash');

        $accessToken = (new JwtAccessTokenIssuer(self::configuration(self::SECRET), 900))->issue($admin);

        $token = self::configuration(self::SECRET)->parser()->parse($accessToken->value);
        self::assertInstanceOf(UnencryptedToken::class, $token);
        self::assertSame('admin', $token->claims()->get('role'));
        self::assertFalse($token->claims()->has('cid'));
    }

    #[Test]
    public function the_signature_checks_out_only_with_the_same_secret(): void
    {
        $accessToken = (new JwtAccessTokenIssuer(self::configuration(self::SECRET), 900))->issue(self::user());

        $configuration = self::configuration(self::SECRET);
        $token = $configuration->parser()->parse($accessToken->value);

        self::assertTrue($configuration->validator()->validate(
            $token,
            new SignedWith($configuration->signer(), $configuration->verificationKey()),
        ));

        $other = self::configuration('another-secret-that-is-also-32-bytes-long');
        self::assertFalse($other->validator()->validate(
            $token,
            new SignedWith($other->signer(), $other->verificationKey()),
        ));
    }

    /**
     * @param non-empty-string $secret
     */
    private static function configuration(string $secret): Configuration
    {
        return Configuration::forSymmetricSigner(new Sha256(), InMemory::plainText($secret));
    }

    private static function user(): User
    {
        $customer = new Customer(CustomerId::generate(), 'Ada Lovelace', Email::fromString('ada@example.com'));

        return User::forCustomer(UserId::generate(), $customer, 'hash');
    }

    /**
     * The middle part of a JWT, decoded: the claims as JSON.
     */
    private static function payloadJson(string $jwt): string
    {
        $parts = explode('.', $jwt);
        self::assertCount(3, $parts);

        $json = base64_decode(strtr($parts[1], '-_', '+/'), true);
        self::assertIsString($json);

        return $json;
    }
}

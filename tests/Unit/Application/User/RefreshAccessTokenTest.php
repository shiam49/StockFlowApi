<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Unit\Application\User;

use DateTimeImmutable;
use Faker\Factory;
use Makamay\StockFlow\Application\User\InvalidRefreshTokenException;
use Makamay\StockFlow\Application\User\RefreshAccessToken;
use Makamay\StockFlow\Application\User\RefreshTokenIssuer;
use Makamay\StockFlow\Domain\Customer\Customer;
use Makamay\StockFlow\Domain\Customer\CustomerId;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\RefreshToken;
use Makamay\StockFlow\Domain\User\RefreshTokenId;
use Makamay\StockFlow\Domain\User\User;
use Makamay\StockFlow\Domain\User\UserId;
use Makamay\StockFlow\Tests\Unit\Application\InMemoryTransactionManager;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The use case with an in-memory repository and a fake access token issuer.
 */
final class RefreshAccessTokenTest extends TestCase
{
    private InMemoryRefreshTokenRepository $refreshTokens;

    private RefreshTokenIssuer $issuer;

    private TestHandler $logs;

    private User $user;

    protected function setUp(): void
    {
        $this->refreshTokens = new InMemoryRefreshTokenRepository();
        $this->issuer = new RefreshTokenIssuer($this->refreshTokens, 3600);
        $this->logs = new TestHandler();

        $faker = Factory::create();
        $customer = new Customer(CustomerId::generate(), $faker->name(), Email::fromString($faker->safeEmail()));
        $this->user = User::forCustomer(UserId::generate(), $customer, 'hash');
    }

    #[Test]
    public function a_refresh_token_is_traded_for_new_tokens_and_used_up(): void
    {
        $oldToken = $this->issuer->issue($this->user);

        $tokens = $this->useCase()->handle($oldToken);

        self::assertSame('token-for-' . $this->user->id()->value, $tokens->accessToken->value);
        self::assertNotSame($oldToken, $tokens->refreshToken);

        [$old, $new] = $this->refreshTokens->saved;
        self::assertTrue($old->isRevoked());
        self::assertFalse($new->isRevoked());
        self::assertSame(RefreshTokenIssuer::hashOf($tokens->refreshToken), $new->tokenHash());
        self::assertSame($old->familyId()->value, $new->familyId()->value, 'The new token stays in the same family.');

        // The token row was locked before it was used.
        self::assertSame([RefreshTokenIssuer::hashOf($oldToken)], $this->refreshTokens->lockedHashes);
    }

    #[Test]
    public function the_new_refresh_token_works_again(): void
    {
        $tokens = $this->useCase()->handle($this->issuer->issue($this->user));

        $nextTokens = $this->useCase()->handle($tokens->refreshToken);

        self::assertCount(3, $this->refreshTokens->saved);
        self::assertNotSame($tokens->refreshToken, $nextTokens->refreshToken);
    }

    #[Test]
    public function an_unknown_token_is_refused(): void
    {
        $this->assertRefused(bin2hex(random_bytes(32)));
    }

    #[Test]
    public function an_expired_token_is_refused_and_stays_unused(): void
    {
        $token = bin2hex(random_bytes(32));
        $id = RefreshTokenId::generate();
        $this->refreshTokens->save(new RefreshToken($id, $this->user, $id, RefreshTokenIssuer::hashOf($token), new DateTimeImmutable('-1 second')));

        $this->assertRefused($token);
        self::assertCount(1, $this->refreshTokens->saved);
        self::assertFalse($this->refreshTokens->saved[0]->isRevoked());
    }

    #[Test]
    public function a_used_token_sent_again_revokes_the_whole_login_and_is_logged(): void
    {
        $stolenToken = $this->issuer->issue($this->user);
        $this->useCase()->handle($stolenToken);

        // Another login of the same user, which must not be affected.
        $otherLoginToken = $this->issuer->issue($this->user);

        $this->assertRefused($stolenToken);

        [$used, $newest, $otherLogin] = $this->refreshTokens->saved;
        self::assertTrue($used->isRevoked());
        self::assertTrue($newest->isRevoked(), 'The token given out by the first refresh is revoked too.');
        self::assertFalse($otherLogin->isRevoked());

        self::assertTrue($this->logs->hasWarningThatContains('A used refresh token was sent again'));
        self::assertSame($used->familyId()->value, $this->logs->getRecords()[0]->context['familyId']);

        $this->useCase()->handle($otherLoginToken);
    }

    private function assertRefused(string $token): void
    {
        try {
            $this->useCase()->handle($token);
            self::fail('Expected an InvalidRefreshTokenException.');
        } catch (InvalidRefreshTokenException $exception) {
            self::assertSame('The refresh token is invalid or has expired. Please log in again.', $exception->getMessage());
        }
    }

    private function useCase(): RefreshAccessToken
    {
        return new RefreshAccessToken(
            $this->refreshTokens,
            $this->issuer,
            new FakeAccessTokenIssuer(),
            new InMemoryTransactionManager(),
            new Logger('test', [$this->logs]),
        );
    }
}

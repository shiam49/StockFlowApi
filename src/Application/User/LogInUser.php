<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\Email;
use SensitiveParameter;

/**
 * Use case: log in with email and password and get an access token and a
 * refresh token (the first of a new family, see RefreshToken).
 */
final readonly class LogInUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $passwordHasher,
        private AccessTokenIssuerInterface $accessTokens,
        private RefreshTokenIssuer $refreshTokenIssuer,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws InvalidCredentialsException for an unknown email or a wrong password
     */
    public function handle(Email $email, #[SensitiveParameter] string $password): AuthTokensDto
    {
        $user = $this->users->findByEmail($email);

        // Without a user, the password is still checked (against a dummy
        // hash), so both failures take the same time.
        $passwordIsCorrect = $this->passwordHasher->verify(
            $password,
            $user?->passwordHash() ?? $this->passwordHasher->dummyHash(),
        );

        if ($user === null || !$passwordIsCorrect) {
            throw InvalidCredentialsException::create();
        }

        // Hashes made with older settings are upgraded now, the only time
        // the plain password is available. Hashing is slow, so it runs
        // before the transaction.
        $newHash = $this->passwordHasher->needsRehash($user->passwordHash())
            ? $this->passwordHasher->hash($password)
            : null;

        $refreshToken = $this->transactions->transactional(function () use ($user, $newHash): string {
            if ($newHash !== null) {
                $user->changePasswordHash($newHash);
            }

            return $this->refreshTokenIssuer->issue($user);
        });

        return new AuthTokensDto($this->accessTokens->issue($user), $refreshToken);
    }
}

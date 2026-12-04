<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Application\User;

use Makamay\StockFlow\Application\Transaction\TransactionManager;
use Makamay\StockFlow\Domain\Customer\Email;
use SensitiveParameter;

/**
 * Log in with email and password and get an access token.
 */
final readonly class LogInUser
{
    public function __construct(
        private UserRepositoryInterface $users,
        private PasswordHasherInterface $passwordHasher,
        private AccessTokenIssuerInterface $accessTokens,
        private TransactionManager $transactions,
    ) {}

    /**
     * @throws InvalidCredentialsException for an unknown email or a wrong password
     */
    public function handle(Email $email, #[SensitiveParameter] string $password): AccessToken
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
        // the plain password is available.
        if ($this->passwordHasher->needsRehash($user->passwordHash())) {
            $newHash = $this->passwordHasher->hash($password);
            $this->transactions->transactional(static function () use ($user, $newHash): void {
                $user->changePasswordHash($newHash);
            });
        }

        return $this->accessTokens->issue($user);
    }
}

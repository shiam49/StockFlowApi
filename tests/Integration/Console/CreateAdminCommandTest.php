<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Tests\Integration\Console;

use Makamay\StockFlow\Console\CreateAdminCommand;
use Makamay\StockFlow\Tests\Integration\Database\DatabaseTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * php bin/console users:create-admin, against the test database.
 */
final class CreateAdminCommandTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Hidden questions read the test's input instead of the terminal.
        QuestionHelper::disableStty();
    }

    #[Test]
    public function it_creates_an_admin_with_a_hashed_password(): void
    {
        $tester = $this->tester(['Secret123', 'Secret123']);

        $tester->execute(['email' => 'Boss@Example.com']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Admin boss@example.com created', $tester->getDisplay());

        $row = $this->entityManager->getConnection()->fetchAssociative(
            'SELECT role, customer_id, password_hash FROM users WHERE email = ?',
            ['boss@example.com'],
        );
        self::assertIsArray($row);
        self::assertSame('admin', $row['role']);
        self::assertNull($row['customer_id']);
        self::assertIsString($row['password_hash']);
        self::assertTrue(password_verify('Secret123', $row['password_hash']));
    }

    #[Test]
    public function a_password_that_breaks_the_rules_is_asked_again(): void
    {
        $tester = $this->tester(['weak', 'Secret123', 'Secret123']);

        $tester->execute(['email' => 'boss@example.com']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('The password must be 8 to 128 characters long', $tester->getDisplay());
    }

    #[Test]
    public function different_passwords_create_nothing(): void
    {
        $tester = $this->tester(['Secret123', 'Secret124']);

        $tester->execute(['email' => 'boss@example.com']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('The passwords do not match.', $tester->getDisplay());
        self::assertSame(0, $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM users'));
    }

    #[Test]
    public function an_invalid_email_is_refused(): void
    {
        $tester = $this->tester([]);

        $tester->execute(['email' => 'not-an-email']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('"not-an-email" is not a valid email address.', $tester->getDisplay());
    }

    #[Test]
    public function an_email_that_already_has_a_user_is_refused(): void
    {
        $this->tester(['Secret123', 'Secret123'])->execute(['email' => 'boss@example.com']);

        $tester = $this->tester(['Other1234', 'Other1234']);
        $tester->execute(['email' => 'boss@example.com']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('The email "boss@example.com" is already registered.', $tester->getDisplay());
    }

    #[Test]
    public function it_refuses_to_run_without_a_terminal(): void
    {
        $tester = $this->tester([]);

        $tester->execute(['email' => 'boss@example.com'], ['interactive' => false]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('Run this command interactively', $tester->getDisplay());
    }

    /**
     * @param list<string> $inputs answers to the questions, in order
     */
    private function tester(array $inputs): CommandTester
    {
        /** @var CreateAdminCommand $command */
        $command = $this->container->get(CreateAdminCommand::class);

        $tester = new CommandTester($command);
        $tester->setInputs($inputs);

        return $tester;
    }
}

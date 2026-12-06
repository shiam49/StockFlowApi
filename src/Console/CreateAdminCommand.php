<?php

declare(strict_types=1);

namespace Makamay\StockFlow\Console;

use InvalidArgumentException;
use Makamay\StockFlow\Application\User\CreateAdmin;
use Makamay\StockFlow\Application\User\EmailAlreadyRegisteredException;
use Makamay\StockFlow\Domain\Customer\Email;
use Makamay\StockFlow\Domain\User\Password;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * php bin/console users:create-admin admin@example.com
 *
 * Asks for the password twice, without showing it. The password is never
 * an argument, so it doesn't end up in the shell history.
 */
#[AsCommand(name: 'users:create-admin', description: 'Create a user with the admin role.')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly CreateAdmin $createAdmin,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'The admin\'s email address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$input->isInteractive()) {
            $io->error('Run this command interactively: it asks for the password.');

            return Command::FAILURE;
        }

        $emailArgument = $input->getArgument('email');

        try {
            $email = Email::fromString(is_string($emailArgument) ? $emailArgument : '');
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        // Asked again until it follows the password rules.
        $password = $io->askHidden(
            'Password',
            static fn(mixed $value): Password => Password::fromString(is_string($value) ? $value : ''),
        );
        $repeated = $io->askHidden('Repeat the password');

        if (!$password instanceof Password || $repeated !== $password->value) {
            $io->error('The passwords do not match.');

            return Command::FAILURE;
        }

        try {
            $admin = $this->createAdmin->handle($email, $password);
        } catch (EmailAlreadyRegisteredException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Admin %s created (ID %s).', $admin->email()->value, $admin->id()->value));

        return Command::SUCCESS;
    }
}

<?php

/**
 * Interactive admin setup command.
 *
 * Creates the initial admin user via CLI flags or interactive prompts.
 * Safe to run multiple times — skips if any admin user already exists.
 */

declare(strict_types=1);

namespace App\Console;

use App\Domain\User\Repository\UserRepository;
use App\Factory\LoggerFactory;
use Monolog\Logger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

#[AsCommand(name: 'app:setup', description: 'Create the initial admin user (interactive or via flags)')]
final class SetupCommand extends Command
{
    private Logger $logger;

    public function __construct(
        private readonly UserRepository $userRepository,
        LoggerFactory $loggerFactory,
    ) {
        parent::__construct();
        $this->logger = $loggerFactory->createLogger('setup');
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Admin email address')
            ->addOption('username', null, InputOption::VALUE_REQUIRED, 'Admin username', 'admin')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Admin password (min 8 characters)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Idempotent: if any admin exists, skip
        $existingAdmins = $this->userRepository->findAll(limit: 1, role: 'admin');
        if ($existingAdmins !== []) {
            $output->writeln('<comment>An admin user already exists — skipping setup.</comment>');
            return Command::SUCCESS;
        }

        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');

        // --- Email ---
        $email = $input->getOption('email');
        if ($email === null) {
            $q = new Question('<info>Admin email:</info> ');
            $q->setValidator(function (?string $value): string {
                if ($value === null || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                    throw new \RuntimeException('Please enter a valid email address.');
                }
                return $value;
            });
            $q->setMaxAttempts(3);
            $email = $helper->ask($input, $output, $q);
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $output->writeln('<error>Invalid email address.</error>');
            return Command::FAILURE;
        }

        // --- Username ---
        $username = $input->getOption('username');
        if (!$input->getOption('email') && $username === 'admin') {
            // Interactive mode: ask for username with default
            $q = new Question('<info>Admin username</info> [<comment>admin</comment>]: ', 'admin');
            $username = $helper->ask($input, $output, $q);
        }

        // --- Password ---
        $password = $input->getOption('password');
        if ($password === null) {
            $q = new Question('<info>Admin password (min 8 chars):</info> ');
            $q->setHidden(true);
            $q->setHiddenFallback(false);
            $q->setValidator(function (?string $value): string {
                if ($value === null || strlen($value) < 8) {
                    throw new \RuntimeException('Password must be at least 8 characters.');
                }
                return $value;
            });
            $q->setMaxAttempts(3);
            $password = $helper->ask($input, $output, $q);

            // Confirm password
            $confirm = new Question('<info>Confirm password:</info> ');
            $confirm->setHidden(true);
            $confirm->setHiddenFallback(false);
            $confirmValue = $helper->ask($input, $output, $confirm);

            if ($password !== $confirmValue) {
                $output->writeln('<error>Passwords do not match.</error>');
                return Command::FAILURE;
            }
        } elseif (strlen($password) < 8) {
            $output->writeln('<error>Password must be at least 8 characters.</error>');
            return Command::FAILURE;
        }

        $userId = $this->userRepository->insert([
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'role' => 'admin',
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ]);

        $this->logger->info('Admin user created via setup', [
            'user_id' => $userId,
            'email_hash' => hash_email($email),
        ]);

        $output->writeln("<info>Admin user created: {$email} (ID: {$userId})</info>");

        return Command::SUCCESS;
    }
}

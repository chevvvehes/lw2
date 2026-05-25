<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:search-users', description: 'Searches users using optional filters')]
final class SearchUsersCommand extends Command
{
    public function __construct(private readonly UserRepository $userRepository)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_OPTIONAL, 'Part of email or domain to filter by')
            ->addOption('active', null, InputOption::VALUE_OPTIONAL, '1 for active users, 0 for inactive users');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->userRepository->ensureTableExists();

        $emailFilter = $input->getOption('email');
        $activeOption = $input->getOption('active');

        if ($activeOption !== null && !in_array((string) $activeOption, ['0', '1'], true)) {
            $io->error('Option --active accepts only 0 or 1.');

            return Command::FAILURE;
        }

        $users = $this->userRepository->search(
            $emailFilter !== null ? (string) $emailFilter : null,
            $activeOption !== null ? (bool) (int) $activeOption : null
        );

        if ($users === []) {
            $io->warning('No users found.');

            return Command::SUCCESS;
        }

        $table = new Table($output);
        $table->setHeaders(['ID', 'Last Name', 'First Name', 'Age', 'Email', 'Status']);
        $table->setRows(array_map(
            static fn (array $user) => [
                $user['id'],
                $user['last_name'],
                $user['first_name'],
                $user['age'],
                $user['email'],
                $user['status'],
            ],
            $users
        ));
        $table->render();

        $io->success(sprintf('Found %d user(s).', count($users)));

        return Command::SUCCESS;
    }
}

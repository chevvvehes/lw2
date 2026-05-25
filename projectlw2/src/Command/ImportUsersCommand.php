<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\ImportErrorLogger;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import-users', description: 'Imports users from a CSV file')]
final class ImportUsersCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly ImportErrorLogger $errorLogger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'CSV file name or absolute path');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fileArgument = (string) $input->getArgument('file');
        $filePath = $this->resolveFilePath($fileArgument);

        if (!is_file($filePath)) {
            $io->error(sprintf('CSV file "%s" not found.', $fileArgument));

            return Command::FAILURE;
        }

        $this->userRepository->ensureTableExists();

        $totalRows = $this->countDataRows($filePath);
        $progressBar = new ProgressBar($output, max($totalRows, 1));
        $progressBar->start();

        $reader = ReaderEntityFactory::createCSVReader();
        $reader->open($filePath);

        $importedCount = 0;
        $errorCount = 0;
        $headerSkipped = false;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = array_map(
                    static fn ($cell) => trim((string) $cell->getValue()),
                    $row->getCells()
                );

                if ($this->isEmptyRow($cells)) {
                    continue;
                }

                if (!$headerSkipped && $this->looksLikeHeader($cells)) {
                    $headerSkipped = true;
                    continue;
                }

                $headerSkipped = true;

                $validationError = $this->validateRow($cells);
                if ($validationError !== null) {
                    ++$errorCount;
                    $this->errorLogger->log($validationError);
                    $progressBar->advance();
                    continue;
                }

                $status = User::normalizeStatus($cells[4]);
                if ($status === null) {
                    ++$errorCount;
                    $message = sprintf('Invalid status "%s" for email "%s".', $cells[4], $cells[3]);
                    $this->errorLogger->log($message);
                    $progressBar->advance();
                    continue;
                }

                $this->userRepository->save(new User(
                    $cells[0],
                    $cells[1],
                    (int) $cells[2],
                    $cells[3],
                    $status,
                ));

                ++$importedCount;
                $progressBar->advance();
            }
        }

        $reader->close();
        $progressBar->finish();
        $output->writeln('');

        $io->success(sprintf(
            'Import completed. Imported: %d, errors: %d.',
            $importedCount,
            $errorCount
        ));

        return Command::SUCCESS;
    }

    private function resolveFilePath(string $fileArgument): string
    {
        if (str_contains($fileArgument, ':\\') || str_starts_with($fileArgument, '/') || str_starts_with($fileArgument, '\\')) {
            return $fileArgument;
        }

        return __DIR__ . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . $fileArgument;
    }

    private function countDataRows(string $filePath): int
    {
        $file = new \SplFileObject($filePath);
        $count = 0;
        $headerSkipped = false;

        while (!$file->eof()) {
            $line = trim((string) $file->fgets());
            if ($line === '') {
                continue;
            }

            if (!$headerSkipped && $this->looksLikeHeader(array_map('trim', str_getcsv($line)))) {
                $headerSkipped = true;
                continue;
            }

            $headerSkipped = true;
            ++$count;
        }

        return $count;
    }

    private function validateRow(array $cells): ?string
    {
        if (count($cells) < 5) {
            return sprintf('Row has invalid column count: %d.', count($cells));
        }

        if (!filter_var($cells[3], FILTER_VALIDATE_EMAIL)) {
            return sprintf('Invalid email "%s".', $cells[3]);
        }

        if (!is_numeric($cells[2]) || (int) $cells[2] < 0) {
            return sprintf('Invalid age "%s" for email "%s".', $cells[2], $cells[3] ?? 'unknown');
        }

        return null;
    }

    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }

    private function looksLikeHeader(array $cells): bool
    {
        $normalized = array_map(
            static fn (string $value) => mb_strtolower(trim($value)),
            array_slice($cells, 0, 5)
        );

        return $normalized === ['lastname', 'firstname', 'age', 'email', 'status'];
    }
}

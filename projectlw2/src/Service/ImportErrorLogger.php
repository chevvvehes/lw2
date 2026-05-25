<?php

namespace App\Service;

final class ImportErrorLogger
{
    public function __construct(private readonly string $projectDir)
    {
    }

    public function log(string $message): void
    {
        $logDirectory = $this->projectDir . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'log';

        if (!is_dir($logDirectory)) {
            mkdir($logDirectory, 0777, true);
        }

        $logFile = $logDirectory . DIRECTORY_SEPARATOR . 'user_import_errors.log';
        $record = sprintf("[%s] %s%s", date('Y-m-d H:i:s'), $message, PHP_EOL);

        file_put_contents($logFile, $record, FILE_APPEND);
    }
}

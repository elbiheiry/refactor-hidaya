<?php

declare(strict_types=1);

$inputPath = $argv[1] ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'hidaya_app.sql';
$outputDirectory = $argv[2] ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'imports' . DIRECTORY_SEPARATOR . 'hidaya_app';

$excludedTables = [
    'users',
    'quizzes',
    'questions',
    'answers',
    'quiz_answers',
    'notifications',
];

if (!is_file($inputPath)) {
    fwrite(STDERR, "SQL dump not found: {$inputPath}" . PHP_EOL);
    exit(1);
}

if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0775, true) && !is_dir($outputDirectory)) {
    fwrite(STDERR, "Unable to create output directory: {$outputDirectory}" . PHP_EOL);
    exit(1);
}

foreach (glob($outputDirectory . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $existingFile) {
    unlink($existingFile);
}

$input = fopen($inputPath, 'rb');
if ($input === false) {
    fwrite(STDERR, "Unable to open SQL dump: {$inputPath}" . PHP_EOL);
    exit(1);
}

$files = [];
$currentOutput = null;
$atLineStart = true;
$fragmentSize = 1024 * 1024;

try {
    while (($fragment = fgets($input, $fragmentSize)) !== false) {
        if ($atLineStart && !is_resource($currentOutput)) {
            if (preg_match('/^INSERT INTO `([^`]+)`/', $fragment, $matches) === 1) {
                $table = $matches[1];
                $excluded = in_array($table, $excludedTables, true)
                    || str_starts_with($table, 'telescope_');

                if (!$excluded) {
                    $outputPath = $outputDirectory . DIRECTORY_SEPARATOR . $table . '.sql';
                    $currentOutput = fopen($outputPath, 'ab');

                    if ($currentOutput === false) {
                        throw new RuntimeException("Unable to open output file: {$outputPath}");
                    }

                    if (!isset($files[$table])) {
                        $header = "-- Source table: `{$table}`" . PHP_EOL
                            . '-- Generated from hidaya_app.sql; data only.' . PHP_EOL
                            . 'SET NAMES utf8mb4;' . PHP_EOL
                            . 'SET FOREIGN_KEY_CHECKS=0;' . PHP_EOL . PHP_EOL;
                        fwrite($currentOutput, $header);
                        $files[$table] = [
                            'file' => $table . '.sql',
                            'insert_statements' => 0,
                        ];
                    }

                    $files[$table]['insert_statements']++;
                }
            }
        }

        if (is_resource($currentOutput)) {
            fwrite($currentOutput, $fragment);
        }

        $atLineStart = str_ends_with($fragment, "\n");

        $statementEnded = $atLineStart && str_ends_with(rtrim($fragment, "\r\n"), ';');
        if ($statementEnded && is_resource($currentOutput)) {
            fclose($currentOutput);
            $currentOutput = null;
        }
    }
} finally {
    if (is_resource($currentOutput)) {
        fclose($currentOutput);
    }

    fclose($input);
}

ksort($files);

foreach ($files as $table => &$details) {
    $outputPath = $outputDirectory . DIRECTORY_SEPARATOR . $details['file'];
    file_put_contents($outputPath, PHP_EOL . 'SET FOREIGN_KEY_CHECKS=1;' . PHP_EOL, FILE_APPEND);
    $details['bytes'] = filesize($outputPath);
}
unset($details);

$manifest = [
    'source' => realpath($inputPath),
    'generated_at' => date(DATE_ATOM),
    'excluded_tables' => array_merge($excludedTables, ['telescope_*']),
    'tables' => $files,
];

file_put_contents(
    $outputDirectory . DIRECTORY_SEPARATOR . 'manifest.json',
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL
);

fwrite(STDOUT, 'Created ' . count($files) . " table files in {$outputDirectory}" . PHP_EOL);

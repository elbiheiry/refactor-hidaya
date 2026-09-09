<?php

namespace App\Support;

use Generator;
use RuntimeException;

class SqlInsertFileReader
{
    public function rows(string $path): Generator
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open SQL file: {$path}");
        }

        $columns = [];
        $readingValues = false;
        $inTuple = false;
        $inString = false;
        $escaped = false;
        $quotedValue = false;
        $closedQuote = false;
        $value = '';
        $row = [];

        try {
            while (($fragment = fgets($handle, 1024 * 1024)) !== false) {
                if (!$readingValues) {
                    if (preg_match('/^INSERT INTO `[^`]+` \(([^)]+)\) VALUES/', $fragment, $matches) !== 1) {
                        continue;
                    }

                    preg_match_all('/`([^`]+)`/', $matches[1], $columnMatches);
                    $columns = $columnMatches[1];
                    $readingValues = true;
                    continue;
                }

                $length = strlen($fragment);
                for ($offset = 0; $offset < $length; $offset++) {
                    $character = $fragment[$offset];

                    if (!$inTuple) {
                        if ($character === '(') {
                            $inTuple = true;
                            $row = [];
                            $value = '';
                            $quotedValue = false;
                            $closedQuote = false;
                        } elseif ($character === ';') {
                            $readingValues = false;
                        }
                        continue;
                    }

                    if ($inString) {
                        if ($escaped) {
                            $value .= $this->decodeEscape($character);
                            $escaped = false;
                        } elseif ($character === '\\') {
                            $escaped = true;
                        } elseif ($character === "'") {
                            $inString = false;
                            $closedQuote = true;
                        } else {
                            $value .= $character;
                        }
                        continue;
                    }

                    if ($character === "'") {
                        if (trim($value) === '') {
                            $value = '';
                        }
                        $inString = true;
                        $quotedValue = true;
                    } elseif ($character === ',') {
                        $row[] = $this->normalizeValue($value, $quotedValue);
                        $value = '';
                        $quotedValue = false;
                        $closedQuote = false;
                    } elseif ($character === ')') {
                        $row[] = $this->normalizeValue($value, $quotedValue);

                        if (count($row) !== count($columns)) {
                            throw new RuntimeException(
                                "Column/value count mismatch in {$path}: " . count($columns) . ' columns, ' . count($row) . ' values.'
                            );
                        }

                        yield array_combine($columns, $row);
                        $inTuple = false;
                        $row = [];
                        $value = '';
                        $quotedValue = false;
                        $closedQuote = false;
                    } elseif ($closedQuote && ctype_space($character)) {
                        continue;
                    } else {
                        $value .= $character;
                    }
                }
            }
        } finally {
            fclose($handle);
        }
    }

    private function normalizeValue(string $value, bool $quoted)
    {
        if ($quoted) {
            return $value;
        }

        $value = trim($value);
        return strtoupper($value) === 'NULL' ? null : $value;
    }

    private function decodeEscape(string $character): string
    {
        return [
            '0' => "\0",
            'b' => "\x08",
            'n' => "\n",
            'r' => "\r",
            't' => "\t",
            'Z' => "\x1a",
        ][$character] ?? $character;
    }
}

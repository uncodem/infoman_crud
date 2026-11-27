<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("setup can only be run from the command line.\n");
}

require_once __DIR__ . "/db.php";

function split_sql_statements(string $sql): array {
    $stmts = [];
    $current = '';
    $len = strlen($sql);

    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $current .= $ch;
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        // Handle backslash escapes inside quotes
        if (($inSingle || $inDouble) && $ch === '\\') {
            $current .= $ch . $next;
            $i++;
            continue;
        }

        if ($inSingle) {
            $current .= $ch;
            if ($ch === "'") {
                if ($next === "'") {
                    // SQL doubled single-quote escape ('')
                    $current .= $next;
                    $i++;
                } else {
                    $inSingle = false;
                }
            }
            continue;
        }

        if ($inDouble) {
            $current .= $ch;
            if ($ch === '"') {
                if ($next === '"') {
                    $current .= $next;
                    $i++;
                } else {
                    $inDouble = false;
                }
            }
            continue;
        }

        if ($inBacktick) {
            $current .= $ch;
            if ($ch === '`') {
                if ($next === '`') {
                    $current .= $next;
                    $i++;
                } else {
                    $inBacktick = false;
                }
            }
            continue;
        }

        // Check for comment starts outside quotes
        if ($ch === '-' && $next === '-') {
            $third = ($i + 2 < $len) ? $sql[$i + 2] : '';
            if ($third === ' ' || $third === "\t" || $third === "\r" || $third === "\n" || $third === '') {
                $inLineComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === '#') {
            $inLineComment = true;
            continue;
        }

        if ($ch === '/' && $next === '*') {
            $inBlockComment = true;
            $i++;
            continue;
        }

        // Toggle quote states
        if ($ch === "'") {
            $inSingle = true;
            $current .= $ch;
            continue;
        }

        if ($ch === '"') {
            $inDouble = true;
            $current .= $ch;
            continue;
        }

        if ($ch === '`') {
            $inBacktick = true;
            $current .= $ch;
            continue;
        }

        // Split only on unquoted, uncommented semicolons
        if ($ch === ';') {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $stmts[] = $trimmed;
            }
            $current = '';
            continue;
        }

        $current .= $ch;
    }

    $trimmed = trim($current);
    if ($trimmed !== '') {
        $stmts[] = $trimmed;
    }

    return $stmts;
}

function exec_sql_file(string $fname, PDO $pdo) {
    $file = file_get_contents($fname);

    if ($file === false) {
        throw new RuntimeException("Unable to read " . $fname);
    }

    foreach (split_sql_statements($file) as $stmt) {
        $pdo->exec($stmt);
    }

}

try {
    $pdo = get_db_connection(false);
    exec_sql_file(__DIR__ . "/../sql/schema.sql", $pdo);

    $dbPdo = get_db_connection(true);
    exec_sql_file(__DIR__ . "/../sql/seed.sql", $dbPdo);
    echo "Setup complete.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Setup failed: " . $e->getMessage() . "\n");
    exit(1);
}


<?php

function e(?string $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function validate_required(string $field, mixed $value, array &$errors): ?string {
    $trimmed = trim((string)$value);
    if ($trimmed === '') {
        $errors[] = "{$field} is required and cannot be blank.";
        return null;
    }
    return $trimmed;
}

function validate_length(string $field, string $value, int $max, array &$errors): void {
    if (mb_strlen($value) > $max) {
        $errors[] = "{$field} must be at most {$max} characters";
    }
}

function validate_int(
    string $field,
    mixed $value,
    array &$errors,
    ?int $min = null,
    ?int $max = null,
    bool $required = true
): ?int {
    $trimmed = trim((string)$value);
    if ($trimmed === '') {
        if ($required) {
            $errors[] = "{$field} is required and cannot be blank.";
        }
        return null;
    }

    $normalized = preg_replace('/^([+-]?)0+(?=\d)/', '$1', $trimmed);

    $intVal = filter_var($normalized, FILTER_VALIDATE_INT);
    if ($intVal === false) {
        $errors[] = "{$field} must be a valid integer.";
        return null;
    }

    if ($min !== null && $intVal < $min) {
        $errors[] = "{$field} must be at least {$min}.";
        return null;
    }

    if ($max !== null && $intVal > $max) {
        $errors[] = "{$field} must be at most {$max}.";
        return null;
    }

    return $intVal;
}

function validate_bool(string $field, mixed $value, array &$errors, bool $required = true): ?int {
    $trimmed = strtolower(trim((string)$value));
    if ($trimmed === '') {
        if ($required) {
            $errors[] = "{$field} is required and cannot be blank.";
        }
        return null;
    }

    if (in_array($trimmed, ['1', 'true', 'yes', 'on'], true)) {
        return 1;
    }
    if (in_array($trimmed, ['0', 'false', 'no', 'off'], true)) {
        return 0;
    }

    $errors[] = "{$field} must be a boolean value (0/1 or true/false).";
    return null;
}

function validate_uuid(string $field, mixed $value, array &$errors, bool $required = true): ?string {
    $trimmed = trim((string)$value);
    if ($trimmed === '') {
        if ($required) {
            $errors[] = "{$field} is required and cannot be blank.";
        }
        return null;
    }

    $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    if (!preg_match($pattern, $trimmed)) {
        $errors[] = "{$field} must follow valid UUID format (e.g., 0e41610b-13fe-4242-aa79-12f3f6a2d669).";
        return null;
    }

    return strtolower($trimmed);
}

function validate_datetime(string $field, mixed $value, array &$errors, bool $required = false): ?string {
    $trimmed = trim((string)$value);
    if ($trimmed === '') {
        if ($required) {
            $errors[] = "{$field} is required and cannot be blank.";
        }
        return null;
    }

    $formats = ['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i'];
    foreach ($formats as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $trimmed);
        if ($dt !== false && $dt->format($fmt) === $trimmed) {
            return $dt->format('Y-m-d H:i:s');
        }
    }

    $errors[] = "{$field} must follow YYYY-MM-DD HH:MM:SS format (e.g., 2026-09-15 09:37:00).";
    return null;
}

function validate_enum(string $field, mixed $value, array $allowed, array &$errors): ?string {
    $trimmed = strtoupper(trim((string)$value));
    if ($trimmed === '') {
        $errors[] = "{$field} is required and cannot be blank.";
        return null;
    }

    if (!in_array($trimmed, $allowed, true)) {
        $list = implode(', ', $allowed);
        $errors[] = "{$field} must be one of: {$list}.";
        return null;
    }

    return $trimmed;
}

function format_pdo_error(PDOException $e): string {
    $driverCode = $e->errorInfo[1] ?? null;

    return match ($driverCode) {
        1062 => "Duplicate record: a record with that unique key or ID already exists.",
        1452 => "Referential integrity error: the referenced foreign key does not exist.",
        1451 => "Cannot delete or update: this record is still referenced by another table.",
        1264 => "Out of range value: the number exceeds the column's allowed limits.",
        1366 => "Incorrect datatype: the database rejected the value format.",
        1406 => "Input too long: one of the fields exceeds its maximum column length.",
        1048 => "A required field was missing: the database does not allow NULL here.",
        1265 => "Data truncated: the value does not fit the column.",
        1292 => "Invalid date or time: the database rejected that value.",
        default => "Database error: " . $e->getMessage(),
    };
}

// Efficiently finds the record specified in the parameters with the help of SELECT 1
function record_exists(PDO $pdo, string $table, string $pkCol, mixed $id): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE {$pkCol} = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    return $stmt->fetchColumn() !== false;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function render_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = $f['type'] === 'error' ? 'error' : 'success';
        echo '<div class="alert alert-' . $type . '">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}

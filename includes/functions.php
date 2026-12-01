<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_string(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function post_int(string $key): ?int
{
    $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null || $value < 1 ? null : $value;
}

function get_int(string $key): ?int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return $value === false || $value === null || $value < 1 ? null : $value;
}

function valid_choice(string $value, array $choices): bool
{
    return in_array($value, $choices, true);
}

function valid_date(string $value): bool
{
    if ($value === '') {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function fetch_all(string $sql, array $params = []): array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    $row = $statement->fetch();
    return $row === false ? null : $row;
}

function execute_sql(string $sql, array $params = []): int
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement->rowCount();
}

function record_exists(string $table, string $column, int $id): bool
{
    $allowed = [
        'PROJECT' => 'ProjectID',
        'TASK' => 'TaskID',
        'USER' => 'UserID',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $column) {
        throw new InvalidArgumentException('Unsupported table lookup.');
    }

    $quotedTable = $table === 'USER' ? '`USER`' : $table;
    return fetch_one("SELECT {$column} FROM {$quotedTable} WHERE {$column} = ?", [$id]) !== null;
}

function membership_exists(int $userId, int $projectId): bool
{
    return fetch_one(
        'SELECT UserID FROM PROJECT_MEMBER WHERE UserID = ? AND ProjectID = ?',
        [$userId, $projectId]
    ) !== null;
}

function task_project_id(int $taskId): ?int
{
    $task = fetch_one('SELECT ProjectID FROM TASK WHERE TaskID = ?', [$taskId]);
    return $task === null ? null : (int) $task['ProjectID'];
}

function redirect_with_message(string $location, string $message, string $type = 'success'): never
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    header('Location: ' . $location);
    exit;
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function database_error_message(Throwable $error): string
{
    if ($error instanceof PDOException) {
        $driverCode = (int) ($error->errorInfo[1] ?? 0);
        return match ($driverCode) {
            1062 => 'That value already exists. Please use a unique value.',
            1451 => 'This record cannot be deleted because other records still depend on it.',
            1452 => 'A selected related record no longer exists. Refresh and try again.',
            default => 'The database could not complete the request. Please verify the input and try again.',
        };
    }

    return $error->getMessage();
}

function selected(mixed $actual, mixed $expected): string
{
    return (string) $actual === (string) $expected ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}


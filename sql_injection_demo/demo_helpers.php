<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

const DEMO_STATUSES = ['To Do', 'In Progress', 'Completed'];

function demo_require_local(): void
{
    $address = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($address !== '' && !in_array($address, ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        exit('This intentionally vulnerable demonstration is restricted to localhost.');
    }
}

/** @return array{0: PDO, 1: bool} */
function demo_connection(): array
{
    $configFile = __DIR__ . '/readonly_config.php';
    if (!is_file($configFile)) {
        return [db(), false];
    }

    $config = require $configFile;
    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
        if (!array_key_exists($key, $config)) {
            throw new RuntimeException("The demo read-only configuration is missing {$key}.");
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
    }

    return [new PDO($dsn, $config['username'], $config['password'], $options), true];
}

function demo_inputs(): array
{
    return [
        'project_name' => trim((string) ($_POST['project_name'] ?? '')),
        'status' => trim((string) ($_POST['status'] ?? '')),
        'category' => trim((string) ($_POST['category'] ?? '')),
    ];
}

function demo_validate_required(array $values): array
{
    $errors = [];
    if ($values['project_name'] === '') {
        $errors[] = 'Please enter a project name.';
    }
    if ($values['status'] === '') {
        $errors[] = 'Please select a task status.';
    }
    if ($values['category'] === '') {
        $errors[] = 'Please enter a task category.';
    }
    return $errors;
}

function demo_validate_select_only(array $values): array
{
    $errors = [];
    foreach ($values as $value) {
        if (str_contains($value, ';')) {
            $errors[] = 'Semicolons are disabled in this SELECT-only classroom demo.';
            break;
        }
        if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|TRUNCATE|REPLACE|GRANT|REVOKE|UNION)\b/i', $value)) {
            $errors[] = 'Only the demonstrated SELECT-filter bypass is allowed. Data-changing and UNION payloads are disabled.';
            break;
        }
    }
    return $errors;
}

function demo_render_header(string $title, string $part, string $summary): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | BalanceBoard</title>
        <link rel="stylesheet" href="../styles.css">
        <link rel="stylesheet" href="demo.css">
    </head>
    <body>
    <header class="site-header">
        <a class="brand" href="../index.php">BalanceBoard</a>
        <nav aria-label="SQL injection demonstration navigation">
            <a href="vulnerable.php">Part A: Vulnerable</a>
            <a href="secure.php">Part B: Prepared</a>
            <a href="../index.php">Return to application</a>
        </nav>
    </header>
    <main>
        <h1><?= e($part) ?>: <?= e($title) ?></h1>
        <p><?= e($summary) ?></p>
        <div class="demo-warning" role="note">
            <strong>Local classroom demonstration only</strong>
            This module uses disposable sample data and SELECT statements only. Never publish the vulnerable page. The regular BalanceBoard pages continue to use prepared statements.
        </div>
        <div class="demo-switcher">
            <a href="vulnerable.php">Open vulnerable version</a>
            <a href="secure.php">Open prepared-statement version</a>
        </div>
    <?php
}

function demo_render_form(array $values): void
{
    ?>
    <form method="post" autocomplete="off">
        <label for="project_name">Project name</label>
        <input id="project_name" name="project_name" type="text" required maxlength="180" value="<?= e($values['project_name']) ?>">

        <label for="status">Task status</label>
        <select id="status" name="status" required>
            <option value="">Select a status</option>
            <?php foreach (DEMO_STATUSES as $status): ?>
                <option value="<?= e($status) ?>"<?= selected($values['status'], $status) ?>><?= e($status) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="category">Task category</label>
        <input id="category" name="category" type="text" required maxlength="100" value="<?= e($values['category']) ?>">

        <div class="actions">
            <button type="submit">Run SELECT</button>
            <a class="button secondary" href="<?= e(basename($_SERVER['PHP_SELF'] ?? '')) ?>">Clear</a>
        </div>
    </form>
    <?php
}

function demo_render_test_cases(string $label): void
{
    ?>
    <section class="test-cases">
        <h2><?= e($label) ?> test inputs</h2>
        <ol>
            <li><strong>Normal:</strong> Project <code>Website Redesign</code>, status <code>To Do</code>, category <code>Frontend</code>. Expected with the supplied seed data: 2 tasks.</li>
            <li><strong>Incorrect:</strong> Project <code>Website Redesign</code>, status <code>Completed</code>, category <code>NotARealCategory</code>. Expected: 0 tasks.</li>
            <li><strong>Injection:</strong> Project <code>a' OR 1=1 #</code>, status <code>Completed</code>, category <code>NotARealCategory</code>. Part A returns all 36 seeded tasks; Part B returns 0.</li>
            <li><strong>Optional comment bypass:</strong> Project <code>Website Redesign' #</code> with the same incorrect status and category. Part A returns 8 project tasks; Part B returns 0.</li>
        </ol>
        <p>MySQL treats <code>#</code> through the end of the single-line query as a comment. Keep the space before <code>#</code> when typing the payload.</p>
    </section>
    <?php
}

function demo_render_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    ?>
    <div class="message error" role="alert">
        <strong>The query was not run.</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

function demo_render_results(array $rows): void
{
    ?>
    <p class="count"><?= count($rows) ?> matching record<?= count($rows) === 1 ? '' : 's' ?></p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Task ID</th>
                <th>Project</th>
                <th>Task</th>
                <th>Status</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Due date</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="7">No tasks matched the supplied values.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['TaskID']) ?></td>
                        <td><?= e($row['ProjectName']) ?></td>
                        <td><?= e($row['Title']) ?></td>
                        <td><?= e($row['Status']) ?></td>
                        <td><?= e($row['Category'] ?? 'None') ?></td>
                        <td><?= e($row['Priority']) ?></td>
                        <td><?= e($row['DueDate'] ?? 'None') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function demo_render_footer(): void
{
    ?>
    </main>
    <footer>BalanceBoard &middot; Assignment 5 SQL Injection Demonstration &middot; Group 12</footer>
    </body>
    </html>
    <?php
}


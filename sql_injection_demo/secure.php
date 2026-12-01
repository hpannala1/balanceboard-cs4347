<?php

declare(strict_types=1);

require_once __DIR__ . '/demo_helpers.php';

demo_require_local();

$values = demo_inputs();
$errors = [];
$rows = null;
$parameters = null;
$usingReadOnlyAccount = false;
$queryTemplate = 'SELECT t.TaskID, p.ProjectName, t.Title, t.Status, t.Category, t.Priority, t.DueDate FROM TASK t JOIN PROJECT p ON p.ProjectID = t.ProjectID WHERE p.ProjectName = :project_name AND t.Status = :status AND t.Category = :category ORDER BY t.TaskID';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = array_merge(demo_validate_required($values), demo_validate_select_only($values));

    if ($errors === []) {
        $parameters = [
            ':project_name' => $values['project_name'],
            ':status' => $values['status'],
            ':category' => $values['category'],
        ];

        try {
            [$connection, $usingReadOnlyAccount] = demo_connection();
            $statement = $connection->prepare($queryTemplate);
            $statement->execute($parameters);
            $rows = $statement->fetchAll();
        } catch (Throwable $error) {
            $errors[] = database_error_message($error);
        }
    }
}

demo_render_header(
    'Prepared-statement SELECT',
    'Part B',
    'This page sends a fixed SQL template and binds each form value separately. The database treats the payload as text instead of SQL code.'
);
demo_render_test_cases('Part B');
demo_render_errors($errors);
demo_render_form($values);

if ($parameters !== null):
    ?>
    <section>
        <h2>Prepared SQL template</h2>
        <pre class="query-box"><code><?= e($queryTemplate) ?></code></pre>
        <h2>Bound parameter values</h2>
        <pre class="parameter-box"><code><?= e(json_encode($parameters, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></code></pre>
        <p><?= $usingReadOnlyAccount ? 'Using the optional SELECT-only demo account.' : 'Using the main local database connection. Configure readonly_config.php before the live demo for a SELECT-only account.' ?></p>
    </section>
    <?php
endif;

if (is_array($rows)) {
    demo_render_results($rows);
}

demo_render_footer();


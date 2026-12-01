<?php

declare(strict_types=1);

require_once __DIR__ . '/demo_helpers.php';

demo_require_local();

$values = demo_inputs();
$errors = [];
$rows = null;
$query = null;
$usingReadOnlyAccount = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = array_merge(demo_validate_required($values), demo_validate_select_only($values));

    if ($errors === []) {
        // INTENTIONALLY VULNERABLE FOR ASSIGNMENT 5 PART A.
        // Keep this SQL on one line so MySQL's # comment reaches the end of the statement.
        $query = "SELECT t.TaskID, p.ProjectName, t.Title, t.Status, t.Category, t.Priority, t.DueDate FROM TASK t JOIN PROJECT p ON p.ProjectID = t.ProjectID WHERE p.ProjectName = '" . $values['project_name'] . "' AND t.Status = '" . $values['status'] . "' AND t.Category = '" . $values['category'] . "' ORDER BY t.TaskID";

        try {
            [$connection, $usingReadOnlyAccount] = demo_connection();
            $rows = $connection->query($query)->fetchAll();
        } catch (Throwable $error) {
            $errors[] = database_error_message($error);
        }
    }
}

demo_render_header(
    'Intentionally vulnerable SELECT',
    'Part A',
    'This page concatenates form input directly into one SELECT query so the class can observe how input changes the WHERE clause.'
);
demo_render_test_cases('Part A');
demo_render_errors($errors);
demo_render_form($values);

if ($query !== null):
    ?>
    <section>
        <h2>Constructed SELECT query</h2>
        <pre class="query-box"><code><?= e($query) ?></code></pre>
        <p><?= $usingReadOnlyAccount ? 'Using the optional SELECT-only demo account.' : 'Using the main local database connection. Configure readonly_config.php before the live demo for a SELECT-only account.' ?></p>
    </section>
    <?php
endif;

if (is_array($rows)) {
    demo_render_results($rows);
}

demo_render_footer();


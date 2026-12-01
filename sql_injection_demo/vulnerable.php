<?php

declare(strict_types=1);

require_once __DIR__ . '/demo_helpers.php';

demo_require_local();

$values = demo_inputs();
$errors = [];
$rows = null;
$query = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = array_merge(demo_validate_required($values), demo_validate_select_only($values));

    if ($errors === []) {
        // INTENTIONALLY VULNERABLE FOR ASSIGNMENT 5 PART A.
        // Keep this SQL on one line so MySQL's # comment reaches the end of the statement.
        $query = "SELECT t.TaskID, p.ProjectName, t.Title, t.Status, t.Category, t.Priority, t.DueDate FROM TASK t JOIN PROJECT p ON p.ProjectID = t.ProjectID WHERE p.ProjectName = '" . $values['project_name'] . "' AND t.Status = '" . $values['status'] . "' AND t.Category = '" . $values['category'] . "' ORDER BY t.TaskID";

        try {
            [$connection] = demo_connection();
            $rows = $connection->query($query)->fetchAll();
        } catch (Throwable $error) {
            $errors[] = database_error_message($error);
        }
    }
}

demo_render_header(
    'Intentionally vulnerable SELECT',
    'Part A',
    'Form values are concatenated directly into the SELECT query.'
);
demo_render_errors($errors);
demo_render_form($values);

if ($query !== null):
    ?>
    <section>
        <h2>Constructed SELECT query</h2>
        <pre class="query-box"><code><?= e($query) ?></code></pre>
    </section>
    <?php
endif;

if (is_array($rows)) {
    demo_render_results($rows);
}

demo_render_footer();


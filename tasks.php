<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Manage Tasks';
$statuses = ['To Do', 'In Progress', 'Completed'];
$priorities = ['Low', 'Medium', 'High'];
$error = '';
$editTask = null;
$selectedAssignees = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_string('action');
    $taskId = post_int('task_id');
    $projectId = post_int('project_id');
    $title = post_string('title');
    $description = post_string('description');
    $category = post_string('category');
    $priority = post_string('priority');
    $status = post_string('status');
    $dueDate = post_string('due_date');
    $selectedAssignees = array_values(array_unique(array_filter(
        array_map('intval', (array) ($_POST['assignee_ids'] ?? [])),
        static fn (int $id): bool => $id > 0
    )));

    try {
        if ($action === 'delete') {
            if ($taskId === null || !record_exists('TASK', 'TaskID', $taskId)) {
                throw new InvalidArgumentException('Selected task does not exist.');
            }
            execute_sql('DELETE FROM TASK WHERE TaskID = ?', [$taskId]);
            redirect_with_message('tasks.php', 'Task deleted successfully.');
        }

        if ($projectId === null || !record_exists('PROJECT', 'ProjectID', $projectId)) {
            throw new InvalidArgumentException('Selected project does not exist.');
        }
        if ($title === '') {
            throw new InvalidArgumentException('Please enter a task title.');
        }
        if (strlen($title) > 200) {
            throw new InvalidArgumentException('Task title must be 200 characters or fewer.');
        }
        if (strlen($category) > 50) {
            throw new InvalidArgumentException('Category must be 50 characters or fewer.');
        }
        if (!valid_choice($priority, $priorities)) {
            throw new InvalidArgumentException('Please choose a valid task priority.');
        }
        if (!valid_choice($status, $statuses)) {
            throw new InvalidArgumentException('Please choose a valid task status.');
        }
        if (!valid_date($dueDate)) {
            throw new InvalidArgumentException('Please enter a valid due date.');
        }
        foreach ($selectedAssignees as $userId) {
            if (!membership_exists($userId, $projectId)) {
                throw new InvalidArgumentException('Every assignee must be a member of the selected project.');
            }
        }

        $pdo = db();
        $pdo->beginTransaction();
        if ($action === 'create') {
            execute_sql(
                'INSERT INTO TASK (ProjectID, Title, Description, Category, Priority, Status, DueDate)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $projectId,
                    $title,
                    $description === '' ? null : $description,
                    $category === '' ? null : $category,
                    $priority,
                    $status,
                    $dueDate === '' ? null : $dueDate,
                ]
            );
            $taskId = (int) $pdo->lastInsertId();
        } elseif ($action === 'update') {
            if ($taskId === null || !record_exists('TASK', 'TaskID', $taskId)) {
                throw new InvalidArgumentException('Selected task does not exist.');
            }
            execute_sql(
                'UPDATE TASK
                 SET ProjectID = ?, Title = ?, Description = ?, Category = ?, Priority = ?, Status = ?, DueDate = ?
                 WHERE TaskID = ?',
                [
                    $projectId,
                    $title,
                    $description === '' ? null : $description,
                    $category === '' ? null : $category,
                    $priority,
                    $status,
                    $dueDate === '' ? null : $dueDate,
                    $taskId,
                ]
            );
            execute_sql('DELETE FROM TASK_ASSIGNMENT WHERE TaskID = ?', [$taskId]);
        } else {
            throw new InvalidArgumentException('Unknown task operation.');
        }

        foreach ($selectedAssignees as $userId) {
            execute_sql('INSERT INTO TASK_ASSIGNMENT (TaskID, UserID) VALUES (?, ?)', [$taskId, $userId]);
        }
        $pdo->commit();
        redirect_with_message('tasks.php?edit=' . $taskId, $action === 'create' ? 'Task created successfully.' : 'Task updated successfully.');
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = database_error_message($exception);
        $editTask = [
            'TaskID' => $taskId ?? '',
            'ProjectID' => $projectId ?? '',
            'Title' => $title,
            'Description' => $description,
            'Category' => $category,
            'Priority' => $priority,
            'Status' => $status,
            'DueDate' => $dueDate,
        ];
    }
}

try {
    $editId = get_int('edit');
    if ($editTask === null && $editId !== null) {
        $editTask = fetch_one('SELECT * FROM TASK WHERE TaskID = ?', [$editId]);
        if ($editTask === null) {
            $error = 'Selected task does not exist.';
        } else {
            $selectedAssignees = array_map(
                static fn (array $row): int => (int) $row['UserID'],
                fetch_all('SELECT UserID FROM TASK_ASSIGNMENT WHERE TaskID = ? ORDER BY UserID', [$editId])
            );
        }
    }

    $projects = fetch_all('SELECT ProjectID, ProjectName FROM PROJECT ORDER BY ProjectName');
    $members = fetch_all(
        "SELECT pm.ProjectID, u.UserID, u.FirstName, u.LastName
         FROM PROJECT_MEMBER pm
         JOIN `USER` u ON u.UserID = pm.UserID
         ORDER BY pm.ProjectID, u.FirstName, u.LastName"
    );
    $tasks = fetch_all(
        "SELECT t.TaskID, t.Title, t.Status, t.Priority, t.Category, t.DueDate, p.ProjectName,
                GROUP_CONCAT(CONCAT(u.FirstName, ' ', u.LastName) ORDER BY u.FirstName SEPARATOR ', ') AS Assignees
         FROM TASK t
         JOIN PROJECT p ON p.ProjectID = t.ProjectID
         LEFT JOIN TASK_ASSIGNMENT ta ON ta.TaskID = t.TaskID
         LEFT JOIN `USER` u ON u.UserID = ta.UserID
         GROUP BY t.TaskID, t.Title, t.Status, t.Priority, t.Category, t.DueDate, p.ProjectName
         ORDER BY t.TaskID DESC"
    );
} catch (Throwable $exception) {
    $projects = $members = $tasks = [];
    $error = database_error_message($exception);
}

$formTask = $editTask ?? [
    'TaskID' => '',
    'ProjectID' => $projects[0]['ProjectID'] ?? '',
    'Title' => '',
    'Description' => '',
    'Category' => '',
    'Priority' => 'Medium',
    'Status' => 'To Do',
    'DueDate' => '',
];

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><h1>Tasks</h1><p>Complete CRUD with eligible project-member assignments.</p></div>
    <?php if ($editTask !== null): ?><a class="button secondary" href="tasks.php">Create a new task</a><?php endif; ?>
</div>

<?php if ($error !== ''): ?><div class="message error" role="alert"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
    <h2><?= $editTask === null ? 'Create task' : 'Edit task #' . e($formTask['TaskID']) ?></h2>
    <form method="post" class="form-grid" id="task-form">
        <input type="hidden" name="action" value="<?= $editTask === null ? 'create' : 'update' ?>">
        <input type="hidden" name="task_id" value="<?= e($formTask['TaskID']) ?>">
        <div>
            <label for="project_id">Project</label>
            <select id="project_id" name="project_id" required data-member-project-select>
                <?php foreach ($projects as $project): ?>
                    <option value="<?= e($project['ProjectID']) ?>"<?= selected($formTask['ProjectID'], $project['ProjectID']) ?>><?= e($project['ProjectName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="title">Task title</label>
            <input id="title" name="title" maxlength="200" required value="<?= e($formTask['Title']) ?>">
        </div>
        <div>
            <label for="category">Category</label>
            <input id="category" name="category" maxlength="50" value="<?= e($formTask['Category']) ?>">
        </div>
        <div>
            <label for="due_date">Due date</label>
            <input id="due_date" name="due_date" type="date" value="<?= e($formTask['DueDate']) ?>">
        </div>
        <div>
            <label for="priority">Priority</label>
            <select id="priority" name="priority" required>
                <?php foreach ($priorities as $option): ?><option<?= selected($formTask['Priority'], $option) ?>><?= e($option) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <?php foreach ($statuses as $option): ?><option<?= selected($formTask['Status'], $option) ?>><?= e($option) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="full">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e($formTask['Description']) ?></textarea>
        </div>
        <fieldset class="full member-options">
            <legend>Assignees (optional)</legend>
            <p class="help">Only members of the selected project can be assigned.</p>
            <?php foreach ($members as $member): ?>
                <label data-project-member="<?= e($member['ProjectID']) ?>">
                    <input type="checkbox" name="assignee_ids[]" value="<?= e($member['UserID']) ?>"<?= checked(in_array((int) $member['UserID'], $selectedAssignees, true)) ?>>
                    <?= e($member['FirstName'] . ' ' . $member['LastName']) ?>
                </label>
            <?php endforeach; ?>
            <p data-no-members hidden>No members are available for this project.</p>
        </fieldset>
        <div class="full actions"><button type="submit"><?= $editTask === null ? 'Create task' : 'Save task and assignments' ?></button></div>
    </form>
</section>

<section class="panel">
    <div class="section-heading"><h2>Task records</h2><a href="results.php">Open filtered task report</a></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Task</th><th>Project</th><th>Status</th><th>Priority</th><th>Due</th><th>Assignees</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($tasks === []): ?><tr><td colspan="8">No tasks found.</td></tr><?php endif; ?>
            <?php foreach ($tasks as $task): ?>
                <tr>
                    <td><?= e($task['TaskID']) ?></td>
                    <td><strong><?= e($task['Title']) ?></strong><br><small><?= e($task['Category'] ?: 'No category') ?></small></td>
                    <td><?= e($task['ProjectName']) ?></td>
                    <td><span class="status"><?= e($task['Status']) ?></span></td>
                    <td><?= e($task['Priority']) ?></td>
                    <td><?= e($task['DueDate'] ?: 'Not set') ?></td>
                    <td><?= e($task['Assignees'] ?: 'Unassigned') ?></td>
                    <td class="row-actions">
                        <a class="button small secondary" href="tasks.php?edit=<?= e($task['TaskID']) ?>">Edit / view</a>
                        <form method="post" class="inline" data-confirm="Delete this task and all of its assignments?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="task_id" value="<?= e($task['TaskID']) ?>">
                            <button type="submit" class="danger small">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>


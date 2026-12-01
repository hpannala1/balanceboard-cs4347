<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Project Tasks';
$statuses = ['To Do', 'In Progress', 'Completed'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $taskId = post_int('task_id');
    $userId = post_int('current_user_id');
    $newStatus = post_string('new_status');
    try {
        if ($taskId === null || !record_exists('TASK', 'TaskID', $taskId)) {
            throw new InvalidArgumentException('Selected task does not exist.');
        }
        if ($userId === null || !record_exists('USER', 'UserID', $userId)) {
            throw new InvalidArgumentException('Selected user does not exist.');
        }
        if (!valid_choice($newStatus, $statuses)) {
            throw new InvalidArgumentException('Please choose a valid task status.');
        }
        if (fetch_one('SELECT TaskID FROM TASK_ASSIGNMENT WHERE TaskID = ? AND UserID = ?', [$taskId, $userId]) === null) {
            throw new InvalidArgumentException('This task is not assigned to the selected user.');
        }
        execute_sql('UPDATE TASK SET Status = ? WHERE TaskID = ?', [$newStatus, $taskId]);
        $returnQuery = http_build_query([
            'project_id' => post_int('return_project_id') ?? '',
            'status' => post_string('return_status'),
            'category' => post_string('return_category'),
            'assignee_id' => post_int('return_assignee_id') ?? '',
        ]);
        redirect_with_message('results.php?' . $returnQuery, 'Task status updated successfully.');
    } catch (Throwable $exception) {
        $error = database_error_message($exception);
    }
}

$projectId = get_int('project_id');
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));
$assigneeId = get_int('assignee_id');

try {
    $projects = fetch_all('SELECT ProjectID, ProjectName FROM PROJECT ORDER BY ProjectName');
    $users = fetch_all('SELECT UserID, FirstName, LastName FROM `USER` ORDER BY FirstName, LastName');
    $categories = fetch_all("SELECT DISTINCT Category FROM TASK WHERE Category IS NOT NULL AND Category <> '' ORDER BY Category");

    if ($projectId !== null && !record_exists('PROJECT', 'ProjectID', $projectId)) {
        throw new InvalidArgumentException('Selected project does not exist.');
    }
    if ($statusFilter !== '' && !valid_choice($statusFilter, $statuses)) {
        throw new InvalidArgumentException('Please choose a valid task status.');
    }
    if ($assigneeId !== null && !record_exists('USER', 'UserID', $assigneeId)) {
        throw new InvalidArgumentException('Selected assignee does not exist.');
    }

    $conditions = [];
    $params = [];
    if ($projectId !== null) {
        $conditions[] = 't.ProjectID = ?';
        $params[] = $projectId;
    }
    if ($statusFilter !== '') {
        $conditions[] = 't.Status = ?';
        $params[] = $statusFilter;
    }
    if ($categoryFilter !== '') {
        $conditions[] = 't.Category = ?';
        $params[] = $categoryFilter;
    }
    if ($assigneeId !== null) {
        $conditions[] = 'EXISTS (SELECT 1 FROM TASK_ASSIGNMENT chosen WHERE chosen.TaskID = t.TaskID AND chosen.UserID = ?)';
        $params[] = $assigneeId;
    }
    $whereSql = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);

    $tasks = fetch_all(
        "SELECT t.TaskID, t.Title, t.Description, t.Category, t.Priority, t.Status, t.DueDate,
                p.ProjectName,
                GROUP_CONCAT(CONCAT(u.FirstName, ' ', u.LastName) ORDER BY u.FirstName SEPARATOR ', ') AS Assignees
         FROM TASK t
         JOIN PROJECT p ON p.ProjectID = t.ProjectID
         LEFT JOIN TASK_ASSIGNMENT ta ON ta.TaskID = t.TaskID
         LEFT JOIN `USER` u ON u.UserID = ta.UserID
         {$whereSql}
         GROUP BY t.TaskID, t.Title, t.Description, t.Category, t.Priority, t.Status, t.DueDate, p.ProjectName
         ORDER BY t.DueDate IS NULL, t.DueDate, t.TaskID",
        $params
    );

    $projectMembers = $projectId === null ? [] : fetch_all(
        "SELECT u.UserID, u.FirstName, u.LastName, pm.ProjectRole
         FROM PROJECT_MEMBER pm
         JOIN `USER` u ON u.UserID = pm.UserID
         WHERE pm.ProjectID = ?
         ORDER BY pm.ProjectRole, u.FirstName, u.LastName",
        [$projectId]
    );
} catch (Throwable $exception) {
    $projects = $users = $categories = $tasks = $projectMembers = [];
    $error = database_error_message($exception);
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading"><div><h1>Project task report</h1><p>Filter real task records and update assigned work.</p></div></div>
<?php if ($error !== ''): ?><div class="message error" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="get" class="panel filter-form">
    <div>
        <label for="project_id">Project</label>
        <select id="project_id" name="project_id">
            <option value="">All projects</option>
            <?php foreach ($projects as $project): ?><option value="<?= e($project['ProjectID']) ?>"<?= selected($projectId, $project['ProjectID']) ?>><?= e($project['ProjectName']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $option): ?><option<?= selected($statusFilter, $option) ?>><?= e($option) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $row): ?><option<?= selected($categoryFilter, $row['Category']) ?>><?= e($row['Category']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="assignee_id">Assignee</label>
        <select id="assignee_id" name="assignee_id">
            <option value="">All assignees</option>
            <?php foreach ($users as $user): ?><option value="<?= e($user['UserID']) ?>"<?= selected($assigneeId, $user['UserID']) ?>><?= e($user['FirstName'] . ' ' . $user['LastName']) ?></option><?php endforeach; ?>
        </select>
    </div>
    <button type="submit">Apply filters</button>
    <a class="button secondary" href="results.php">Clear</a>
</form>

<section class="panel">
    <div class="section-heading"><h2>Tasks (<?= e(count($tasks)) ?>)</h2><a class="button small" href="tasks.php">Create task</a></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Task</th><th>Project</th><th>Assignees</th><th>Status</th><th>Priority</th><th>Due date</th><th></th></tr></thead>
            <tbody>
            <?php if ($tasks === []): ?><tr><td colspan="8">No tasks match the selected filters.</td></tr><?php endif; ?>
            <?php foreach ($tasks as $task): ?>
                <tr>
                    <td><?= e($task['TaskID']) ?></td>
                    <td><strong><?= e($task['Title']) ?></strong><br><small><?= e($task['Category'] ?: 'No category') ?> - <?= e($task['Description'] ?: 'No description') ?></small></td>
                    <td><?= e($task['ProjectName']) ?></td>
                    <td><?= e($task['Assignees'] ?: 'Unassigned') ?></td>
                    <td><span class="status"><?= e($task['Status']) ?></span></td>
                    <td><?= e($task['Priority']) ?></td>
                    <td><?= e($task['DueDate'] ?: 'Not set') ?></td>
                    <td><a href="tasks.php?edit=<?= e($task['TaskID']) ?>">View / edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="two-column">
    <section class="panel">
        <h2>Update assigned task status</h2>
        <form method="post" class="stacked-form">
            <input type="hidden" name="return_project_id" value="<?= e($projectId) ?>">
            <input type="hidden" name="return_status" value="<?= e($statusFilter) ?>">
            <input type="hidden" name="return_category" value="<?= e($categoryFilter) ?>">
            <input type="hidden" name="return_assignee_id" value="<?= e($assigneeId) ?>">
            <label for="current_user_id">Assigned user</label>
            <select id="current_user_id" name="current_user_id" required>
                <option value="">Choose user</option>
                <?php foreach ($users as $user): ?><option value="<?= e($user['UserID']) ?>"><?= e($user['FirstName'] . ' ' . $user['LastName']) ?></option><?php endforeach; ?>
            </select>
            <label for="task_id">Task</label>
            <select id="task_id" name="task_id" required>
                <option value="">Choose task</option>
                <?php foreach ($tasks as $task): ?><option value="<?= e($task['TaskID']) ?>">#<?= e($task['TaskID'] . ' ' . $task['Title']) ?></option><?php endforeach; ?>
            </select>
            <label for="new_status">New status</label>
            <select id="new_status" name="new_status" required>
                <?php foreach ($statuses as $option): ?><option><?= e($option) ?></option><?php endforeach; ?>
            </select>
            <button type="submit">Update status</button>
        </form>
    </section>

    <section class="panel">
        <h2>Selected project members</h2>
        <?php if ($projectId === null): ?>
            <p>Choose one project to display its members.</p>
        <?php else: ?>
            <ul class="record-list">
                <?php if ($projectMembers === []): ?><li>No project members found.</li><?php endif; ?>
                <?php foreach ($projectMembers as $member): ?>
                    <li><?= e($member['FirstName'] . ' ' . $member['LastName']) ?> <span class="status"><?= e($member['ProjectRole']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Dashboard';
$users = [];
$projects = [];
$assignedTasks = [];
$upcomingTasks = [];
$overdueTasks = [];
$progressRows = [];
$error = '';
$selectedUserId = get_int('user_id');
$selectedProjectId = get_int('project_id');

try {
    $users = fetch_all('SELECT UserID, FirstName, LastName FROM `USER` ORDER BY FirstName, LastName');
    $projects = fetch_all('SELECT ProjectID, ProjectName FROM PROJECT ORDER BY ProjectName');

    if ($selectedUserId === null && $users !== []) {
        $defaultUser = fetch_one(
            "SELECT ta.UserID
             FROM TASK_ASSIGNMENT ta
             JOIN TASK t ON t.TaskID = ta.TaskID
             WHERE t.Status <> 'Completed'
             ORDER BY ta.UserID
             LIMIT 1"
        );
        $selectedUserId = (int) ($defaultUser['UserID'] ?? $users[0]['UserID']);
    }

    if ($selectedUserId !== null && !record_exists('USER', 'UserID', $selectedUserId)) {
        $error = 'Selected user does not exist.';
        $selectedUserId = null;
    }
    if ($selectedProjectId !== null && !record_exists('PROJECT', 'ProjectID', $selectedProjectId)) {
        $error = 'Selected project does not exist.';
        $selectedProjectId = null;
    }

    if ($selectedUserId !== null) {
        $preference = fetch_one(
            'SELECT TaskSortOrder, ShowCompleted, DefaultProjectID FROM DASHBOARD_PREFERENCE WHERE UserID = ?',
            [$selectedUserId]
        );
        if ($selectedProjectId === null && !empty($preference['DefaultProjectID'])) {
            $selectedProjectId = (int) $preference['DefaultProjectID'];
        }

        $showCompleted = $preference === null || (int) $preference['ShowCompleted'] === 1;
        $sortOrder = $preference['TaskSortOrder'] ?? 'DueDate';
        $orderSql = match ($sortOrder) {
            'Priority' => "FIELD(t.Priority, 'High', 'Medium', 'Low'), t.DueDate IS NULL, t.DueDate",
            'Title' => 't.Title',
            default => 't.DueDate IS NULL, t.DueDate, t.Title',
        };

        $taskWhere = 'ta.UserID = :user_id';
        $taskParams = ['user_id' => $selectedUserId];
        if ($selectedProjectId !== null) {
            $taskWhere .= ' AND t.ProjectID = :project_id';
            $taskParams['project_id'] = $selectedProjectId;
        }
        if (!$showCompleted) {
            $taskWhere .= " AND t.Status <> 'Completed'";
        }

        $assignedTasks = fetch_all(
            "SELECT t.TaskID, t.Title, t.Status, t.Priority, t.DueDate, p.ProjectName
             FROM TASK t
             JOIN PROJECT p ON p.ProjectID = t.ProjectID
             JOIN TASK_ASSIGNMENT ta ON ta.TaskID = t.TaskID
             WHERE {$taskWhere}
             ORDER BY {$orderSql}",
            $taskParams
        );

        $deadlineWhere = "ta.UserID = :user_id AND t.Status <> 'Completed'";
        $deadlineParams = ['user_id' => $selectedUserId];
        if ($selectedProjectId !== null) {
            $deadlineWhere .= ' AND t.ProjectID = :project_id';
            $deadlineParams['project_id'] = $selectedProjectId;
        }

        $upcomingTasks = fetch_all(
            "SELECT t.TaskID, t.Title, t.DueDate, p.ProjectName
             FROM TASK t
             JOIN PROJECT p ON p.ProjectID = t.ProjectID
             JOIN TASK_ASSIGNMENT ta ON ta.TaskID = t.TaskID
             WHERE {$deadlineWhere}
               AND t.DueDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
             ORDER BY t.DueDate, t.Title",
            $deadlineParams
        );
        $overdueTasks = fetch_all(
            "SELECT t.TaskID, t.Title, t.DueDate, p.ProjectName
             FROM TASK t
             JOIN PROJECT p ON p.ProjectID = t.ProjectID
             JOIN TASK_ASSIGNMENT ta ON ta.TaskID = t.TaskID
             WHERE {$deadlineWhere} AND t.DueDate < CURDATE()
             ORDER BY t.DueDate, t.Title",
            $deadlineParams
        );
    }

    $progressWhere = $selectedProjectId === null ? '' : 'WHERE p.ProjectID = ?';
    $progressParams = $selectedProjectId === null ? [] : [$selectedProjectId];
    $progressRows = fetch_all(
        "SELECT p.ProjectID, p.ProjectName,
                SUM(CASE WHEN t.Status = 'Completed' THEN 1 ELSE 0 END) AS CompletedTasks,
                COUNT(t.TaskID) AS TotalTasks,
                CASE WHEN COUNT(t.TaskID) = 0 THEN 0
                     ELSE ROUND(100 * SUM(CASE WHEN t.Status = 'Completed' THEN 1 ELSE 0 END) / COUNT(t.TaskID))
                END AS ProgressPercent
         FROM PROJECT p
         LEFT JOIN TASK t ON t.ProjectID = p.ProjectID
         {$progressWhere}
         GROUP BY p.ProjectID, p.ProjectName
         ORDER BY p.ProjectName",
        $progressParams
    );
} catch (Throwable $exception) {
    $error = database_error_message($exception);
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <h1>Dashboard</h1>
        <p>Assigned work, deadlines, and project completion from MySQL.</p>
    </div>
</div>

<?php if ($error !== ''): ?>
    <div class="message error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="get" class="panel filter-form">
    <div>
        <label for="user_id">User</label>
        <select id="user_id" name="user_id" required>
            <?php foreach ($users as $user): ?>
                <option value="<?= e($user['UserID']) ?>"<?= selected($selectedUserId, $user['UserID']) ?>>
                    <?= e($user['FirstName'] . ' ' . $user['LastName']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="project_id">Project</label>
        <select id="project_id" name="project_id">
            <option value="">Saved default or all projects</option>
            <?php foreach ($projects as $project): ?>
                <option value="<?= e($project['ProjectID']) ?>"<?= selected($selectedProjectId, $project['ProjectID']) ?>>
                    <?= e($project['ProjectName']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit">Refresh dashboard</button>
</form>

<div class="dashboard-grid">
    <section class="panel wide">
        <h2>Assigned tasks</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Task</th><th>Project</th><th>Status</th><th>Priority</th><th>Due date</th></tr></thead>
                <tbody>
                <?php if ($assignedTasks === []): ?>
                    <tr><td colspan="5">No assigned tasks match this dashboard.</td></tr>
                <?php else: ?>
                    <?php foreach ($assignedTasks as $task): ?>
                        <tr>
                            <td><a href="tasks.php?edit=<?= e($task['TaskID']) ?>"><?= e($task['Title']) ?></a></td>
                            <td><?= e($task['ProjectName']) ?></td>
                            <td><span class="status"><?= e($task['Status']) ?></span></td>
                            <td><?= e($task['Priority']) ?></td>
                            <td><?= e($task['DueDate'] ?: 'Not set') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>Upcoming (14 days)</h2>
        <ul class="record-list">
            <?php if ($upcomingTasks === []): ?><li>No upcoming deadlines.</li><?php endif; ?>
            <?php foreach ($upcomingTasks as $task): ?>
                <li><strong><?= e($task['Title']) ?></strong><br><?= e($task['ProjectName']) ?> - <?= e($task['DueDate']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel">
        <h2>Overdue</h2>
        <ul class="record-list overdue">
            <?php if ($overdueTasks === []): ?><li>No overdue assigned tasks.</li><?php endif; ?>
            <?php foreach ($overdueTasks as $task): ?>
                <li><strong><?= e($task['Title']) ?></strong><br><?= e($task['ProjectName']) ?> - <?= e($task['DueDate']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel wide">
        <h2>Project progress</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Project</th><th>Completed</th><th>Total</th><th>Progress</th></tr></thead>
                <tbody>
                <?php foreach ($progressRows as $row): ?>
                    <tr>
                        <td><?= e($row['ProjectName']) ?></td>
                        <td><?= e($row['CompletedTasks']) ?></td>
                        <td><?= e($row['TotalTasks']) ?></td>
                        <td>
                            <progress value="<?= e($row['ProgressPercent']) ?>" max="100"><?= e($row['ProgressPercent']) ?>%</progress>
                            <?= e($row['ProgressPercent']) ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>


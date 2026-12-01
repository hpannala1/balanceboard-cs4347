<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Workload';
$selectedProjectId = get_int('project_id');
$projects = [];
$workload = [];
$loadError = null;

try {
    $projects = fetch_all(
        "SELECT ProjectID, ProjectName, Status FROM PROJECT ORDER BY ProjectName"
    );

    $parameters = [];
    $where = '';
    if ($selectedProjectId !== null) {
        if (!record_exists('PROJECT', 'ProjectID', $selectedProjectId)) {
            throw new InvalidArgumentException('Selected project does not exist.');
        }
        $where = 'WHERE pm.ProjectID = ?';
        $parameters[] = $selectedProjectId;
    }

    $workload = fetch_all(
        "SELECT
            p.ProjectID,
            p.ProjectName,
            u.UserID,
            CONCAT(u.FirstName, ' ', u.LastName) AS MemberName,
            pm.ProjectRole,
            COUNT(DISTINCT t.TaskID) AS AssignedTasks,
            COUNT(DISTINCT CASE WHEN t.Status <> 'Completed' THEN t.TaskID END) AS OpenTasks,
            COUNT(DISTINCT CASE
                WHEN t.Status <> 'Completed' AND t.DueDate IS NOT NULL AND t.DueDate < CURDATE()
                THEN t.TaskID
            END) AS OverdueTasks
         FROM PROJECT_MEMBER pm
         JOIN PROJECT p ON p.ProjectID = pm.ProjectID
         JOIN `USER` u ON u.UserID = pm.UserID
         LEFT JOIN TASK_ASSIGNMENT ta ON ta.UserID = pm.UserID
         LEFT JOIN TASK t ON t.TaskID = ta.TaskID AND t.ProjectID = pm.ProjectID
         {$where}
         GROUP BY p.ProjectID, p.ProjectName, u.UserID, u.FirstName, u.LastName, pm.ProjectRole
         ORDER BY p.ProjectName, OpenTasks DESC, MemberName",
        $parameters
    );
} catch (Throwable $error) {
    $loadError = database_error_message($error);
}

require __DIR__ . '/includes/header.php';
?>
<h1>Workload</h1>
<p>Compare each project member's assigned, open, and overdue task counts.</p>

<?php if ($loadError !== null): ?>
    <div class="message error" role="alert"><?= e($loadError) ?></div>
<?php else: ?>
    <form method="get" class="filter-form">
        <label for="project_id">Project</label>
        <select id="project_id" name="project_id">
            <option value="">All projects</option>
            <?php foreach ($projects as $project): ?>
                <option value="<?= e($project['ProjectID']) ?>"<?= selected($selectedProjectId, $project['ProjectID']) ?>>
                    <?= e($project['ProjectName']) ?> (<?= e($project['Status']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply filter</button>
        <a class="button secondary" href="workload.php">Clear</a>
    </form>

    <div class="table-wrap">
        <table>
            <caption>Task counts by project member</caption>
            <thead>
            <tr>
                <th scope="col">Project</th>
                <th scope="col">Member</th>
                <th scope="col">Role</th>
                <th scope="col">Assigned</th>
                <th scope="col">Open</th>
                <th scope="col">Overdue</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($workload === []): ?>
                <tr><td colspan="6">No project members match this filter.</td></tr>
            <?php else: ?>
                <?php foreach ($workload as $row): ?>
                    <tr>
                        <td><?= e($row['ProjectName']) ?></td>
                        <td><?= e($row['MemberName']) ?></td>
                        <td><?= e($row['ProjectRole']) ?></td>
                        <td><?= e($row['AssignedTasks']) ?></td>
                        <td><?= e($row['OpenTasks']) ?></td>
                        <td><?= e($row['OverdueTasks']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>


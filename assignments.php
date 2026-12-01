<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Task Assignments';
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = post_string('action');
        $taskId = post_int('task_id');
        $userId = post_int('user_id');

        if ($taskId === null || !record_exists('TASK', 'TaskID', $taskId)) {
            throw new InvalidArgumentException('Selected task does not exist.');
        }
        if ($userId === null || !record_exists('USER', 'UserID', $userId)) {
            throw new InvalidArgumentException('Selected user does not exist.');
        }

        if ($action === 'add') {
            $projectId = task_project_id($taskId);
            if ($projectId === null) {
                throw new InvalidArgumentException('Selected task does not exist.');
            }
            if (!membership_exists($userId, $projectId)) {
                throw new InvalidArgumentException('This user is not a member of the selected project.');
            }
            execute_sql(
                'INSERT INTO TASK_ASSIGNMENT (TaskID, UserID) VALUES (?, ?)',
                [$taskId, $userId]
            );
            redirect_with_message('assignments.php', 'Task assignment added.');
        }

        if ($action === 'remove') {
            $deleted = execute_sql(
                'DELETE FROM TASK_ASSIGNMENT WHERE TaskID = ? AND UserID = ?',
                [$taskId, $userId]
            );
            if ($deleted === 0) {
                throw new InvalidArgumentException('That task assignment does not exist.');
            }
            redirect_with_message('assignments.php', 'Task assignment removed.');
        }

        throw new InvalidArgumentException('Choose a valid assignment action.');
    } catch (Throwable $error) {
        $errorMessage = database_error_message($error);
    }
}

$tasks = [];
$users = [];
$assignments = [];
$loadError = null;
try {
    $tasks = fetch_all(
        'SELECT t.TaskID, t.Title, p.ProjectName
         FROM TASK t JOIN PROJECT p ON p.ProjectID = t.ProjectID
         ORDER BY p.ProjectName, t.Title'
    );
    $users = fetch_all(
        "SELECT UserID, CONCAT(FirstName, ' ', LastName) AS FullName
         FROM `USER` ORDER BY FirstName, LastName"
    );
    $assignments = fetch_all(
        "SELECT ta.TaskID, ta.UserID, ta.AssignedDate, t.Title, p.ProjectName,
                CONCAT(u.FirstName, ' ', u.LastName) AS FullName
         FROM TASK_ASSIGNMENT ta
         JOIN TASK t ON t.TaskID = ta.TaskID
         JOIN PROJECT p ON p.ProjectID = t.ProjectID
         JOIN `USER` u ON u.UserID = ta.UserID
         ORDER BY p.ProjectName, t.Title, u.FirstName, u.LastName"
    );
} catch (Throwable $error) {
    $loadError = database_error_message($error);
}

require __DIR__ . '/includes/header.php';
?>
<h1>Task Assignments</h1>
<p>Tasks can only be assigned to users who belong to the task's project.</p>

<?php if ($errorMessage !== null): ?>
    <div class="message error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>
<?php if ($loadError !== null): ?>
    <div class="message error" role="alert"><?= e($loadError) ?></div>
<?php else: ?>
    <section>
        <h2>Add assignment</h2>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <label for="task_id">Task</label>
            <select id="task_id" name="task_id" required>
                <option value="">Select a task</option>
                <?php foreach ($tasks as $task): ?>
                    <option value="<?= e($task['TaskID']) ?>">
                        #<?= e($task['TaskID']) ?> - <?= e($task['ProjectName']) ?>: <?= e($task['Title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="user_id">User</label>
            <select id="user_id" name="user_id" required>
                <option value="">Select a user</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= e($user['UserID']) ?>"><?= e($user['FullName']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Assign task</button>
        </form>
    </section>

    <section>
        <h2>Current assignments</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Project</th><th>Task</th><th>Assigned member</th><th>Assigned date</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><?= e($assignment['ProjectName']) ?></td>
                        <td>#<?= e($assignment['TaskID']) ?> - <?= e($assignment['Title']) ?></td>
                        <td><?= e($assignment['FullName']) ?></td>
                        <td><?= e($assignment['AssignedDate']) ?></td>
                        <td>
                            <form method="post" class="inline-form" data-confirm="Remove this task assignment?">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="task_id" value="<?= e($assignment['TaskID']) ?>">
                                <input type="hidden" name="user_id" value="<?= e($assignment['UserID']) ?>">
                                <button type="submit" class="danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>


<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Project Members';
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = post_string('action');
        $projectId = post_int('project_id');
        $userId = post_int('user_id');

        if ($projectId === null || !record_exists('PROJECT', 'ProjectID', $projectId)) {
            throw new InvalidArgumentException('Selected project does not exist.');
        }
        if ($userId === null || !record_exists('USER', 'UserID', $userId)) {
            throw new InvalidArgumentException('Selected user does not exist.');
        }

        if ($action === 'save') {
            $role = post_string('project_role');
            if (!valid_choice($role, ['Manager', 'Member'])) {
                throw new InvalidArgumentException('Select a valid project role.');
            }

            execute_sql(
                'INSERT INTO PROJECT_MEMBER (UserID, ProjectID, ProjectRole)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE ProjectRole = VALUES(ProjectRole)',
                [$userId, $projectId, $role]
            );
            redirect_with_message('members.php', 'Project membership saved.');
        }

        if ($action === 'remove') {
            if (!membership_exists($userId, $projectId)) {
                throw new InvalidArgumentException('That project membership does not exist.');
            }

            $connection = db();
            $connection->beginTransaction();
            try {
                execute_sql(
                    'DELETE ta FROM TASK_ASSIGNMENT ta
                     JOIN TASK t ON t.TaskID = ta.TaskID
                     WHERE ta.UserID = ? AND t.ProjectID = ?',
                    [$userId, $projectId]
                );
                execute_sql(
                    'UPDATE DASHBOARD_PREFERENCE
                     SET DefaultProjectID = NULL
                     WHERE UserID = ? AND DefaultProjectID = ?',
                    [$userId, $projectId]
                );
                execute_sql(
                    'DELETE FROM PROJECT_MEMBER WHERE UserID = ? AND ProjectID = ?',
                    [$userId, $projectId]
                );
                $connection->commit();
            } catch (Throwable $error) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                throw $error;
            }

            redirect_with_message(
                'members.php',
                'Project member removed. Their assignments in that project were also removed.'
            );
        }

        throw new InvalidArgumentException('Choose a valid membership action.');
    } catch (Throwable $error) {
        $errorMessage = database_error_message($error);
    }
}

$projects = [];
$users = [];
$members = [];
$loadError = null;
try {
    $projects = fetch_all('SELECT ProjectID, ProjectName FROM PROJECT ORDER BY ProjectName');
    $users = fetch_all(
        "SELECT UserID, CONCAT(FirstName, ' ', LastName) AS FullName, Email
         FROM `USER` ORDER BY FirstName, LastName"
    );
    $members = fetch_all(
        "SELECT pm.ProjectID, p.ProjectName, pm.UserID,
                CONCAT(u.FirstName, ' ', u.LastName) AS FullName,
                u.Email, pm.ProjectRole
         FROM PROJECT_MEMBER pm
         JOIN PROJECT p ON p.ProjectID = pm.ProjectID
         JOIN `USER` u ON u.UserID = pm.UserID
         ORDER BY p.ProjectName, pm.ProjectRole, u.FirstName, u.LastName"
    );
} catch (Throwable $error) {
    $loadError = database_error_message($error);
}

require __DIR__ . '/includes/header.php';
?>
<h1>Project Members</h1>
<p>Add a user to a project, change their project role, or remove the membership.</p>

<?php if ($errorMessage !== null): ?>
    <div class="message error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>
<?php if ($loadError !== null): ?>
    <div class="message error" role="alert"><?= e($loadError) ?></div>
<?php else: ?>
    <section>
        <h2>Add or update a member</h2>
        <form method="post">
            <input type="hidden" name="action" value="save">
            <label for="project_id">Project</label>
            <select id="project_id" name="project_id" required>
                <option value="">Select a project</option>
                <?php foreach ($projects as $project): ?>
                    <option value="<?= e($project['ProjectID']) ?>"><?= e($project['ProjectName']) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="user_id">User</label>
            <select id="user_id" name="user_id" required>
                <option value="">Select a user</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= e($user['UserID']) ?>">
                        <?= e($user['FullName']) ?> (<?= e($user['Email']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="project_role">Project role</label>
            <select id="project_role" name="project_role" required>
                <option value="Member">Member</option>
                <option value="Manager">Manager</option>
            </select>
            <button type="submit">Save membership</button>
        </form>
    </section>

    <section>
        <h2>Current members</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>Project</th><th>Member</th><th>Email</th><th>Role</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><?= e($member['ProjectName']) ?></td>
                        <td><?= e($member['FullName']) ?></td>
                        <td><?= e($member['Email']) ?></td>
                        <td><?= e($member['ProjectRole']) ?></td>
                        <td>
                            <form method="post" class="inline-form" data-confirm="Remove this project member and their assignments in this project?">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="project_id" value="<?= e($member['ProjectID']) ?>">
                                <input type="hidden" name="user_id" value="<?= e($member['UserID']) ?>">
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


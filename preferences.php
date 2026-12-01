<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Dashboard Preferences';
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $userId = post_int('user_id');
        $sortOrder = post_string('task_sort_order');
        $showCompleted = isset($_POST['show_completed']) ? 1 : 0;
        $defaultProjectRaw = post_string('default_project_id');
        $defaultProjectId = null;

        if ($userId === null || !record_exists('USER', 'UserID', $userId)) {
            throw new InvalidArgumentException('Selected user does not exist.');
        }
        if (!valid_choice($sortOrder, ['DueDate', 'Priority', 'Title'])) {
            throw new InvalidArgumentException('Select a valid task sort order.');
        }
        if ($defaultProjectRaw !== '') {
            $validated = filter_var($defaultProjectRaw, FILTER_VALIDATE_INT);
            if ($validated === false || $validated < 1 || !record_exists('PROJECT', 'ProjectID', (int) $validated)) {
                throw new InvalidArgumentException('Selected default project does not exist.');
            }
            $defaultProjectId = (int) $validated;
            if (!membership_exists($userId, $defaultProjectId)) {
                throw new InvalidArgumentException('The default project must be one of this user\'s projects.');
            }
        }

        execute_sql(
            'INSERT INTO DASHBOARD_PREFERENCE
                (UserID, TaskSortOrder, ShowCompleted, DefaultProjectID)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                TaskSortOrder = VALUES(TaskSortOrder),
                ShowCompleted = VALUES(ShowCompleted),
                DefaultProjectID = VALUES(DefaultProjectID)',
            [$userId, $sortOrder, $showCompleted, $defaultProjectId]
        );
        redirect_with_message('preferences.php?user_id=' . $userId, 'Dashboard preferences saved.');
    } catch (Throwable $error) {
        $errorMessage = database_error_message($error);
    }
}

$selectedUserId = get_int('user_id');
$users = [];
$projects = [];
$preferences = [];
$selectedPreference = null;
$loadError = null;
try {
    $users = fetch_all(
        "SELECT UserID, CONCAT(FirstName, ' ', LastName) AS FullName
         FROM `USER` ORDER BY FirstName, LastName"
    );
    if ($selectedUserId === null && $users !== []) {
        $selectedUserId = (int) $users[0]['UserID'];
    }
    if ($selectedUserId !== null && !record_exists('USER', 'UserID', $selectedUserId)) {
        throw new InvalidArgumentException('Selected user does not exist.');
    }

    if ($selectedUserId !== null) {
        $projects = fetch_all(
            'SELECT p.ProjectID, p.ProjectName
             FROM PROJECT_MEMBER pm
             JOIN PROJECT p ON p.ProjectID = pm.ProjectID
             WHERE pm.UserID = ?
             ORDER BY p.ProjectName',
            [$selectedUserId]
        );
        $selectedPreference = fetch_one(
            'SELECT UserID, TaskSortOrder, ShowCompleted, DefaultProjectID
             FROM DASHBOARD_PREFERENCE WHERE UserID = ?',
            [$selectedUserId]
        );
    }

    $preferences = fetch_all(
        "SELECT dp.UserID, CONCAT(u.FirstName, ' ', u.LastName) AS FullName,
                dp.TaskSortOrder, dp.ShowCompleted, p.ProjectName AS DefaultProject
         FROM DASHBOARD_PREFERENCE dp
         JOIN `USER` u ON u.UserID = dp.UserID
         LEFT JOIN PROJECT p ON p.ProjectID = dp.DefaultProjectID
         ORDER BY u.FirstName, u.LastName"
    );
} catch (Throwable $error) {
    $loadError = database_error_message($error);
}

$currentSort = $selectedPreference['TaskSortOrder'] ?? 'DueDate';
$currentShowCompleted = (bool) ($selectedPreference['ShowCompleted'] ?? true);
$currentDefaultProject = $selectedPreference['DefaultProjectID'] ?? '';

require __DIR__ . '/includes/header.php';
?>
<h1>Dashboard Preferences</h1>
<p>Choose how each user's dashboard task list should be displayed.</p>

<?php if ($errorMessage !== null): ?>
    <div class="message error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>
<?php if ($loadError !== null): ?>
    <div class="message error" role="alert"><?= e($loadError) ?></div>
<?php else: ?>
    <form method="get" class="filter-form">
        <label for="user_filter">User</label>
        <select id="user_filter" name="user_id" required>
            <?php foreach ($users as $user): ?>
                <option value="<?= e($user['UserID']) ?>"<?= selected($selectedUserId, $user['UserID']) ?>>
                    <?= e($user['FullName']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Load preferences</button>
    </form>

    <?php if ($selectedUserId !== null): ?>
        <section>
            <h2>Edit preferences</h2>
            <form method="post">
                <input type="hidden" name="user_id" value="<?= e($selectedUserId) ?>">

                <label for="task_sort_order">Task sort order</label>
                <select id="task_sort_order" name="task_sort_order" required>
                    <option value="DueDate"<?= selected($currentSort, 'DueDate') ?>>Due date</option>
                    <option value="Priority"<?= selected($currentSort, 'Priority') ?>>Priority</option>
                    <option value="Title"<?= selected($currentSort, 'Title') ?>>Title</option>
                </select>

                <label class="checkbox-label">
                    <input type="checkbox" name="show_completed" value="1"<?= checked($currentShowCompleted) ?>>
                    Show completed tasks
                </label>

                <label for="default_project_id">Default project (optional)</label>
                <select id="default_project_id" name="default_project_id">
                    <option value="">No default project</option>
                    <?php foreach ($projects as $project): ?>
                        <option value="<?= e($project['ProjectID']) ?>"<?= selected($currentDefaultProject, $project['ProjectID']) ?>>
                            <?= e($project['ProjectName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Save preferences</button>
            </form>
        </section>
    <?php endif; ?>

    <section>
        <h2>Saved preferences</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>User</th><th>Sort order</th><th>Show completed</th><th>Default project</th></tr>
                </thead>
                <tbody>
                <?php foreach ($preferences as $preference): ?>
                    <tr>
                        <td><?= e($preference['FullName']) ?></td>
                        <td><?= e($preference['TaskSortOrder']) ?></td>
                        <td><?= (int) $preference['ShowCompleted'] === 1 ? 'Yes' : 'No' ?></td>
                        <td><?= e($preference['DefaultProject'] ?? 'None') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

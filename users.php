<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Users';
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $firstName = post_string('first_name');
        $lastName = post_string('last_name');
        $email = post_string('email');
        $password = (string) ($_POST['password'] ?? '');
        $role = post_string('role');

        if ($firstName === '') {
            throw new InvalidArgumentException('Please enter a first name.');
        }
        if ($lastName === '') {
            throw new InvalidArgumentException('Please enter a last name.');
        }
        if (strlen($firstName) > 80 || strlen($lastName) > 80) {
            throw new InvalidArgumentException('First and last names must be 80 characters or fewer.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            throw new InvalidArgumentException('Please enter a valid email address.');
        }
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters.');
        }
        if (!valid_choice($role, ['Admin', 'User'])) {
            throw new InvalidArgumentException('Select a valid user role.');
        }

        execute_sql(
            'INSERT INTO `USER` (FirstName, LastName, Email, Password, Role)
             VALUES (?, ?, ?, ?, ?)',
            [$firstName, $lastName, $email, password_hash($password, PASSWORD_DEFAULT), $role]
        );
        redirect_with_message('users.php', 'User created.');
    } catch (Throwable $error) {
        $errorMessage = database_error_message($error);
    }
}

$users = [];
$loadError = null;
try {
    $users = fetch_all(
        "SELECT u.UserID, u.FirstName, u.LastName, u.Email, u.Role,
                COUNT(DISTINCT pm.ProjectID) AS ProjectCount,
                COUNT(DISTINCT ta.TaskID) AS AssignmentCount
         FROM `USER` u
         LEFT JOIN PROJECT_MEMBER pm ON pm.UserID = u.UserID
         LEFT JOIN TASK_ASSIGNMENT ta ON ta.UserID = u.UserID
         GROUP BY u.UserID, u.FirstName, u.LastName, u.Email, u.Role
         ORDER BY u.FirstName, u.LastName"
    );
} catch (Throwable $error) {
    $loadError = database_error_message($error);
}

require __DIR__ . '/includes/header.php';
?>
<h1>Users</h1>
<p>Create users who can be added to projects and assigned tasks.</p>

<?php if ($errorMessage !== null): ?>
    <div class="message error" role="alert"><?= e($errorMessage) ?></div>
<?php endif; ?>
<?php if ($loadError !== null): ?>
    <div class="message error" role="alert"><?= e($loadError) ?></div>
<?php else: ?>
    <section>
        <h2>Create user</h2>
        <form method="post">
            <label for="first_name">First name</label>
            <input id="first_name" name="first_name" type="text" maxlength="80" required value="<?= e($_POST['first_name'] ?? '') ?>">

            <label for="last_name">Last name</label>
            <input id="last_name" name="last_name" type="text" maxlength="80" required value="<?= e($_POST['last_name'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="255" required value="<?= e($_POST['email'] ?? '') ?>">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">

            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="User"<?= selected($_POST['role'] ?? 'User', 'User') ?>>User</option>
                <option value="Admin"<?= selected($_POST['role'] ?? '', 'Admin') ?>>Admin</option>
            </select>
            <button type="submit">Create user</button>
        </form>
    </section>

    <section>
        <h2>Current users</h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Projects</th><th>Assignments</th></tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['UserID']) ?></td>
                        <td><?= e($user['FirstName']) ?> <?= e($user['LastName']) ?></td>
                        <td><?= e($user['Email']) ?></td>
                        <td><?= e($user['Role']) ?></td>
                        <td><?= e($user['ProjectCount']) ?></td>
                        <td><?= e($user['AssignmentCount']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>


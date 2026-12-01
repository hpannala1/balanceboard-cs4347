<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Projects';
$error = '';
$editProject = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_string('action');
    $projectId = post_int('project_id');
    $name = post_string('project_name');
    $description = post_string('description');
    $status = post_string('status');

    try {
        if ($action === 'delete') {
            if ($projectId === null || !record_exists('PROJECT', 'ProjectID', $projectId)) {
                throw new InvalidArgumentException('Selected project does not exist.');
            }
            execute_sql('DELETE FROM PROJECT WHERE ProjectID = ?', [$projectId]);
            redirect_with_message('projects.php', 'Project and its related tasks were deleted.');
        }

        if ($name === '') {
            throw new InvalidArgumentException('Please enter a project name.');
        }
        if (strlen($name) > 150) {
            throw new InvalidArgumentException('Project name must be 150 characters or fewer.');
        }
        if (!valid_choice($status, ['Active', 'Completed', 'Archived'])) {
            throw new InvalidArgumentException('Please choose a valid project status.');
        }

        if ($action === 'create') {
            execute_sql(
                'INSERT INTO PROJECT (ProjectName, Description, Status) VALUES (?, ?, ?)',
                [$name, $description === '' ? null : $description, $status]
            );
            redirect_with_message('projects.php', 'Project created successfully.');
        }

        if ($action === 'update') {
            if ($projectId === null || !record_exists('PROJECT', 'ProjectID', $projectId)) {
                throw new InvalidArgumentException('Selected project does not exist.');
            }
            execute_sql(
                'UPDATE PROJECT SET ProjectName = ?, Description = ?, Status = ? WHERE ProjectID = ?',
                [$name, $description === '' ? null : $description, $status, $projectId]
            );
            redirect_with_message('projects.php', 'Project updated successfully.');
        }

        throw new InvalidArgumentException('Unknown project operation.');
    } catch (Throwable $exception) {
        $error = database_error_message($exception);
        if ($projectId !== null) {
            $editProject = [
                'ProjectID' => $projectId,
                'ProjectName' => $name,
                'Description' => $description,
                'Status' => $status,
            ];
        }
    }
}

try {
    $editId = get_int('edit');
    if ($editProject === null && $editId !== null) {
        $editProject = fetch_one('SELECT * FROM PROJECT WHERE ProjectID = ?', [$editId]);
        if ($editProject === null) {
            $error = 'Selected project does not exist.';
        }
    }

    $projects = fetch_all(
        "SELECT p.ProjectID, p.ProjectName, p.Description, p.Status, p.CreatedDate,
                COUNT(DISTINCT pm.UserID) AS MemberCount,
                COUNT(DISTINCT t.TaskID) AS TaskCount
         FROM PROJECT p
         LEFT JOIN PROJECT_MEMBER pm ON pm.ProjectID = p.ProjectID
         LEFT JOIN TASK t ON t.ProjectID = p.ProjectID
         GROUP BY p.ProjectID, p.ProjectName, p.Description, p.Status, p.CreatedDate
         ORDER BY p.ProjectName"
    );
} catch (Throwable $exception) {
    $projects = [];
    $error = database_error_message($exception);
}

require __DIR__ . '/includes/header.php';
$formProject = $editProject ?? ['ProjectID' => '', 'ProjectName' => '', 'Description' => '', 'Status' => 'Active'];
?>
<div class="page-heading">
    <div><h1>Projects</h1><p>Create, edit, review, and delete project records.</p></div>
    <?php if ($editProject !== null): ?><a class="button secondary" href="projects.php">Create a new project</a><?php endif; ?>
</div>

<?php if ($error !== ''): ?><div class="message error" role="alert"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
    <h2><?= $editProject === null ? 'Create project' : 'Edit project #' . e($formProject['ProjectID']) ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="<?= $editProject === null ? 'create' : 'update' ?>">
        <input type="hidden" name="project_id" value="<?= e($formProject['ProjectID']) ?>">
        <div>
            <label for="project_name">Project name</label>
            <input id="project_name" name="project_name" maxlength="150" required value="<?= e($formProject['ProjectName']) ?>">
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <?php foreach (['Active', 'Completed', 'Archived'] as $option): ?>
                    <option<?= selected($formProject['Status'], $option) ?>><?= e($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="full">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e($formProject['Description']) ?></textarea>
        </div>
        <div class="full actions"><button type="submit"><?= $editProject === null ? 'Create project' : 'Save changes' ?></button></div>
    </form>
</section>

<section class="panel">
    <h2>Project records</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Project</th><th>Status</th><th>Members</th><th>Tasks</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($projects === []): ?><tr><td colspan="7">No projects found.</td></tr><?php endif; ?>
            <?php foreach ($projects as $project): ?>
                <tr>
                    <td><?= e($project['ProjectID']) ?></td>
                    <td><strong><?= e($project['ProjectName']) ?></strong><br><small><?= e($project['Description'] ?: 'No description') ?></small></td>
                    <td><span class="status"><?= e($project['Status']) ?></span></td>
                    <td><?= e($project['MemberCount']) ?></td>
                    <td><a href="results.php?project_id=<?= e($project['ProjectID']) ?>"><?= e($project['TaskCount']) ?></a></td>
                    <td><?= e($project['CreatedDate']) ?></td>
                    <td class="row-actions">
                        <a class="button small secondary" href="projects.php?edit=<?= e($project['ProjectID']) ?>">Edit</a>
                        <form method="post" class="inline" data-confirm="Delete this project and all of its tasks, memberships, and assignments?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="project_id" value="<?= e($project['ProjectID']) ?>">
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

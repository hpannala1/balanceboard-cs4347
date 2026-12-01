# BalanceBoard live demonstration

Target duration: 20 minutes on December 1, 2026. Start MySQL and PHP before screen sharing. Keep the slide deck, dashboard, Project Tasks page, Workload page, and both Assignment 5 pages open in separate tabs.

## Before the call

1. Restore the dummy dataset:

   ```powershell
   .\scripts\reset-database.ps1
   ```

2. Start the site with `.\scripts\start-app.ps1`.
3. Confirm the dashboard loads and the default view shows Sofia Ramirez, Website Redesign, and the task `Optimize image loading`.
4. Open both SQL injection pages and confirm the normal test returns 2 rows on each.
5. Do not create the rehearsal task until the live CRUD segment.

## 0:00-4:00 - project overview

Present the existing BalanceBoard slides. Explain that the application stores users, projects, memberships, tasks, assignments, and preferences in six normalized MySQL tables.

Suggested speaker: Daeve Shah.

## 4:00-12:00 - BalanceBoard application

### 4. Create a demonstration task - Harihar - 1 minute

> “I’ll start by creating a high-priority task for Website Redesign and assigning it to Sofia.”

1. Click **Manage Tasks**.
2. In **Create task**, enter:
   - Project: `Website Redesign`
   - Task title: `Phase 4 Demo Task`
   - Category: `Testing`
   - Due date: `2026-12-03`
   - Priority: `High`
   - Status: `To Do`
   - Assignee: `Sofia Ramirez`
3. Click **Create task**.
4. Confirm the message `Task created successfully.`

### 5. Read the new task - Harihar - 45 seconds

> “Now I’ll find that task in Project Tasks and check that its details were saved.”

1. Click **Project Tasks**.
2. Set Project to `Website Redesign`, Category to `Testing`, and Assignee to `Sofia Ramirez`.
3. Click **Apply filters**.
4. Point out the title, project, assignee, `To Do` status, `High` priority, and `2026-12-03` due date. State that the row was read back from MySQL.

### 6. Update the task - Harihar - 1 minute

> “I’ll mark the task complete and check that the new status appears in the report.”

1. Click **Manage Tasks** and find `Phase 4 Demo Task` near the top of **Task records**.
2. Click **Edit / view**.
3. Change Status from `To Do` to `Completed`.
4. Click **Save task and assignments** and confirm `Task updated successfully.`
5. Return to **Project Tasks**, reapply the Website Redesign / Testing / Sofia filters, and verify the status is `Completed`.
6. If time permits, open **Dashboard**, select Sofia Ramirez and Website Redesign, and point out that project progress is now 6 of 9 tasks, or 67%.

### 7. Delete the demonstration task - Harihar - 45 seconds

> “I’ll remove the demo task and check that it disappears from the task list.”

1. Click **Manage Tasks** and find `Phase 4 Demo Task`.
2. Click **Delete**, then confirm the prompt.
3. Confirm `Task deleted successfully.`
4. Show that `Phase 4 Demo Task` is no longer in **Task records**. If desired, open **Project Tasks**, filter by Website Redesign and Sofia Ramirez, and confirm the title is absent.
5. The Website Redesign project is back to 8 tasks and 63% completion.

### 8. Demonstrate input validation - Risha - 1 minute

> “Let’s see how the form responds when I try to save a task without a title.”

1. Click **Manage Tasks**.
2. In **Create task**, choose Website Redesign but leave **Task title** empty.
3. Click **Create task**.
4. Point out the required-field validation message and explain that the invalid task was not inserted.

### 9. Demonstrate workload analysis - Risha - 1 minute

> “Let’s look at how many open and overdue tasks each Website Redesign team member has.”

1. Click **Workload**.
2. Select `Website Redesign` and click **Apply filter**.
3. Point out the Assigned, Open, and Overdue columns. For example, Sofia Ramirez has 2 assigned, 1 open, and 1 overdue task in the restored dataset.
4. Explain: "The report joins project members, task assignments, and tasks, then calculates the counts for each member."

## 12:00-16:00 - Assignment 5 SQL injection

### 10. Demonstrate the vulnerable SELECT - Raahil - 1-2 minutes

> “I’ll start with Part A, which inserts form values directly into the SQL query.”

1. Open **Part A: Vulnerable**.
2. Run the normal input: `Website Redesign` / `To Do` / `Frontend`. Show **2 matching records**.
3. Run the incorrect input: `Website Redesign` / `Completed` / `NotARealCategory`. Show **0 matching records**.
4. Run the injection input: `a' OR 1=1 #` / `Completed` / `NotARealCategory`. Show **36 matching records**.
5. Point to **Constructed SELECT query** and say: "Part A concatenates input into the SQL query. The payload changes the WHERE clause, and the hash comments out the remaining filters."

### 11. Demonstrate the prepared-statement solution - Raahil - 1-2 minutes

> “In Part B, I’ll show how a prepared statement keeps the SQL query separate from the form values.”

1. Click **Part B: Prepared**.
2. Run `a' OR 1=1 #` / `Completed` / `NotARealCategory` again.
3. Show **0 matching records**.
4. Point to **Prepared SQL template** and **Bound parameter values**.
5. Say: "Part B separates the SQL template from the values. MySQL treats the same payload as text, so it cannot change the query."

## 16:00-20:00 - questions and buffer

Keep all six members on camera and ready to answer one area:

- Daeve Shah: project goals and schema
- Jasjot Singh: dashboard and project progress
- Saharsh Vaka: task creation and reads
- Harihar Pannala: updates, deletes, and validation
- Risha Mothukuru: workload and filters
- Raahil Shaik: Assignment 5 and prepared statements

## Contingency checklist

- If a page stops responding, keep the browser open and restart only `scripts/start-app.ps1`.
- If MySQL is unavailable, verify the service first; do not edit credentials on screen.
- If rehearsal data is inconsistent, run the reset script and restart the CRUD sequence.
- If `#` does not reach PHP, submit through the form rather than typing a raw URL.
- Never expose `config/database.php` or `readonly_config.php` during screen sharing.

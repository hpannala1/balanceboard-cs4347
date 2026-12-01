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

1. **Dashboard (Jasjot Singh):** show the default assigned task, overdue section, and Website Redesign progress. State that the values come from MySQL joins and aggregate queries.
2. **Create (Saharsh Vaka):** open Manage Tasks and enter:
   - Project: `CS 4347 Team Project`
   - Title: `DEMO - Verify CRUD`
   - Category: `Testing`
   - Priority: `Medium`
   - Status: `To Do`
   - Due date: `2026-12-03`
   - Assignee: `Sofia Ramirez`
3. **Read (Saharsh Vaka):** open Project Tasks. Filter project to `CS 4347 Team Project` and category to `Testing`. Point to the new task and Sofia's assignment.
4. **Update (Harihar Pannala):** open the task, change status to `In Progress` and priority to `High`, save, and return to the filtered report. Confirm both values changed.
5. **Validation (Harihar Pannala):** start a new task, select the project, leave the title blank, and submit. Show `Please enter a task title.` No row is inserted.
6. **Report (Risha Mothukuru):** open Workload, select `CS 4347 Team Project`, and explain the open and overdue counts.
7. **Delete (Harihar Pannala):** return to Manage Tasks, find `DEMO - Verify CRUD`, click Delete, confirm, and show that the filtered report no longer contains it.

If the TA redirects the demo, prioritize create, read, update, delete, one validation error, and one aggregate report.

## 12:00-16:00 - Assignment 5 SQL injection

Suggested speaker: Raahil Shaik. Use the same inputs on both pages.

### Part A - intentionally vulnerable SELECT

1. Normal: `Website Redesign` / `To Do` / `Frontend` -> **2 rows**.
2. Incorrect: `Website Redesign` / `Completed` / `NotARealCategory` -> **0 rows**.
3. Injection: `a' OR 1=1 #` / `Completed` / `NotARealCategory` -> **36 rows**.
4. Point to the displayed SQL. Explain: "Part A directly concatenates input into the SQL query. The injected OR condition becomes true and the hash character comments out the remaining filters."

Optional comment-only example if time permits: `Website Redesign' #` with the same incorrect status and category returns all **8** Website Redesign tasks.

### Part B - prepared statement

1. Repeat the normal test -> **2 rows**.
2. Repeat the incorrect test -> **0 rows**.
3. Repeat `a' OR 1=1 #` -> **0 rows**.
4. Point to the query template and bound values. Explain: "Part B sends the SQL template and values separately. MySQL treats the payload as text, so it cannot change the WHERE clause."

The Assignment 5 account should have `SELECT` only. The regular BalanceBoard pages remain prepared-statement based.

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

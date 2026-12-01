# BalanceBoard - CS 4347 Group 12

BalanceBoard is a small database-backed project and workload manager for the CS 4347 Database Systems demonstration. It uses the six-table 3NF schema supplied in Phase 3 and provides PHP pages for projects, tasks, assignments, membership, reports, and dashboard preferences.

The intentionally vulnerable Assignment 5 pages are isolated in `sql_injection_demo/`. Never publish that folder or use it with non-dummy data.

## Technology

- MySQL Community Server 8.4 LTS
- PHP 8.2 or newer with PDO MySQL
- Plain HTML, CSS, and minimal JavaScript

MariaDB is not used or supported as the project database.

## 1. Prerequisites on Windows

Install MySQL Community Server 8.4 LTS and PHP. Confirm both commands work in a new PowerShell window:

```powershell
mysql --version
php --version
php -m | Select-String pdo_mysql
```

If `pdo_mysql` is missing but your PHP folder contains `ext\php_pdo_mysql.dll`, `scripts/start-app.ps1` enables it for the local server process.

## 2. Create and load the database

Open PowerShell in the repository root. The following commands prompt for the MySQL root password and load only the local database named `balanceboard`:

```powershell
mysql -u root -p --execute="SOURCE create.sql;"
mysql --local-infile=1 -u root -p --execute="SOURCE load.sql;"
```

Expected seed counts are 15 users, 6 projects, 27 memberships, 36 tasks, 56 assignments, and 13 preference rows.

If `LOAD DATA LOCAL INFILE` is disabled, start the client with `--local-infile=1` and ensure the server setting `local_infile` is enabled.

## 3. Configure the application

```powershell
Copy-Item config\database.example.php config\database.php
```

Edit `config/database.php` with the host, port, database, username, and password for your local MySQL server. This file is ignored by Git. Use a local application user with `SELECT`, `INSERT`, `UPDATE`, and `DELETE` privileges on `balanceboard.*` when possible.

## 4. Start BalanceBoard

```powershell
.\scripts\start-app.ps1
```

Open [http://127.0.0.1:8000/index.php](http://127.0.0.1:8000/index.php). To use another port:

```powershell
.\scripts\start-app.ps1 -Port 8080
```

## Features and CRUD rehearsal

- Dashboard: assigned tasks, upcoming/overdue deadlines, and project progress.
- Projects: create, read, edit, and delete, with confirmation and cascade behavior.
- Tasks: create, read, edit, and delete; only project members can be assigned.
- Project task report: filters for project, status, category, and assignee.
- Workload report: assigned, open, and overdue counts by member.
- Memberships, assignments, users, and dashboard preferences are stored in MySQL.
- Backend validation rejects missing fields, invalid IDs or enum values, duplicate email addresses, invalid dates, and ineligible assignments.

For a deterministic CRUD demo, follow `DEMO.md`. Create a temporary task named `DEMO - Verify CRUD`, view it in Project Tasks, update it, then delete it.

## Assignment 5 SQL injection demonstration

Optional but recommended: create a local read-only account for the demo. Replace the example password and then copy the ignored configuration file:

```sql
CREATE USER IF NOT EXISTS 'balanceboard_demo'@'127.0.0.1' IDENTIFIED BY 'choose-a-local-password';
GRANT SELECT ON balanceboard.* TO 'balanceboard_demo'@'127.0.0.1';
FLUSH PRIVILEGES;
```

```powershell
Copy-Item sql_injection_demo\readonly_config.example.php sql_injection_demo\readonly_config.php
```

Open these local-only pages:

- Part A: `http://127.0.0.1:8000/sql_injection_demo/vulnerable.php`
- Part B: `http://127.0.0.1:8000/sql_injection_demo/secure.php`

Run the same inputs on both pages:

| Scenario | Project name | Status | Category | Part A | Part B |
| --- | --- | --- | --- | ---: | ---: |
| Normal | `Website Redesign` | `To Do` | `Frontend` | 2 | 2 |
| Incorrect | `Website Redesign` | `Completed` | `NotARealCategory` | 0 | 0 |
| Always-true injection | `a' OR 1=1 #` | `Completed` | `NotARealCategory` | 36 | 0 |
| Optional comment bypass | `Website Redesign' #` | `Completed` | `NotARealCategory` | 8 | 0 |

Submit through the HTML form so the browser encodes `#` correctly. Part A displays the concatenated query. Part B displays the fixed query template and bound values.

## Restore the dummy data

Reset before each rehearsal and immediately before the live demo:

```powershell
.\scripts\reset-database.ps1
```

The script explicitly warns that it replaces the local `balanceboard` database and asks you to type `RESET`. It does not target any other database. Use `-NoPassword` only for a disposable local MySQL instance configured without a password.

## Troubleshooting

- **Database configuration is missing:** copy the example file as shown in step 3.
- **Could not find driver:** enable the PHP `pdo_mysql` extension.
- **Connection refused:** verify MySQL is running and that the configured host and port match it.
- **Local infile error:** enable `local_infile` on the server and use `mysql --local-infile=1`.
- **Assignment rejected:** add the user to the task's project before assigning the task.
- **Injection payload returns an SQL error:** type the payload in the form exactly, including the space before `#`.


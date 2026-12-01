# Assignment 5 SQL injection demonstration

This folder is a separate, localhost-only classroom demonstration. It is not part of the regular BalanceBoard query flow and must never be deployed publicly.

## Pages

- `vulnerable.php`: Part A deliberately concatenates inputs into a single SELECT statement.
- `secure.php`: Part B runs the same SELECT with named PDO parameters.

Both pages use the same fields, output columns, seed records, and three test cases. The code blocks data-changing keywords, semicolons, and UNION payloads. The pages also refuse non-local requests.

## Recommended read-only account

Run these commands in MySQL as an administrator, replacing the example password:

```sql
CREATE USER IF NOT EXISTS 'balanceboard_demo'@'127.0.0.1' IDENTIFIED BY 'replace-with-local-password';
GRANT SELECT ON balanceboard.* TO 'balanceboard_demo'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Copy `readonly_config.example.php` to `readonly_config.php` and enter that local account's password. The copied file is ignored by Git. If the file is absent, the demo falls back to the main local BalanceBoard connection and displays a warning.

## Exact tests with the supplied seed data

| Test | Project name | Status | Category | Vulnerable result | Secure result |
| --- | --- | --- | --- | ---: | ---: |
| Normal | `Website Redesign` | `To Do` | `Frontend` | 2 | 2 |
| Incorrect | `Website Redesign` | `Completed` | `NotARealCategory` | 0 | 0 |
| Injection | `a' OR 1=1 #` | `Completed` | `NotARealCategory` | 36 | 0 |
| Optional comment bypass | `Website Redesign' #` | `Completed` | `NotARealCategory` | 8 | 0 |

The vulnerable query is intentionally kept on one physical line. In MySQL, `#` comments through the end of that line, so the injection makes the WHERE condition true and removes the remaining filters. The secure page binds the same string as a literal project name.

If the seed data changes, restore it with `create.sql` followed by `load.sql` before rehearsing and verify the counts again.

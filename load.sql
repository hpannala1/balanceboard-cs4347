-- BalanceBoard (CS 4347, Group 12)
-- load.sql: loads the comma-delimited data files into the tables (MySQL)
-- Run from the folder that holds the data files, after create.sql:
--   mysql --local-infile=1 -u root -p < load.sql
-- Each file has a header row (skipped). \N in a file means NULL.
-- Parent tables are loaded before child tables so foreign keys are satisfied.

USE balanceboard;
SET GLOBAL local_infile = 1;

LOAD DATA LOCAL INFILE 'data/user.csv'
INTO TABLE `USER`
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(UserID, FirstName, LastName, Email, Password, Role);

LOAD DATA LOCAL INFILE 'data/project.csv'
INTO TABLE PROJECT
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ProjectID, ProjectName, Description, Status, CreatedDate);

LOAD DATA LOCAL INFILE 'data/project_member.csv'
INTO TABLE PROJECT_MEMBER
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(UserID, ProjectID, ProjectRole);

LOAD DATA LOCAL INFILE 'data/task.csv'
INTO TABLE TASK
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TaskID, ProjectID, Title, Description, Category, Priority, Status, DueDate);

LOAD DATA LOCAL INFILE 'data/task_assignment.csv'
INTO TABLE TASK_ASSIGNMENT
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TaskID, UserID, AssignedDate);

LOAD DATA LOCAL INFILE 'data/dashboard_preference.csv'
INTO TABLE DASHBOARD_PREFERENCE
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(UserID, TaskSortOrder, ShowCompleted, DefaultProjectID);

-- Quick check: row count in each table
SELECT 'USER' AS TableName, COUNT(*) AS NumRows FROM `USER`
UNION ALL SELECT 'PROJECT', COUNT(*) FROM PROJECT
UNION ALL SELECT 'PROJECT_MEMBER', COUNT(*) FROM PROJECT_MEMBER
UNION ALL SELECT 'TASK', COUNT(*) FROM TASK
UNION ALL SELECT 'TASK_ASSIGNMENT', COUNT(*) FROM TASK_ASSIGNMENT
UNION ALL SELECT 'DASHBOARD_PREFERENCE', COUNT(*) FROM DASHBOARD_PREFERENCE;

-- BalanceBoard (CS 4347, Group 12)
-- create.sql: creates all six tables of the final 3NF schema (MySQL)

DROP DATABASE IF EXISTS balanceboard;
CREATE DATABASE balanceboard;
USE balanceboard;

-- USER is a keyword in MySQL, so it is written in backticks.
CREATE TABLE `USER` (
    UserID      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    FirstName   VARCHAR(80)   NOT NULL,
    LastName    VARCHAR(80)   NOT NULL,
    Email       VARCHAR(255)  NOT NULL,
    Password    VARCHAR(255)  NOT NULL,
    Role        VARCHAR(30)   NOT NULL DEFAULT 'User',
    PRIMARY KEY (UserID),
    UNIQUE (Email),
    CHECK (Role IN ('Admin', 'User'))
);

CREATE TABLE PROJECT (
    ProjectID    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    ProjectName  VARCHAR(150)  NOT NULL,
    Description  TEXT          NULL,
    Status       VARCHAR(30)   NOT NULL DEFAULT 'Active',
    CreatedDate  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ProjectID),
    CHECK (Status IN ('Active', 'Completed', 'Archived'))
);

CREATE TABLE PROJECT_MEMBER (
    UserID       INT UNSIGNED  NOT NULL,
    ProjectID    INT UNSIGNED  NOT NULL,
    ProjectRole  VARCHAR(30)   NOT NULL DEFAULT 'Member',
    PRIMARY KEY (UserID, ProjectID),
    FOREIGN KEY (UserID)    REFERENCES `USER`(UserID)     ON DELETE CASCADE,
    FOREIGN KEY (ProjectID) REFERENCES PROJECT(ProjectID) ON DELETE CASCADE,
    CHECK (ProjectRole IN ('Manager', 'Member'))
);

CREATE TABLE TASK (
    TaskID       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    ProjectID    INT UNSIGNED  NOT NULL,
    Title        VARCHAR(200)  NOT NULL,
    Description  TEXT          NULL,
    Category     VARCHAR(50)   NULL,
    Priority     VARCHAR(20)   NOT NULL DEFAULT 'Medium',
    Status       VARCHAR(30)   NOT NULL DEFAULT 'To Do',
    DueDate      DATE          NULL,
    PRIMARY KEY (TaskID),
    FOREIGN KEY (ProjectID) REFERENCES PROJECT(ProjectID) ON DELETE CASCADE,
    CHECK (Priority IN ('Low', 'Medium', 'High')),
    CHECK (Status IN ('To Do', 'In Progress', 'Completed'))
);

CREATE TABLE TASK_ASSIGNMENT (
    TaskID        INT UNSIGNED  NOT NULL,
    UserID        INT UNSIGNED  NOT NULL,
    AssignedDate  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (TaskID, UserID),
    FOREIGN KEY (TaskID) REFERENCES TASK(TaskID)   ON DELETE CASCADE,
    FOREIGN KEY (UserID) REFERENCES `USER`(UserID) ON DELETE CASCADE
);

CREATE TABLE DASHBOARD_PREFERENCE (
    UserID            INT UNSIGNED  NOT NULL,
    TaskSortOrder     VARCHAR(30)   NOT NULL DEFAULT 'DueDate',
    ShowCompleted     BOOLEAN       NOT NULL DEFAULT TRUE,
    DefaultProjectID  INT UNSIGNED  NULL,
    PRIMARY KEY (UserID),
    FOREIGN KEY (UserID)           REFERENCES `USER`(UserID)     ON DELETE CASCADE,
    FOREIGN KEY (DefaultProjectID) REFERENCES PROJECT(ProjectID) ON DELETE SET NULL,
    CHECK (TaskSortOrder IN ('DueDate', 'Priority', 'Title'))
);

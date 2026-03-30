-- ============================================================
-- FILE: setup.sql
-- PURPOSE: Run this once in Azure Data Studio to prepare the
--          EmpDeptDB database for the Lab 10 project.
--
-- Run each block one at a time if you face any errors.
-- ============================================================

USE EmpDeptDB;
GO

-- Create DEPT table if it doesn't exist
IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'DEPT')
BEGIN
    CREATE TABLE DEPT (
        DEPTNO INT PRIMARY KEY,
        DNAME  VARCHAR(50) NOT NULL,
        LOC    VARCHAR(50)
    );
    PRINT 'DEPT table created.';
END
GO

-- Insert sample departments
IF NOT EXISTS (SELECT 1 FROM DEPT)
BEGIN
    INSERT INTO DEPT VALUES (10, 'ACCOUNTING', 'NEW YORK');
    INSERT INTO DEPT VALUES (20, 'RESEARCH',   'DALLAS');
    INSERT INTO DEPT VALUES (30, 'SALES',      'CHICAGO');
    INSERT INTO DEPT VALUES (40, 'OPERATIONS', 'BOSTON');
    PRINT 'Sample departments inserted.';
END
GO

-- Create EMP table if it doesn't exist
IF NOT EXISTS (SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'EMP')
BEGIN
    CREATE TABLE EMP (
        EMPNO  INT PRIMARY KEY,
        ENAME  VARCHAR(50),
        JOB    VARCHAR(50),
        MGR    INT,
        SAL    DECIMAL(10,2),
        COMM   DECIMAL(10,2),
        DEPTNO INT REFERENCES DEPT(DEPTNO)
    );
    PRINT 'EMP table created.';
END
GO

-- Insert sample employees (only if table is empty)
IF NOT EXISTS (SELECT 1 FROM EMP)
BEGIN
    INSERT INTO EMP VALUES (7499, 'ALLEN',  'SALESMAN',  7698, 1600, 300,  30);
    INSERT INTO EMP VALUES (7521, 'WARD',   'SALESMAN',  7698, 1250, 500,  30);
    INSERT INTO EMP VALUES (7566, 'JONES',  'MANAGER',   7839, 2975, NULL, 20);
    INSERT INTO EMP VALUES (7654, 'MARTIN', 'SALESMAN',  7698, 1250, 1400, 30);
    INSERT INTO EMP VALUES (7698, 'BLAKE',  'MANAGER',   7839, 2850, NULL, 30);
    INSERT INTO EMP VALUES (7782, 'CLARK',  'MANAGER',   7839, 2450, NULL, 10);
    INSERT INTO EMP VALUES (7788, 'SCOTT',  'ANALYST',   7566, 3000, NULL, 20);
    INSERT INTO EMP VALUES (7839, 'KING',   'PRESIDENT', NULL, 5000, NULL, 10);
    PRINT 'Sample employees inserted.';
END
GO

PRINT 'Setup complete! You can now run the PHP project.';

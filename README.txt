===================================================
  Lab 10 — Employee-Department Management System
  README / Setup Guide
===================================================

STEP 1 — Run the SQL setup
---------------------------
Open Azure Data Studio → connect to DESKTOP-EDSR6CM
Open setup.sql → press F5 (Execute)
This creates DEPT and EMP tables with sample data.

STEP 2 — Copy files to XAMPP
------------------------------
Copy the entire lab10 folder to:
  C:\xampp\htdocs\lab10\

Your folder should look like:
  C:\xampp\htdocs\lab10\
      index.php
      db_connect.php
      Employee.php
      Department.php
      setup.sql
      README.txt

STEP 3 — Start XAMPP Apache
-----------------------------
Open XAMPP Control Panel → Start Apache

STEP 4 — Open in Browser
--------------------------
Go to: http://localhost/lab10/

===================================================
  Files Explained
===================================================

db_connect.php   — Database connection function
Employee.php     — Employee class (OOP, all CRUD)
Department.php   — Department class (OOP, all CRUD)
index.php        — Main UI + action handler

===================================================
  Features Implemented
===================================================

✓ Table Viewer (dropdown → any table)
✓ Full Join View (EMP LEFT JOIN DEPT)
✓ Employee Search by ID (with dept info)
✓ Search by Name / Job
✓ Employee CRUD (Insert, Edit, Update, Delete)
✓ Department CRUD
✓ OOP Classes (Employee, Department)
✓ Modular functions (one function per operation)
✓ Humanised comments throughout
✓ PHP concepts: if/else, switch, for, foreach,
  while, arrays, functions, OOP
✓ JavaScript validation + confirm on delete
✓ Lilac themed responsive UI

===================================================
  Submission
===================================================

Zip the lab10 folder and name it:
  i231234_A_Lab10.zip   (replace with your roll no)

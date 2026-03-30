<?php

require_once 'Employee.php';
require_once 'Department.php';

$empObj  = new Employee();
$deptObj = new Department();

$msg = null;

/*
 * ACTION HANDLER
 * --------------
 * Read the action from POST (form submit) or GET (link/URL).
 * Using isset() + ternary keeps it short and safe.
 * We use switch() here — cleaner than a long if-elseif chain
 * when there are many possible actions.
 */
$action = isset($_POST['action']) ? $_POST['action']
        : (isset($_GET['action'])  ? $_GET['action']  : '');

switch ($action) 
{

    // ---- INSERT EMPLOYEE ----
    case 'insert_emp':
        /*
         * We read POST data into a new Employee object then call insert().
         * intval() forces numeric fields to be integers — prevents junk data.
         * floatval() does the same for decimal fields like salary.
         */
        $emp = new Employee(
            intval($_POST['empno']),
            trim($_POST['ename']),
            trim($_POST['job']),
            intval($_POST['mgr']) ?: null,
            null,
            floatval($_POST['sal']),
            floatval($_POST['comm']) ?: null,
            intval($_POST['deptno'])
        );

        if ($emp->insert()) 
        {
            $msg = array('type'=>'success', 'text'=>'Employee added successfully!');
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Failed to add employee. Check if EMPNO already exists.');
        }
        break;


        
    // ---- UPDATE EMPLOYEE ----
    case 'update_emp':
        $emp = new Employee(
            intval($_POST['empno']),
            trim($_POST['ename']),
            trim($_POST['job']),
            intval($_POST['mgr']) ?: null,
            null,
            floatval($_POST['sal']),
            floatval($_POST['comm']) ?: null,
            intval($_POST['deptno'])
        );

        if ($emp->update()) 
        {
            $msg = array('type'=>'success', 'text'=>'Employee updated successfully!');
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Update failed. Please try again.');
        }
        break;


    // ---- DELETE EMPLOYEE ----
    case 'delete_emp':
        /*
         * We only need the EMPNO for deletion.
         * JavaScript confirms before submitting, so we trust it's intentional.
         */
        $empno = intval($_GET['id']);
        if ($empObj->delete($empno)) 
        {
            $msg = array('type'=>'success', 'text'=>"Employee #$empno deleted.");
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Delete failed.');
        }
        break;



    // ---- INSERT DEPARTMENT ----
    case 'insert_dept':
        $dept = new Department(
            intval($_POST['deptno']),
            trim($_POST['dname']),
            trim($_POST['loc'])
        );

        if ($dept->insert()) 
        {
            $msg = array('type'=>'success', 'text'=>'Department added successfully!');
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Failed to add department. DEPTNO may already exist.');
        }
        break;


    // ---- UPDATE DEPARTMENT ----
    case 'update_dept':
        $dept = new Department(
            intval($_POST['deptno']),
            trim($_POST['dname']),
            trim($_POST['loc'])
        );

        if ($dept->update()) 
        {
            $msg = array('type'=>'success', 'text'=>'Department updated!');
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Update failed.');
        }
        break;


    // ---- DELETE DEPARTMENT ----
    case 'delete_dept':
        $deptno = intval($_GET['id']);
        if ($deptObj->delete($deptno)) 

        {
            $msg = array('type'=>'success', 'text'=>"Department #$deptno deleted.");
        } else 
        {
            $msg = array('type'=>'error', 'text'=>'Delete failed. Department may still have employees.');
        }
        break;
}



// ---------- Fetch data for display ----------
// These are always loaded regardless of action so the page is always populated
$employees   = $empObj->get_all();
$departments = $deptObj->get_all();
$tables      = $deptObj->get_all_tables();



// For table viewer: if a table was selected in dropdown, fetch its rows
$selectedTable  = isset($_GET['table']) ? $_GET['table'] : '';
$tableData      = array();
$tableHeaders   = array();

if ($selectedTable) 
{
    $tableData = $deptObj->get_table_data($selectedTable);
    // Extract column headers from first row keys
    if (!empty($tableData)) {
        $tableHeaders = array_keys($tableData[0]);
    }
}



// For full join view
$showJoin  = isset($_GET['join']) && $_GET['join'] == '1';
$joinData  = array();

if ($showJoin) 
    {
    $joinData = $deptObj->get_full_join();
}

// For search
$searchTerm    = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchResults = array();

if ($searchTerm !== '') 
{
    $searchResults = $empObj->search($searchTerm);
}

// For employee ID lookup
$lookupId     = isset($_GET['lookup_id']) ? intval($_GET['lookup_id']) : 0;
$lookupResult = null;

if ($lookupId > 0) 
    {
    $lookupResult = $empObj->get_by_id($lookupId);
}

// For edit pre-fill: load existing data into edit forms
$editEmp  = isset($_GET['edit_emp'])  ? $empObj->get_by_id(intval($_GET['edit_emp']))   : null;
$editDept = isset($_GET['edit_dept']) ? $deptObj->get_by_id(intval($_GET['edit_dept'])) : null;


/*
 * Helper function: display a value safely in HTML.
 * htmlspecialchars() prevents XSS (Cross-Site Scripting) attacks by
 * converting characters like < > & into safe HTML entities.
 * If value is null, we show a dash instead of blank space.
 */
function h($val) 
{
    if ($val === null || $val === '') return '<span class="null-val">—</span>';
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EmpDept Manager</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>

        /*
         * CSS VARIABLES — Lilac Theme
         * All colours defined in one place so changing the theme
         * only requires editing these variables, not every rule.
         */
        :root 
        {
            --lilac-100: #f5f0ff;
            --lilac-200: #e8deff;
            --lilac-300: #d4bbff;
            --lilac-400: #b794f4;
            --lilac-500: #9b6dda;
            --lilac-600: #7c3aed;
            --lilac-700: #5b21b6;
            --lilac-800: #3b0d8a;
            --dark:      #1a0a2e;
            --dark-soft: #2d1b4e;
            --text:      #2d1b4e;
            --text-muted:#7c6fa0;
            --white:     #ffffff;
            --success:   #10b981;
            --error:     #ef4444;
            --border:    #ddd6fe;
            --shadow:    0 4px 24px rgba(107,70,193,0.10);
            --radius:    12px;
        }


        * { margin: 0; padding: 0; box-sizing: border-box; }

        body 
        {
            font-family: 'DM Sans', sans-serif;
            background: var(--lilac-100);
            color: var(--text);
            min-height: 100vh;
        }



        /* ======= TOP HEADER BAR ======= */
        header 
        {
            background: linear-gradient(135deg, var(--dark) 0%, var(--dark-soft) 60%, var(--lilac-700) 100%);
            color: var(--white);
            padding: 20px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(91,33,182,0.3);
        }


        header h1 
        {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            letter-spacing: 0.5px;
        }

        header h1 span { color: var(--lilac-300); }



        header p 
        {
            font-size: 0.85rem;
            color: var(--lilac-300);
            margin-top: 3px;
        }



        .header-badge 
        {
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 6px 16px;
            font-size: 0.8rem;
            color: var(--lilac-200);
        }



        /* ======= NAV TABS ======= */
        nav 
        {
            background: var(--white);
            border-bottom: 2px solid var(--lilac-200);
            padding: 0 40px;
            display: flex;
            gap: 4px;
            overflow-x: auto;
        }

        nav a 
        {
            text-decoration: none;
            color: var(--text-muted);
            padding: 14px 20px;
            font-size: 0.9rem;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.2s;
            white-space: nowrap;
        }

        nav a:hover, nav a.active 
        {
            color: var(--lilac-600);
            border-bottom-color: var(--lilac-500);
        }



        /* ======= LAYOUT ======= */
        .container 
        {
            max-width: 1300px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Sections hidden/shown by tab JS */
        .section { display: none; }
        .section.active { display: block; }



        /* ======= CARDS ======= */
        .card 
        {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px;
            margin-bottom: 24px;
            border: 1px solid var(--border);
        }



        .card-title 
        {
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem;
            color: var(--lilac-700);
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--lilac-200);
            display: flex;
            align-items: center;
            gap: 10px;
        }


        .card-title .icon 
        {
            width: 32px;
            height: 32px;
            background: var(--lilac-200);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        /* ======= TABLES ======= */
        .table-wrap { overflow-x: auto; }

        table 
        {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }


        thead th 
        {
            background: linear-gradient(135deg, var(--dark) 0%, var(--dark-soft) 100%);
            color: var(--lilac-200);
            padding: 12px 16px;
            text-align: left;
            font-weight: 500;
            font-size: 0.82rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }


        thead th:first-child { border-radius: 8px 0 0 0; }
        thead th:last-child  { border-radius: 0 8px 0 0; }

        tbody tr 
        {
            border-bottom: 1px solid var(--lilac-200);
            transition: background 0.15s;
        }

        tbody tr:hover { background: var(--lilac-100); }

        tbody td {
            padding: 11px 16px;
            color: var(--text);
        }

        .null-val { color: var(--text-muted); font-style: italic; }

        /* Action buttons inside table */
        .btn-edit, .btn-del 
        {
            padding: 5px 14px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
        }

        .btn-edit 
        {
            background: var(--lilac-200);
            color: var(--lilac-700);
        }

        .btn-edit:hover { background: var(--lilac-300); }

        .btn-del 
        {
            background: #fce7e7;
            color: var(--error);
            margin-left: 6px;
        }

        .btn-del:hover { background: #fbd5d5; }



        /* ======= FORMS ======= */
        .form-grid 
        {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }


        .form-group { display: flex; flex-direction: column; gap: 6px; }

        .form-group label 
        {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--lilac-700);
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }


        .form-group input,
        .form-group select 
        {
            padding: 10px 14px;
            border: 2px solid var(--lilac-200);
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--text);
            background: var(--white);
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }



        .form-group input:focus,
        .form-group select:focus 
        {
            border-color: var(--lilac-400);
            box-shadow: 0 0 0 3px rgba(155,109,218,0.12);
        }


        /* ======= BUTTONS ======= */
        .btn-primary 
        {
            background: linear-gradient(135deg, var(--lilac-700) 0%, var(--lilac-600) 100%);
            color: var(--white);
            border: none;
            padding: 11px 26px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s;
            box-shadow: 0 3px 12px rgba(124,58,237,0.3);
        }


        .btn-primary:hover 
        {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(124,58,237,0.4);
        }


        .btn-secondary 
        {
            background: var(--lilac-200);
            color: var(--lilac-700);
            border: 2px solid var(--lilac-300);
            padding: 10px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s;
        }

        .btn-secondary:hover { background: var(--lilac-300); }

        .btn-join 
        {
            background: linear-gradient(135deg, var(--dark) 0%, var(--dark-soft) 100%);
            color: var(--white);
            border: none;
            padding: 11px 26px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            text-decoration: none;
            display: inline-block;
            transition: all 0.2s;
            box-shadow: 0 3px 12px rgba(26,10,46,0.3);
        }

        .btn-join:hover { opacity: 0.88; transform: translateY(-1px); }

        .form-actions 
        {
            margin-top: 20px;
            display: flex;
            gap: 12px;
            align-items: center;
        }



        /* ======= SEARCH BAR ======= */
        .search-row 
        {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-row input 
        {
            flex: 1;
            min-width: 200px;
            padding: 11px 16px;
            border: 2px solid var(--lilac-200);
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color 0.2s;
        }

        .search-row input:focus { border-color: var(--lilac-400); }


        /* ======= DROPDOWN TABLE VIEWER ======= */
        .viewer-row 
        {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .viewer-row select 
        {
            padding: 11px 16px;
            border: 2px solid var(--lilac-200);
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: 'DM Sans', sans-serif;
            min-width: 200px;
            outline: none;
        }



        /* ======= TOAST MESSAGE ======= */
        .toast {
            position: fixed;
            top: 24px;
            right: 24px;
            padding: 14px 22px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            z-index: 9999;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease, fadeOut 0.5s ease 3s forwards;
        }

        .toast.success { background: #d1fae5; color: #065f46; border: 2px solid #a7f3d0; }
        .toast.error   { background: #fee2e2; color: #991b1b; border: 2px solid #fca5a5; }

        @keyframes slideIn 
        {
            from { transform: translateX(100px); opacity: 0; }
            to   { transform: translateX(0);     opacity: 1; }
        }


        @keyframes fadeOut 
        {
            from { opacity: 1; }
            to   { opacity: 0; pointer-events: none; }
        }



        /* ======= STATS STRIP ======= */
        .stats-strip 
        {
            display: flex;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .stat-box 
        {
            flex: 1;
            min-width: 140px;
            background: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            text-align: center;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }



        .stat-box .num 
        {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--lilac-600);
            font-weight: 700;
        }



        .stat-box .lbl 
        {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }




        /* ======= LOOKUP RESULT ======= */
        .lookup-result 
        {
            background: var(--lilac-100);
            border: 2px solid var(--lilac-300);
            border-radius: var(--radius);
            padding: 20px;
            margin-top: 16px;
        }


        .lookup-result h3 
        {
            font-family: 'Playfair Display', serif;
            color: var(--lilac-700);
            margin-bottom: 14px;
        }


        .detail-grid 
        {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }


        .detail-item .key 
        {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }


        .detail-item .val 
        {
            font-size: 1rem;
            color: var(--text);
            font-weight: 500;
            margin-top: 2px;
        }


        /* ======= SECTION HEADERS ======= */
        .section-header 
        {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }


        .section-header h2 
        {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: var(--dark);
        }

        /* Responsive */
        @media (max-width: 700px) 
        {
            header { flex-direction: column; gap: 10px; text-align: center; }
            nav { padding: 0 16px; }
            .container { padding: 20px 12px; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php if ($msg): ?>
<!-- Toast notification shown after any action -->
<div class="toast <?= $msg['type'] ?>">
    <?= $msg['type'] === 'success' ? '✓' : '✗' ?> <?= htmlspecialchars($msg['text']) ?>
</div>
<?php endif; ?>

<!-- ===== HEADER ===== -->
<header>
    <div>
        <h1>Emp<span>Dept</span> Manager</h1>
        <p>Employee &amp; Department Management System</p>
    </div>
    <div class="header-badge">EmpDeptDB · SQL Server</div>
</header>

<!-- ===== NAVIGATION TABS ===== -->
<nav>
    <a href="#" class="active" onclick="showTab('dashboard',this)">Dashboard</a>
    <a href="#" onclick="showTab('viewer',this)">Table Viewer</a>
    <a href="#" onclick="showTab('join',this)">Full View</a>
    <a href="#" onclick="showTab('search',this)">Search</a>
    <a href="#" onclick="showTab('employees',this)">Employees</a>
    <a href="#" onclick="showTab('departments',this)">Departments</a>
</nav>

<div class="container">



    <!-- =========================================================
         TAB 1: DASHBOARD
         Shows quick stats and the Employee table at a glance.
    ========================================================= -->
    <div id="tab-dashboard" class="section active">

        <!-- Quick stats strip -->
        <div class="stats-strip">
            <div class="stat-box">
                <div class="num"><?= count($employees) ?></div>
                <div class="lbl">Employees</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= count($departments) ?></div>
                <div class="lbl">Departments</div>
            </div>
            <div class="stat-box">
                <?php
                /*
                 * Calculate average salary using PHP array functions.
                 * array_column() extracts one column from a 2D array —
                 * much cleaner than a manual foreach loop.
                 * array_sum() + count() gives us the average.
                 */
                $salaries = array_column($employees, 'SAL');
                $avgSal = count($salaries) > 0 ? array_sum($salaries)/count($salaries) : 0;
                ?>
                <div class="num">$<?= number_format($avgSal, 0) ?></div>
                <div class="lbl">Avg Salary</div>
            </div>
            <div class="stat-box">
                <?php
                // Count unique job types using array_unique on the JOB column
                $jobs = array_unique(array_column($employees, 'JOB'));
                ?>
                <div class="num"><?= count($jobs) ?></div>
                <div class="lbl">Job Roles</div>
            </div>
        </div>

        <!-- Employee list card -->
        <div class="card">
            <div class="card-title">
                <div class="icon">👥</div>
                All Employees
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Emp No</th><th>Name</th><th>Job</th>
                            <th>Manager</th><th>Salary</th><th>Dept</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:24px;">No employees found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td><?= h($emp['EMPNO']) ?></td>
                            <td><strong><?= h($emp['ENAME']) ?></strong></td>
                            <td>
                                <?php
                                /*
                                 * Use a switch to assign a colour badge per job type.
                                 * This makes the table visually scannable at a glance.
                                 */
                                $jobColors = array(
                                    'MANAGER'   => '#dbeafe:#1d4ed8',
                                    'ANALYST'   => '#dcfce7:#15803d',
                                    'SALESMAN'  => '#fef9c3:#a16207',
                                    'PRESIDENT' => '#fae8ff:#7e22ce',
                                    'CLERK'     => '#f1f5f9:#475569',
                                );
                                $job = strtoupper($emp['JOB']);
                                $colors = isset($jobColors[$job]) ? explode(':',$jobColors[$job]) : array('#f1f5f9','#475569');
                                ?>
                                <span style="background:<?=$colors[0]?>;color:<?=$colors[1]?>;padding:3px 10px;border-radius:20px;font-size:0.78rem;font-weight:600;">
                                    <?= h($emp['JOB']) ?>
                                </span>
                            </td>
                            <td><?= h($emp['MGR']) ?></td>
                            <td>$<?= number_format($emp['SAL'], 2) ?></td>
                            <td><?= h($emp['DEPTNO']) ?></td>
                            <td>
                                <a href="?action=edit_emp&edit_emp=<?= $emp['EMPNO'] ?>#tab-employees"
                                   class="btn-edit" onclick="showTab('employees')">Edit</a>
                                <a href="?action=delete_emp&id=<?= $emp['EMPNO'] ?>"
                                   class="btn-del"
                                   onclick="return confirmDelete('employee #<?= $emp['EMPNO'] ?>')">Del</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>




    <!-- =========================================================
         TAB 2: TABLE VIEWER
         Dropdown to select any table and view its contents.
    ========================================================= -->
    <div id="tab-viewer" class="section">
        <div class="section-header">
            <h2>Table Viewer</h2>
        </div>

        <div class="card">
            <div class="card-title"><div class="icon">📋</div>Select a Table</div>

            <!--
                The form uses GET so the selected table name appears in the URL.
                This lets users bookmark or share a direct link to a table view.
            -->
            <form method="GET" action="">
                <div class="viewer-row">
                    <select name="table" onchange="this.form.submit()">
                        <option value="">-- Choose a table --</option>
                        <?php foreach ($tables as $tbl): ?>
                            <option value="<?= h($tbl) ?>" <?= $selectedTable==$tbl?'selected':'' ?>>
                                <?= h($tbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="tab" value="viewer">
                </div>
            </form>

            <?php if ($selectedTable && !empty($tableData)): ?>
                <p style="margin-bottom:12px;color:var(--text-muted);font-size:0.85rem;">
                    Showing <strong><?= count($tableData) ?></strong> records from <strong><?= h($selectedTable) ?></strong>
                </p>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach ($tableHeaders as $col): ?>
                                    <th><?= h($col) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tableData as $row): ?>
                            <tr>
                                <?php foreach ($tableHeaders as $col): ?>
                                    <td><?= h($row[$col]) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php elseif ($selectedTable && empty($tableData)): ?>
                <p style="color:var(--text-muted);">No records found in this table.</p>
            <?php endif; ?>
        </div>
    </div>




    <!-- =========================================================
         TAB 3: FULL JOIN VIEW
         Shows EMP + DEPT joined together in one big table.
    ========================================================= -->
    <div id="tab-join" class="section">
        <div class="section-header">
            <h2>Full Database View</h2>
            <a href="?join=1&tab=join" class="btn-join" onclick="showTab('join')">
                🔗 Load Joined View
            </a>
        </div>

        <div class="card">
            <div class="card-title"><div class="icon">🔗</div>EMP ⟕ DEPT (Left Join)</div>
            <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:16px;">
                A LEFT JOIN shows all employees, including those with no department assigned.
                NULL values appear as <em>—</em>.
            </p>

            <?php if ($showJoin): ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Emp No</th><th>Name</th><th>Job</th><th>Manager</th>
                            <th>Salary</th><th>Commission</th>
                            <th>Dept No</th><th>Dept Name</th><th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($joinData as $row): ?>
                        <tr>
                            <td><?= h($row['EMPNO'])  ?></td>
                            <td><strong><?= h($row['ENAME']) ?></strong></td>
                            <td><?= h($row['JOB'])    ?></td>
                            <td><?= h($row['MGR'])    ?></td>
                            <td>$<?= $row['SAL'] ? number_format($row['SAL'],2) : '—' ?></td>
                            <td><?= $row['COMM'] ? '$'.number_format($row['COMM'],2) : '<span class="null-val">—</span>' ?></td>
                            <td><?= h($row['DEPTNO']) ?></td>
                            <td><?= h($row['DNAME'])  ?></td>
                            <td><?= h($row['LOC'])    ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="color:var(--text-muted);">Click "Load Joined View" to fetch the combined data.</p>
            <?php endif; ?>
        </div>
    </div>



    <!-- =========================================================
         TAB 4: SEARCH
         Search employees by name/job OR lookup by exact ID.
    ========================================================= -->
    <div id="tab-search" class="section">
        <div class="section-header"><h2>Search</h2></div>

        <!-- Employee ID Lookup -->
        <div class="card">
            <div class="card-title"><div class="icon">🔍</div>Lookup by Employee ID</div>
            <form method="GET" action="">
                <div class="search-row">
                    <input type="number" name="lookup_id" placeholder="Enter Employee Number (e.g. 7839)"
                           value="<?= $lookupId ?: '' ?>">
                    <input type="hidden" name="tab" value="search">
                    <button type="submit" class="btn-primary">Lookup</button>
                </div>
            </form>

            <?php if ($lookupId > 0): ?>
                <?php if ($lookupResult): ?>
                <div class="lookup-result">
                    <h3>Employee Found: <?= h($lookupResult['ENAME']) ?></h3>
                    <div class="detail-grid">
                        <?php foreach ($lookupResult as $key => $val): ?>
                        <div class="detail-item">
                            <div class="key"><?= h($key) ?></div>
                            <div class="val"><?= h($val) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <p style="color:var(--error);margin-top:12px;">No employee found with ID <?= $lookupId ?>.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>



        <!-- Name / Job Search -->
        <div class="card">
            <div class="card-title"><div class="icon">🔎</div>Search by Name or Job</div>
            <form method="GET" action="">
                <div class="search-row">
                    <input type="text" name="search" placeholder="Type a name or job title..."
                           value="<?= h($searchTerm) ?>">
                    <input type="hidden" name="tab" value="search">
                    <button type="submit" class="btn-primary">Search</button>
                    <?php if ($searchTerm): ?>
                        <a href="?tab=search" class="btn-secondary">Clear</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($searchTerm !== ''): ?>
                <p style="margin:14px 0 10px;color:var(--text-muted);font-size:0.85rem;">
                    Found <strong><?= count($searchResults) ?></strong> result(s) for
                    "<strong><?= h($searchTerm) ?></strong>"
                </p>

                <?php if (!empty($searchResults)): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Emp No</th><th>Name</th><th>Job</th>
                                <th>Salary</th><th>Dept No</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($searchResults as $r): ?>
                            <tr>
                                <td><?= h($r['EMPNO']) ?></td>
                                <td><strong><?= h($r['ENAME']) ?></strong></td>
                                <td><?= h($r['JOB']) ?></td>
                                <td>$<?= number_format($r['SAL'],2) ?></td>
                                <td><?= h($r['DEPTNO']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p style="color:var(--text-muted);">No results found.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>



    <!-- =========================================================
         TAB 5: EMPLOYEES — Full CRUD
         Insert, Edit/Update, Delete employees.
    ========================================================= -->
    <div id="tab-employees" class="section">
        <div class="section-header"><h2>Manage Employees</h2></div>

        <!-- INSERT / EDIT FORM -->
        <div class="card">
            <div class="card-title">
                <div class="icon"><?= $editEmp ? '✏️' : '➕' ?></div>
                <?= $editEmp ? 'Edit Employee: '.$editEmp['ENAME'] : 'Add New Employee' ?>
            </div>

            <form method="POST" action="">
                <!--
                    Hidden 'action' field tells the switch statement above
                    whether this is an insert or update operation.
                -->
                <input type="hidden" name="action" value="<?= $editEmp ? 'update_emp' : 'insert_emp' ?>">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Emp No *</label>
                        <input type="number" name="empno" required
                               value="<?= $editEmp ? h($editEmp['EMPNO']) : '' ?>"
                               <?= $editEmp ? 'readonly style="background:#f5f0ff"' : '' ?>
                               placeholder="e.g. 7900">
                    </div>
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="ename" required
                               value="<?= $editEmp ? h($editEmp['ENAME']) : '' ?>"
                               placeholder="e.g. SMITH">
                    </div>
                    <div class="form-group">
                        <label>Job *</label>
                        <select name="job" required>
                            <option value="">-- Select --</option>
                            <?php
                            /*
                             * Predefined job options using an indexed array.
                             * foreach loop renders each as an <option> tag.
                             * 'selected' is applied if it matches the edit value.
                             */
                            $jobOptions = array('CLERK','SALESMAN','MANAGER','ANALYST','PRESIDENT');
                            foreach ($jobOptions as $j):
                                $sel = ($editEmp && strtoupper($editEmp['JOB'])==$j) ? 'selected' : '';
                            ?>
                                <option value="<?=$j?>" <?=$sel?>><?=$j?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Manager (Emp No)</label>
                        <input type="number" name="mgr"
                               value="<?= $editEmp ? h($editEmp['MGR']) : '' ?>"
                               placeholder="e.g. 7839 (optional)">
                    </div>
                    <div class="form-group">
                        <label>Salary *</label>
                        <input type="number" step="0.01" name="sal" required
                               value="<?= $editEmp ? h($editEmp['SAL']) : '' ?>"
                               placeholder="e.g. 1500.00">
                    </div>
                    <div class="form-group">
                        <label>Commission</label>
                        <input type="number" step="0.01" name="comm"
                               value="<?= $editEmp ? h($editEmp['COMM']) : '' ?>"
                               placeholder="e.g. 300.00 (optional)">
                    </div>
                    <div class="form-group">
                        <label>Department *</label>
                        <select name="deptno" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($departments as $d):
                                $sel = ($editEmp && $editEmp['DEPTNO']==$d['DEPTNO']) ? 'selected' : '';
                            ?>
                                <option value="<?=$d['DEPTNO']?>" <?=$sel?>>
                                    <?=$d['DEPTNO']?> — <?=h($d['DNAME'])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <?= $editEmp ? '💾 Save Changes' : '➕ Add Employee' ?>
                    </button>
                    <?php if ($editEmp): ?>
                        <a href="?tab=employees" class="btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>



        <!-- EMPLOYEE TABLE WITH EDIT/DELETE -->
        <div class="card">
            <div class="card-title"><div class="icon">📋</div>All Employees</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No</th><th>Name</th><th>Job</th>
                            <th>MGR</th><th>Salary</th><th>Comm</th><th>Dept</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employees as $emp): ?>
                        <tr>
                            <td><?= h($emp['EMPNO']) ?></td>
                            <td><strong><?= h($emp['ENAME']) ?></strong></td>
                            <td><?= h($emp['JOB']) ?></td>
                            <td><?= h($emp['MGR']) ?></td>
                            <td>$<?= number_format($emp['SAL'],2) ?></td>
                            <td><?= $emp['COMM'] ? '$'.number_format($emp['COMM'],2) : '<span class="null-val">—</span>' ?></td>
                            <td><?= h($emp['DEPTNO']) ?></td>
                            <td>
                                <a href="?edit_emp=<?=$emp['EMPNO']?>&tab=employees"
                                   class="btn-edit" onclick="showTab('employees')">Edit</a>
                                <a href="?action=delete_emp&id=<?=$emp['EMPNO']?>&tab=employees"
                                   class="btn-del"
                                   onclick="return confirmDelete('employee <?= h($emp['ENAME']) ?>')">Del</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>



    <!-- =========================================================
         TAB 6: DEPARTMENTS — Full CRUD
    ========================================================= -->
    <div id="tab-departments" class="section">
        <div class="section-header"><h2>Manage Departments</h2></div>

        <!-- INSERT / EDIT FORM -->
        <div class="card">
            <div class="card-title">
                <div class="icon"><?= $editDept ? '✏️' : '➕' ?></div>
                <?= $editDept ? 'Edit Department: '.$editDept['DNAME'] : 'Add New Department' ?>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="action" value="<?= $editDept ? 'update_dept' : 'insert_dept' ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Dept No *</label>
                        <input type="number" name="deptno" required
                               value="<?= $editDept ? h($editDept['DEPTNO']) : '' ?>"
                               <?= $editDept ? 'readonly style="background:#f5f0ff"' : '' ?>
                               placeholder="e.g. 50">
                    </div>
                    <div class="form-group">
                        <label>Dept Name *</label>
                        <input type="text" name="dname" required
                               value="<?= $editDept ? h($editDept['DNAME']) : '' ?>"
                               placeholder="e.g. MARKETING">
                    </div>
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="loc" required
                               value="<?= $editDept ? h($editDept['LOC']) : '' ?>"
                               placeholder="e.g. KARACHI">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <?= $editDept ? '💾 Save Changes' : '➕ Add Department' ?>
                    </button>
                    <?php if ($editDept): ?>
                        <a href="?tab=departments" class="btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>


        <!-- DEPARTMENT TABLE -->
        <div class="card">
            <div class="card-title"><div class="icon">🏢</div>All Departments</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Dept No</th><th>Name</th><th>Location</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                        <tr>
                            <td><?= h($dept['DEPTNO']) ?></td>
                            <td><strong><?= h($dept['DNAME']) ?></strong></td>
                            <td><?= h($dept['LOC']) ?></td>
                            <td>
                                <a href="?edit_dept=<?=$dept['DEPTNO']?>&tab=departments"
                                   class="btn-edit" onclick="showTab('departments')">Edit</a>
                                <a href="?action=delete_dept&id=<?=$dept['DEPTNO']?>&tab=departments"
                                   class="btn-del"
                                   onclick="return confirmDelete('department <?= h($dept['DNAME']) ?>')">Del</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div><!-- /.container -->



<script>
/*
 * JavaScript Section
 * ------------------
 * We use plain vanilla JS — no frameworks needed for this level.
 * These are helper functions for navigation and confirmations.
 */



/*
 * showTab(tabName, linkEl)
 * ------------------------
 * Switches the visible tab section.
 * Works by hiding all .section divs, then showing only the selected one.
 * Also updates the 'active' class on the nav links for visual feedback.
 *
 * This is a simple SPA (Single Page Application) trick —
 * all content is already loaded, we just show/hide with CSS.
 */
function showTab(tabName, linkEl) 
{
    // Hide every section
    document.querySelectorAll('.section').forEach(function(s) 
    {
        s.classList.remove('active');
    });

    // Remove 'active' from all nav links
    document.querySelectorAll('nav a').forEach(function(a) 
    {
        a.classList.remove('active');
    });

    // Show the requested tab
    var target = document.getElementById('tab-' + tabName);
    if (target) target.classList.add('active');

    // Highlight the clicked nav link
    if (linkEl) linkEl.classList.add('active');

    return false; // prevent default anchor behaviour
}



/*
 * confirmDelete(itemName)
 * -----------------------
 * Shows a browser confirm dialog before any delete action.
 * Returns true (proceed) or false (cancel) — the onclick="return ..."
 * in each Delete link uses this return value to allow or block navigation.
 *
 * This is a safety net so accidental clicks don't wipe data.
 */
function confirmDelete(itemName) 
{
    return confirm('Are you sure you want to delete ' + itemName + '?\nThis cannot be undone.');
}



/*
 * Auto-tab restoration from URL param
 * ------------------------------------
 * When a form submits or an action link is clicked, we append ?tab=xxx
 * so after the page reloads, the user lands back on the same tab
 * instead of being thrown to the Dashboard every time.
 */
(function() 
{
    var params = new URLSearchParams(window.location.search);
    var tab    = params.get('tab');
    if (tab) 
    {
        var links = document.querySelectorAll('nav a');

        links.forEach(function(link) 
        {
            // Match tab name to nav link text (lowercase comparison)
            if (link.textContent.trim().toLowerCase().indexOf(tab.replace('-','')) !== -1) 
            {
                showTab(tab, link);
            }
        });


        // Direct match by tab name
        var tabEl = document.getElementById('tab-' + tab);
        if (tabEl) 
        {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            tabEl.classList.add('active');
        }
    }


    // If edit_emp is in URL, make sure employees tab is shown
    if (params.get('edit_emp') || params.get('tab') === 'employees') 
    {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        var empTab = document.getElementById('tab-employees');
        if (empTab) empTab.classList.add('active');
    }


    if (params.get('edit_dept') || params.get('tab') === 'departments') 
    {
        document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
        var deptTab = document.getElementById('tab-departments');
        if (deptTab) deptTab.classList.add('active');
    }



    // Auto-dismiss toast after 3.5 seconds
    var toast = document.querySelector('.toast');
    if (toast) 
    {
        setTimeout(function() { toast.remove(); }, 3500);
    }
})();
</script>

</body>
</html>

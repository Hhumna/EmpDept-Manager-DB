<?php


require_once 'db_connect.php';

class Department {

    /*
     * Class Properties — match the DEPT table columns.
     */

    public $deptno;
    public $dname;
    public $loc;



    /*
     * __construct()
     * -------------
     * Sets up a Department object with optional initial values.
     * If no values are given, all properties default to null.
     */
    public function __construct($deptno=null, $dname=null, $loc=null) 
    {
        $this->deptno = $deptno;
        $this->dname  = $dname;
        $this->loc    = $loc;
    }


    /*
     * get_all()
     * ---------
     * Returns all departments from the DEPT table,
     * ordered by department number for consistent display.
     *
     * Returns: array of department rows.
     */
    public function get_all() 
    {
        $conn  = get_connection();
        $sql   = "SELECT * FROM DEPT ORDER BY DEPTNO";
        $query = sqlsrv_query($conn, $sql);
        $rows  = array();

        if ($query) 
        {
            while ($row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC)) 
            {
                $rows[] = $row;
            }
        }



        close_connection($conn);
        return $rows;
    }



    /*
     * get_by_id($deptno)
     * ------------------
     * Fetches a single department by its primary key (DEPTNO).
     * Used when we need to pre-fill an edit form with existing data.
     *
     * Returns: single associative array row, or null if not found.
     */
    public function get_by_id($deptno) 
    {
        $conn   = get_connection();
        $sql    = "SELECT * FROM DEPT WHERE DEPTNO = ?";
        $params = array($deptno);
        $query  = sqlsrv_query($conn, $sql, $params);
        $row    = null;

        if ($query) 
            {
            $row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC);
        }

        close_connection($conn);
        return $row;
    }




    /*
     * insert()
     * --------
     * Adds a new department record using the object's current properties.
     * DNAME and LOC are stored in UPPERCASE to match existing data style.
     *
     * Returns: true on success, false on failure.
     */
    public function insert() 
    {
        $conn   = get_connection();
        $sql    = "INSERT INTO DEPT (DEPTNO, DNAME, LOC) VALUES (?, ?, ?)";


        $params = array(
            $this->deptno,
            strtoupper($this->dname),
            strtoupper($this->loc)
        );

        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);
    }



    /*
     * update()
     * --------
     * Modifies an existing department's name and location.
     * Identifies the row using DEPTNO (primary key).
     *
     * Returns: true on success, false on failure.
     */
    public function update() 
    {
        $conn   = get_connection();
        $sql    = "UPDATE DEPT SET DNAME=?, LOC=? WHERE DEPTNO=?";
        
        $params = array(
            strtoupper($this->dname),
            strtoupper($this->loc),
            $this->deptno
        );

        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);
    }




    /*
     * delete($deptno)
     * ---------------
     * Deletes a department by its DEPTNO.
     * WARNING: If employees still belong to this department, deletion
     * will fail due to the foreign key constraint — which is correct
     * behaviour (we should not orphan employees).
     *
     * Returns: true on success, false on failure.
     */
    public function delete($deptno) 
    {
        $conn   = get_connection();
        $sql    = "DELETE FROM DEPT WHERE DEPTNO = ?";
        $params = array($deptno);
        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);
    }



    /*
     * get_all_tables()
     * ----------------
     * Returns a list of all user-created table names in the current database.
     * We use INFORMATION_SCHEMA.TABLES — a standard SQL view that lists all
     * tables. TABLE_TYPE = 'BASE TABLE' filters out views.
     * This powers the "Table Viewer" dropdown on the main page.
     *
     * Returns: array of table name strings.
     */
    public function get_all_tables() 
    {
        $conn  = get_connection();
        $sql   = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
                  WHERE TABLE_TYPE = 'BASE TABLE'
                  ORDER BY TABLE_NAME";
        $query = sqlsrv_query($conn, $sql);
        $tables = array();

        if ($query) 
        {
            while ($row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC)) 
            {
                $tables[] = $row['TABLE_NAME'];
            }
        }

        close_connection($conn);
        return $tables;
    }



    /*
     * get_table_data($tableName)
     * --------------------------
     * Fetches ALL rows from any given table by name.
     * Used by the Table Viewer dropdown feature.
     * Returns: array of rows.
     */
    public function get_table_data($tableName) 
    {
        $conn  = get_connection();


        // Only allow table names that actually exist — prevents SQL injection
        $allowed = $this->get_all_tables();

        if (!in_array($tableName, $allowed)) 
        {
            close_connection($conn);
            return array(); // silently return empty if invalid table name
        }

        $sql   = "SELECT * FROM $tableName";
        $query = sqlsrv_query($conn, $sql);
        $rows  = array();

        if ($query) 
        {
            while ($row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC)) 
            {
                $rows[] = $row;
            }
        }



        close_connection($conn);
        return $rows;
    }



    /*
     * get_full_join()
     * ---------------
     * Joins EMP and DEPT tables together to show complete employee info.
     *
     * APPROACH — LEFT JOIN:
     * A LEFT JOIN keeps ALL employees even if they have no matching
     * department (i.e., DEPTNO is NULL or doesn't exist in DEPT).
     * This is safer than INNER JOIN which would silently hide those rows.
     * NULL values in DEPT columns are handled in the display layer with
     * a fallback like "N/A".
     *
     * Returns: array of joined rows.
     */
    public function get_full_join() 
    {
        $conn  = get_connection();
        $sql   = "SELECT
                    e.EMPNO,
                    e.ENAME,
                    e.JOB,
                    e.MGR,
                    e.SAL,
                    e.COMM,
                    d.DEPTNO,
                    d.DNAME,
                    d.LOC
                  FROM EMP e
                  LEFT JOIN DEPT d ON e.DEPTNO = d.DEPTNO
                  ORDER BY e.EMPNO";
        $query = sqlsrv_query($conn, $sql);
        $rows  = array();

        if ($query) 
        {
            while ($row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC)) 
            {
                $rows[] = $row;
            }
        }

        close_connection($conn);
     
        return $rows;
    
    
    }
}
?>

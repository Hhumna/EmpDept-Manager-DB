<?php

require_once 'db_connect.php';

class Employee 
{

    /*
     * Class Properties — mirror the columns in EMP table.
     * These store data for one employee at a time.
     */
    public $empno;
    public $ename;
    public $job;
    public $mgr;
    public $hiredate;
    public $sal;
    public $comm;
    public $deptno;



    /*
     * __construct()
     * -------------
     * Constructor: called automatically when we do: new Employee(...)
     * It simply fills in the object's properties from given values.
     * Default values are null so we can create an empty Employee too.
     */
    public function __construct($empno=null, $ename=null, $job=null,
                                $mgr=null, $hiredate=null, $sal=null,
                                $comm=null, $deptno=null) 
    {
        $this->empno    = $empno;
        $this->ename    = $ename;
        $this->job      = $job;
        $this->mgr      = $mgr;
        $this->hiredate = $hiredate;
        $this->sal      = $sal;
        $this->comm     = $comm;
        $this->deptno   = $deptno;
    }



    /*
     * get_all()
     * ---------
     * Fetches every row from the EMP table.
     * Uses a simple SELECT * and returns all rows as an array of
     * associative arrays (column name => value pairs).
     *
     * Returns: array of employee rows, or empty array if none found.
     */
    public function get_all() 
    {
        $conn  = get_connection();
        $sql   = "SELECT * FROM EMP ORDER BY EMPNO";
        $query = sqlsrv_query($conn, $sql);
        $rows  = array(); // indexed array to hold all rows

        if ($query) 
        {
            // Loop through each row and collect it
            while ($row = sqlsrv_fetch_array($query, SQLSRV_FETCH_ASSOC)) 
            {
                $rows[] = $row;
            }
        }


        close_connection($conn);
        return $rows;
    }



    /*
     * get_by_id($empno)
     * -----------------
     * Searches for ONE employee using their Employee Number (primary key).
     * We use a parameterised query (the ? placeholder) to prevent
     * SQL Injection — never trust user input directly in a query string.
     *
     * Returns: single associative array row, or null if not found.
     */
    public function get_by_id($empno) 
    {
        $conn   = get_connection();
        // The ? is a safe placeholder — sqlsrv fills it with $empno securely
        $sql    = "SELECT e.*, d.DNAME, d.LOC
                   FROM EMP e
                   LEFT JOIN DEPT d ON e.DEPTNO = d.DEPTNO
                   WHERE e.EMPNO = ?";

        $params = array($empno);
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
     * Inserts the current Employee object's data into the EMP table.
     * All values come from $this->property (the object itself).
     * Again uses ? placeholders for safety.
     *
     * Returns: true on success, false on failure.
     */
    public function insert() 
    {
        $conn = get_connection();
        $sql  = "INSERT INTO EMP (EMPNO, ENAME, JOB, MGR, SAL, COMM, DEPTNO)
                 VALUES (?, ?, ?, ?, ?, ?, ?)";

        $params = array(
            $this->empno,
            strtoupper($this->ename),  // store names in UPPERCASE like original data
            strtoupper($this->job),
            $this->mgr   ?: null,      // if empty string, store NULL
            $this->sal,
            $this->comm  ?: null,
            $this->deptno
        );


        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);

    }




    /*
     * update()
     * --------
     * Updates an existing employee's record.
     * We identify which row to update using EMPNO (the primary key).
     * Only fields that were submitted get updated.
     *
     * Returns: true on success, false on failure.
     */
    public function update() 
    {
        $conn = get_connection();
        $sql  = "UPDATE EMP
                 SET ENAME=?, JOB=?, MGR=?, SAL=?, COMM=?, DEPTNO=?
                 WHERE EMPNO=?";

        $params = array(
            strtoupper($this->ename),
            strtoupper($this->job),
            $this->mgr   ?: null,
            $this->sal,
            $this->comm  ?: null,
            $this->deptno,
            $this->empno  // WHERE clause goes last
        );



        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);


    }



    /*
     * delete($empno)
     * --------------
     * Removes an employee from the EMP table by their EMPNO.
     * This is a permanent delete — no undo — so the UI should
     * ask for confirmation before calling this.
     *
     * Returns: true on success, false on failure.
     */
    public function delete($empno) 
    {
        $conn   = get_connection();
        $sql    = "DELETE FROM EMP WHERE EMPNO = ?";
        $params = array($empno);
        $result = sqlsrv_query($conn, $sql, $params);
        close_connection($conn);
        return ($result !== false);
    }


    /*
     * search($keyword)
     * ----------------
     * Searches employees whose name OR job title contains the keyword.
     * LIKE '%keyword%' means "contains" in SQL.
     * We search both ENAME and JOB columns so results are broader.
     *
     * Returns: array of matching rows.
     */
    public function search($keyword) 
    {
        $conn      = get_connection();
        $like      = '%' . strtoupper($keyword) . '%';
        $sql       = "SELECT * FROM EMP WHERE ENAME LIKE ? OR JOB LIKE ? ORDER BY EMPNO";
        $params    = array($like, $like);
        $query     = sqlsrv_query($conn, $sql, $params);
        $rows      = array();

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

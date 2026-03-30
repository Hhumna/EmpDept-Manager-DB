<?php


$serverName = "DESKTOP-EDSR6CM";
$database   = "EmpDeptDB";

/*
 * get_connection()
 * ----------------
 * Opens and returns a SQL Server connection using Windows Auth.
 * TrustServerCertificate is true so self-signed SSL certs are accepted
 * (needed on local dev machines without a proper SSL certificate).
 *
 * Returns: connection resource on success, exits with error on failure.
 */

function get_connection() 
{
    global $serverName, $database;

    $options = array(
        "Database"             => $database,
        "Uid"                  => "",   // empty = Windows Authentication
        "PWD"                  => "",
        "TrustServerCertificate" => true
    );


    $conn = sqlsrv_connect($serverName, $options);


    // If connection failed, show the exact error so we can debug it
    if ($conn === false) 
        {
        die("<pre style='color:red;'>Connection Failed:\n"
            . print_r(sqlsrv_errors(), true) . "</pre>");
    }


    return $conn;
}





/*
 * close_connection($conn)
 * -----------------------
 * Cleanly closes the SQL Server connection.
 * Always call this at the end of every script that opens a connection —
 * leaving connections open wastes server resources.
 */
function close_connection($conn) 
{
    sqlsrv_close($conn);
}
?>

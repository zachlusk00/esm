<?php
    //db connection info
    $servername = "localhost";
    $username = "esm";
    $password = "DB_PASS_GOES_HERE";
    $dbname = "esm";

    // Create new connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    //if error connecting, terminate
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    } 

    date_default_timezone_set('America/New_York');//set default timezone for dates and times
?>
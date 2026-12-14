<?php
    session_start(); //start session
    include "scripts/auth.php"; //authenticate user
    include "scripts/db_conn.php";//establish db connection

    //db stmt for getting user role and org info
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?"); //prepare role db stmt
    $role_stmt->bind_param("i", $user_id);//bind parameters
    $role_stmt->execute();//execute db stmt
    $role_stmt_result = $role_stmt->get_result(); //get db results
    // if user found in org members db
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc(); //store results
        $role = $role_result['member_role'];//member role var
        $org_id = $role_result['organization_id'];//org id var
    }
    else {
        #NOT A PART OF AN ORGANIZATION
        header("Location: todo/dashboard.php");
        exit;
    }
    
    //if date and reason POST are found
    if (isset($_POST['date']) && isset($_POST['reason'])) {
        $request_date = trim($_POST['date']);// trim whitespace from date
        $request_reason = trim($_POST['reason']);// trim whitespace from reason
        //CHECK SHIFT EXISTS
        $check_shift_stmt = $conn->prepare("SELECT * FROM shifts WHERE user_id = ? AND shift_date = ?"); //check shift db stmt
        $check_shift_stmt->bind_param("is", $user_id, $request_date);//bind param for db stmt
        $check_shift_stmt->execute();// execute db stmt
        $check_shift_stmt_result = $check_shift_stmt->get_result(); //get results from db stmt
        // if shift exists
        if ($check_shift_stmt_result->num_rows > 0) {
            $shift_result = $check_shift_stmt_result->fetch_assoc();
            $shift_date = $shift_result['shift_date']; // create shift date var
            #echo "Shift found";
            $action = "await"; //pending action placeholder
            //stmt to create new time off request
            $stmt = $conn->prepare("INSERT INTO time_off_requests (user_id, organization_id, shift_date, request_reason, request_action) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisss", $user_id, $org_id, $shift_date, $request_reason, $action);//bind param for new time off request
            //execute stmt
            if ($stmt->execute()) {
                #echo "Created time off request successfully";
                header("Location: todo/dashboard.php"); //redirect to dashboard
                exit;
            }
            else {
                $error_msg = "Failed to create time off request";
                
            }
        }
        else {
            $error_msg = "No shift found";
        }
    }
    else {
        #echo "POST NOT SUCCESSFUL";
    }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Time-Off Request</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!-- Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Time-Off Request</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">

                <form action="timeoffrequest.php" id="loginForm" method="POST">
                    <label for="date">Date</label><br>
                    <input id="date" name="date" type="date" maxlength="100" required><br>
                    <label for="reason">Reason</label><br>
                    <input id="reason" name="reason" type="text" maxlength="255" required>
                </form>
                

            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="loginForm">Submit</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
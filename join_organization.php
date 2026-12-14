<?php
//https://www.w3schools.com/php/php_mysql_select.asp
    session_start(); // start session
    include "scripts/auth.php"; //authenticate user
    include "scripts/db_conn.php";//establish db connection

    $error_msg = ''; //init error message

    //if session var for user account type is set
    if (isset($_SESSION["user_account_type"])) {
        // if account type is owner
        if ($_SESSION["user_account_type"] === 'owner') {
            //redirect to dashboard, cant join an org if owner
            header("Location: todo/dashboard.php");
            exit;
        }
    }

    //check what org member is part of db stmt
    $check_org_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    #$temp_user_id = 2; //hard coded user id for testing
    $check_org_stmt->bind_param("i", $user_id);// bind param for db stmt
    $check_org_stmt->execute();//execute db stmt
    $check_org_stmt_result = $check_org_stmt->get_result();//store result from stmt
    //if user is part of org redirect back to dashboard
    if ($check_org_stmt_result->num_rows > 0) {
        header("Location: todo/dashboard.php");
        exit;
    }
    //if invite code POST is found
    if (isset($_POST["invitecode-msg"])) {
        $invite_code = $_POST["invitecode-msg"]; //invite code var
        $check_org_inv_code = $conn->prepare("SELECT * FROM organizations WHERE organization_invite_code = ?"); //db stmt to find org based on invite code
        $check_org_inv_code->bind_param("s", $invite_code);//bind param
        $check_org_inv_code->execute();//execute stmt
        $test_result = $check_org_inv_code->get_result();//get result
        if ($test_result->num_rows > 0) {// if org exists
            $check_org_inv_code_result = $test_result->fetch_assoc();
            $organization_id = $check_org_inv_code_result['organization_id'];//org id var
            //stmt to add member to the org
            $stmt = $conn->prepare("INSERT INTO organization_members (organization_id, user_id, member_role, hourly_rate) VALUES (?, ?, ?, ?)");

            $temp_role = "standard";//temp role for org
            $temp_wage = 15;//temp base pay for org

            //bind param to join org
            $stmt->bind_param("iisi", $organization_id, $user_id, $temp_role, $temp_wage);
            if ($stmt->execute()) {//execute stmt, redirect to dashboard after adding user to org
                $error_msg = "Joined Organization Successfully";
                header("Location: todo/dashboard.php");
                exit;
            }
            //if error joining org
            else {
                $error_msg = "Error Joining Organization";
            }
            $stmt->close();
        }
        //if invite code is not valid
        else {
            $error_msg = "Invite Code Not Valid";
        }
        $check_org_inv_code->close();
    }
    else {
        #$error_msg = 'POST NOT FOUND';
    }

    $check_org_stmt->close();
    



?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Join Organization</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!-- Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Join Organization</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">

                <form action="join_organization.php" id="loginForm" method="POST">
                    <label for="invitecode-msg">Invite Code</label><br>
                    <input id="invitecode-msg" name="invitecode-msg" type="text" maxlength="12"><br>
                </form>
                <?php echo "<h4 style='color:red;''>$error_msg</h4>"; ?><!--Error Heading-->

            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="loginForm">Join Organization</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
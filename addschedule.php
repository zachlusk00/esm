<?php
    session_start();//start session
    include "scripts/auth.php";//authenticate user
    include "scripts/db_conn.php";//establish connection with db
    
    $error_msg = '';//init error message

    //stmt to check if user part of org and to get org role
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);//bind param
    $role_stmt->execute();//execute db stmt
    $role_stmt_result = $role_stmt->get_result();//get result
    //if user is part of org
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $role = $role_result['member_role'];//store role as var
        $org_id = $role_result['organization_id'];//store org id as var
        //if user is owner or manager proceed
        if ($role === "owner" || $role === "manager") {
            //if email, date, start time, end time, patient first name, and patient last name found in POST
            if (isset($_POST['email']) && isset($_POST['date']) && isset($_POST['start_time']) && isset($_POST['end_time']) && isset($_POST['patient_fname']) && isset($_POST['patient_lname'])) {
                //validate email and save POST info as vars
                if (filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL)) {
                    $email = trim($_POST['email']);//save email as var
                    $date = trim($_POST['date']);//save date as var
                    $start_time = trim($_POST['start_time']);//save start time as var
                    $end_time = trim($_POST['end_time']);//save end time as var
                    $patient_fname = trim($_POST['patient_fname']);//save patient fname as var
                    $patient_lname = trim($_POST['patient_lname']);//save patient lname as var

                    //echo $date;

                    //db stmt to find user id for email provided in form for user being given new shift
                    $user_id_target_stmt = $conn->prepare("SELECT * FROM users WHERE user_email = ?");
                    $user_id_target_stmt->bind_param("s", $email);
                    $user_id_target_stmt->execute();
                    $user_id_target_stmt_result = $user_id_target_stmt->get_result();
                    //if user id is found
                    if ($user_id_target_stmt_result->num_rows > 0) {
                        $user_id_target_result = $user_id_target_stmt_result->fetch_assoc();
                        $user_id_target = $user_id_target_result["user_id"]; //store target user id as var
                        //stmt to see if user id is part of org
                        $org_check_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
                        $org_check_stmt->bind_param("i", $user_id_target);
                        $org_check_stmt->execute();
                        $org_check_stmt_result = $org_check_stmt->get_result();
                        //if user is part of org
                        if ($org_check_stmt_result->num_rows > 0) {
                            $org_check_result = $org_check_stmt_result->fetch_assoc();
                            $org_check = $org_check_result['organization_id'];//save target user id org id as var
                            $target_user_member_id = $org_check_result['member_id'];//save member id of target user as var
                            $shift_covered = false;//set shift as not covered for time off requests
                            //if target user org id and owner or manager org id is same
                            if ($org_check === $org_id) {
                                #$stmt = "INSERT INTO shifts (user_id, member_id, shift_date, start_time, end_time) VALUES ('$user_id', '$member_id', '$date', '$start_time', '$end_time')"; 
                                
                                #CHECK THAT SHIFT DOESNT ALREADY EXIST
                                $verify_shift_stmt = $conn->prepare("SELECT * FROM shifts WHERE user_id = ? AND shift_date = ?");
                                $verify_shift_stmt->bind_param("is", $user_id_target, $date);
                                $verify_shift_stmt->execute();
                                $verify_shift_stmt_result = $verify_shift_stmt->get_result();
                                //if shift already is created for that date
                                if ($verify_shift_stmt_result->num_rows > 0) {
                                    $error_msg = "FAILED TO CREATE DUPLICATE SHIFT";
                                }
                                //if shift does not exist already, create it
                                else {
                                    $stmt = $conn->prepare("INSERT INTO shifts (user_id, organization_id, shift_date, start_time, end_time, patient_fname, patient_lname, shift_covered) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                                    $stmt->bind_param("iisssssi", $user_id_target, $org_check, $date, $start_time, $end_time, $patient_fname, $patient_lname, $shift_covered);
                                    // create shift successful
                                    if ($stmt->execute()) {
                                        $error_msg = "Created Shift Successfully.";
                                        header("Location: todo/dashboard.php");
                                        exit;
                                    }
                                    //create shift failed
                                    else {
                                        $error_msg = "FAILED TO CREATE SHIFT";
                                    }
                                }
                            //if target user org id does not equal manager or owner org id display error
                            }
                            else {
                                $error_msg = "TARGET USER IS A PART OF ANOTHER ORGANIZATION";
                            }
                        }
                        //if target user is not part of an org display error
                        else {
                            $error_msg = "TARGET USER NOT A PART OF AN ORG";
                        }
                    }
                    //if target user does not exist display error
                    else {
                        $error_msg = "NO TARGET USER FOUND";
                    }
                }
                //if email is not valid, display error
                else {
                    $error_msg = "EMAIL NOT VALIDATED";
                }
            //if post not found
            }
            else {
                #$error_msg = "POST NOT FOUND";
            }
        }
        //if not owner or manager account redirect to dashboard
        else {
            $error_msg = "INSUFFICIENT ROLE";
            header("Location: todo/dashboard.php");
            exit;
        }
    }
    //if user tries to create shift and is not part of org redirect to dashboard
    else {
        $error_msg = "YOU ARE NOT A PART OF AN ORGANIZATION";
        header("Location: todo/dashboard.php");
        exit;
    }
    $conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Add Shift</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Create Shift</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">
                <!--Form-->
                <form action="addschedule.php" id="createAccountForm" method="POST">
                    <label for="email">Email</label><br>
                    <input id="email" name="email" type="text" maxlength="100"><br>
                    <label for="date">Date</label><br>
                    <input id="date" name="date" type="date" maxlength="100"><br>
                    <label for="start_time">Start Time</label><br>
                    <input id="start_time" name="start_time" type="time" maxlength="100"><br>
                    <label for="end_time">End Time</label><br>
                    <input id="end_time" name="end_time" type="time" maxlength="100"><br>

                    <label for='patient_fname'>Patient First Name</label><br>
                    <input id='patient_fname' name='patient_fname' type='text' maxlength='100'><br>

                    <label for='patient_lname'>Patient Last Name</label><br>
                    <input id='patient_lname' name='patient_lname' type='text' maxlength='100'><br>
                </form>
                <?php echo "<h4 style='color:red;''>$error_msg</h4>"; ?><!--Error Message-->

            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="createAccountForm">Add Schedule</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
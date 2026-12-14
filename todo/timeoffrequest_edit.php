<?php
    session_start();//start session
    include "../scripts/auth.php";//authenticate user
    include "../scripts/db_conn.php";//establish connection with DB

    #$user_id = 2; //hardcoded user id for testing
    #CHECK MEMBER_ID
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);
    $role_stmt->execute();
    $role_stmt_result= $role_stmt->get_result();
    #IF MEMBER_ID FOUND
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $role = $role_result['member_role'];//store role as var
        #$role = 'manager';
        $organization_id = $role_result['organization_id'];//store org id as var

        #INSUFFICIENT ROLE
        //if not owner or manager account
        if ($role !== 'owner' && $role !== 'manager') {
            header("Location: dashboard.php");//redirect to dashboad
            exit;
        }
        
        //db stmt to get org name from org id
        $org_name_stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
        $org_name_stmt->bind_param("i", $organization_id);
        $org_name_stmt->execute();
        $org_name_stmt_result = $org_name_stmt->get_result();
        //IF ORG NAME FOUND
        if ($org_name_stmt_result->num_rows > 0) {
            $org_name_result = $org_name_stmt_result->fetch_assoc();
            $org_name = trim($org_name_result['organization_name']);//save org name as var
        }
        #IF ORG NAME NOT FOUND
        else {
            $org_name = "ORG NAME NOT FOUND";
        }
        $org_name_stmt->close();
    }
    #IF MEMBER_ID NOT FOUND
    else {
        #echo "Not Part of An Organization";
        header("Location: dashboard.php");//redirect to dashboard
        exit;
    }

    #REMOVE FROM SHIFTS AND SET STATUS TO APPROVED
    //if time-off request approve button pressed and date from post is set
    if (isset($_POST['approve']) && isset($_POST['date_id'])) {
        $target_user_id_post = (int)$_POST['approve'];//save user id from approve button as var
        $target_date = $_POST['date_id'][$target_user_id_post];//save date as var

        
        //db stmt to find time off request 
        $shift_stmt = $conn->prepare("SELECT * FROM time_off_requests WHERE request_id = ?");
        $shift_stmt->bind_param("i", $target_user_id_post);
        $shift_stmt->execute();
        $shift_stmt_result = $shift_stmt->get_result();
        //if db executed successfuly and found time-off request
        if ($shift_stmt_result->num_rows > 0) {
            $shift_result = $shift_stmt_result->fetch_assoc();
            $date = $shift_result['shift_date'];//save date as var
            $user_request_id = $shift_result['user_id'];//save user id as var

            $status = 'approved';//time-off request status approved var

            #CHANGE STATUS IN TIME OFF REQUEST DB
            $status_stmt = $conn->prepare("UPDATE time_off_requests SET request_action = ? WHERE request_id = ? AND organization_id = ?");
            $status_stmt->bind_param("sii", $status, $target_user_id_post, $organization_id);
            $status_stmt->execute();

            #REMOVE SHIFT FROM SHIFTS DB
            $remove_shift_stmt = $conn->prepare("DELETE FROM shifts WHERE user_id = ? AND organization_id = ? AND shift_date = ?");
            $remove_shift_stmt->bind_param("iis", $user_request_id, $organization_id, $date);
            $remove_shift_stmt->execute();

        }

        #echo $target_date;
    }

    #SET STATUS TO DENIED
    //if deny button pressed and date post found
    if (isset($_POST['deny']) && isset($_POST['date_id'])) {
        $target_user_id_post = (int)$_POST['deny'];//save user id as var
        $target_date = $_POST['date_id'][$target_user_id_post];//save date as var

        
        //db stmt to find time off request from user id
        $shift_stmt = $conn->prepare("SELECT * FROM time_off_requests WHERE request_id = ?");
        $shift_stmt->bind_param("i", $target_user_id_post);
        $shift_stmt->execute();
        $shift_stmt_result = $shift_stmt->get_result();
        //if time off request found
        if ($shift_stmt_result->num_rows > 0) {
            $shift_result = $shift_stmt_result->fetch_assoc();
            $date = $shift_result['shift_date'];//save date as var
            $user_request_id = $shift_result['user_id'];//save user id as var

            $status = 'denied';//save status of time off request as denied

            #CHANGE STATUS
            $status_stmt = $conn->prepare("UPDATE time_off_requests SET request_action = ? WHERE request_id = ? AND organization_id = ?");
            $status_stmt->bind_param("sii", $status, $target_user_id_post, $organization_id);
            $status_stmt->execute();
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM View Time-Off Requests</title>
    <link rel="stylesheet" href="../templates/template1.css">
</head>
<body>
    <!--Nav Bar-->
    <div class="nav-bar-container">
        
        <div class="nav-logo"><form action="dashboard.php" id=navForm method="POST"><button>Back</button></form></div><!--Back Button-->
        <div class="nav-header">
            <h1>Employee Management and Scheduling</h1><!--Heading-->
        </div>
        <div class="nav-buttons"></div><!--Nav Buttons-->
    </div>
    <div class="content-container">
        <div class="form-container" id="container-alt-style">
            <div class="form-container-top" id="top-alt-style">
                <h2>Time-Off Requests</h2><!--Form Heading-->
            </div>
            <!--Form-->
            <div class="table-form">
                <form method="POST" action="">
                    <table>
                        <!--Table Heading Columns-->
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Reason</th>
                                <!--Role check to prevent standard users from taking action on time-off requests if they make it past role check-->
                                <?php
                                    if ($role !== 'standard') {
                                        echo "<th>Action</th>";
                                    }
                                ?>
                                
                            </tr>
                        </thead>
                        <!--Table Body-->
                        <tbody>
                            <?php
                                #TODO: REWORK AND FIX - IF MORE THAN 1 SHIFT ON 1 DAY, WILL BREAK - POSTPONED TO MAINTENANCE PHASE
                                //stmt to find all time-off requests available within organization
                                $stmt_tor = $conn->prepare("SELECT * FROM time_off_requests WHERE organization_id = ? AND request_action = ?");
                                $action = "await";
                                $stmt_tor->bind_param("is", $organization_id, $action);
                                $stmt_tor->execute();
                                $stmt_tor_result = $stmt_tor->get_result();
                                //if stmt successful and time off requests are found
                                if ($stmt_tor_result->num_rows > 0) {
                                    //while loop to display each request row from result
                                    while ($row = $stmt_tor_result->fetch_assoc()) {
                                        $target_user_id = $row['user_id'];//save target user id as var
                                        $target_shift_date = $row['shift_date'];//save target shift date as var
                                        $target_request_reason = $row['request_reason'];//save target reason as var
                                        $target_request_id = $row['request_id'];//save target request id as var

                                        //db stmt to get target user first and last names
                                        $user_id_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
                                        $user_id_stmt->bind_param("i", $target_user_id);
                                        $user_id_stmt->execute();
                                        $user_id_stmt_result = $user_id_stmt->get_result();
                                        if ($user_id_stmt_result->num_rows > 0) {
                                            $target_user_fname_result = $user_id_stmt_result->fetch_assoc();
                                            $target_user_fname = $target_user_fname_result['user_firstname'];//save target first name as var
                                            $target_user_lname = $target_user_fname_result['user_lastname'];//save target last name as var
                                        }

                                        //format display name to have both first and last name
                                        $display_name = strtoupper($target_user_fname) . " " . strtoupper($target_user_lname);

                                        //stmt to find shift that matches time off request date
                                        $user_time_stmt = $conn->prepare("SELECT * FROM shifts WHERE user_id = ? AND shift_date = ? AND organization_id = ?");
                                        $user_time_stmt->bind_param("isi", $target_user_id, $target_shift_date, $organization_id);
                                        $user_time_stmt->execute();
                                        $user_time_stmt_result = $user_time_stmt->get_result();
                                        //if shift found
                                        if ($user_time_stmt_result->num_rows > 0 ) {
                                            $user_time_result = $user_time_stmt_result->fetch_assoc();
                                            $target_shift_start = $user_time_result['start_time'];//save start time as var
                                            $target_shift_end = $user_time_result['end_time'];//save end time as var
                                        }
                                        //display time off request information in table row
                                        echo "<tr>";
                                        echo "<td>" . $display_name . "</td>";
                                        echo "<td>" . $target_shift_date . "</td>";
                                        echo "<td>" . $target_shift_start . "</td>";
                                        echo "<td>" . $target_shift_end . "</td>";
                                        echo "<td>" . $target_request_reason . "</td>";
                                        //action row for users that are not standard users
                                        if ($role !== 'standard') {
                                            echo "<td>";
                                            echo "<input type='hidden' name='date_id[$target_request_id]' value='$target_shift_date'>";
                                            echo "<button type='submit' name='approve' value='$target_request_id'>Approve</button>";//approve button
                                            echo "<button id='delete-btn' type='submit' name='deny' value='$target_request_id'>Deny</button>";//deny button
                                            echo "</td>";
                                        }

                                        echo "</tr>";

                                    }
                                }

                            ?>
                        </tbody>
                    </table>
                </form>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
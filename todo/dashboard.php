<?php
    #https://stackoverflow.com/questions/5883571/get-next-and-previous-day-with-php
    #https://stackoverflow.com/questions/1394791/adding-one-day-to-a-date
    #https://stackoverflow.com/questions/3317730/putting-a-php-variable-in-a-html-form-value
    #https://stackoverflow.com/questions/16757728/creating-new-date-time-from-string
    session_start();//start session
    include "../scripts/auth.php";//authenticate user
    include "../scripts/db_conn.php";//establish connection with db

    $in_org = null;//init in org var
    $has_shift = null;//init has shift var

    date_default_timezone_set('America/New_York');//set timezone
    #echo date("Y-m-d", time());


    #CHECK ORG MEMBERSHIP
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);
    $role_stmt->execute();
    $role_stmt_result= $role_stmt->get_result();
    #IF MEMBERSHIP FOUND
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $role = $role_result['member_role'];//save role as var
        $organization_id = $role_result['organization_id'];//save org id as var
        $hourly_rate = $role_result['hourly_rate'];//save hourly rate as var
        $in_org = true;//set in org var as true

        $org_name_stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
        $org_name_stmt->bind_param("i", $organization_id);
        $org_name_stmt->execute();
        $org_name_stmt_result = $org_name_stmt->get_result();
        #IF ORG NAME FOUND
        if ($org_name_stmt_result->num_rows > 0) {
            $org_name_result = $org_name_stmt_result->fetch_assoc();
            $org_name = trim($org_name_result['organization_name']);
        }
        #IF ORG NAME NOT FOUND
        else {
            $org_name = "Org Name Not Found";
        }
        $org_name_stmt->close();
    }
    #IF MEMBERSHIP NOT FOUND
    else {
        #echo "Not Part of An Organization";
        $org_name = "Not Part of Organization"; //org name is not part of org
        $in_org = false; // set in org as false
        $role = 'standard'; //set role to standard
    }

    
    //if next shift btn pressed and date post found
    if (isset($_POST['next-shift']) && isset($_POST['date'])) {
        #echo $_POST['date'];
        $current_datetime = DateTime::createFromFormat('Y-m-d', $_POST['date']);//format date
        $current_datetime->modify('+1 day');//add 1 day to date
        $current_datetime = $current_datetime->format('Y-m-d');//reformat date for display
        #echo $current_datetime;
    }
    //if prev shift btn pressed and date post found
    else if (isset($_POST['prev-shift']) && isset($_POST['date'])) {
        #echo $_POST['date'];
        $current_datetime = DateTime::createFromFormat('Y-m-d', $_POST['date']);//format date
        $current_datetime->modify('-1 day');//subtract day from date
        $current_datetime = $current_datetime->format('Y-m-d');//reformat date
        #echo $current_datetime;
    }
    //if no prev or next btn pressed use current date
    else {
        $current_datetime = date("Y-m-d", time());
        #echo $current_datetime;
    }

    //if logout btn pressed, redirect to logout php script page
    if (isset($_POST['logout-btn'])) {
        header("Location: ../scripts/logout.php");
        exit;
    }
    //if organization btn is pressed, goto organization page
    if (isset($_POST['organization-btn'])) {
        header("Location: organization.php");
        exit;
    }
    //if time off request btn is pressed, goto time off request edit page
    if (isset($_POST['timeoffreq-btn'])) {
        header("Location: timeoffrequest_edit.php");
        exit;
    }
    //if create announcement btn is pressed goto create announcement page
    if (isset($_POST['create-announcement-btn'])) {
        header("Location: ../create_announcement.php");
        exit;
    }
    //if create shift btn pressed, goto add scheduled page
    if (isset($_POST['add-shift-btn'])) {
        header("Location: ../addschedule.php");
        exit;
    }
    //if view schedule btn pressed goto view schedule btn. STILL A WORK IN PROGRESS FOR MAINTENANCE PHASE 
    if (isset($_POST['view-schedule-btn'])) {
        header("Location: view_schedule.php");
        exit;
    }
    //if request off btn pressed goto time off request webpage
    if (isset($_POST['request-off-btn'])) {
        header("Location: ../timeoffrequest.php");
        exit;
    }
    //if support btn pressed, redirect to google form for support ticket creation
    if (isset($_POST['support-btn'])) {
        header("Location: https://forms.gle/s2GUmWkUsQn45ExM9");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Dashboard</title>
    <link rel="stylesheet" href="../templates/template1.css">
</head>
<body>
    <!--Nav Bar-->
    <div class="nav-bar-container">
        <div class="nav-logo"></div>
        <div class="nav-header">
            <h1>Employee Management and Scheduling</h1><!--Heading-->
        </div>
        <!--Nav btns-->
        <div class="nav-buttons">
            <form action="" id=navForm method="POST">
                <button type='submit' name='support-btn'>Support</button><!--support btn-->
                <button type='submit' name='organization-btn'>Organization</button><!--org btn-->
                <button type='submit' name='logout-btn'>Logout</button><!--logout btn-->
            </form>
        </div>
    </div>
    <!--DASHBOARD CONTAINER-->
    <div class="dashboard_container">
        <div class="dashboard_left_layout">
            <!--USER INFO DISPLAY-->
            <div class="dashboard_usercontrol_userinfo_layout">
                <div class="dashboard_userinfo_layout">
                    <h2>User Information</h2><!--user info heading-->
                    <br>
                    <!--display user email-->
                    <p><strong>Email: </strong><?php echo $user_email; ?></p>
                    <?php 
                    //if user is in org, display org name, role, and hourly rate under user info
                        if ($in_org === true) {
                            echo '<p><strong>Organization: </strong>'. $org_name .'</p>';
                            echo '<p><strong>Member Role: </strong>'. $role .'</p>';
                            echo '<p><strong>Hourly Rate: </strong>$'. $hourly_rate .'</p>';
                        }
                        //if not in org display not in org
                        else {
                            echo '<p><strong>Organization: </strong>'. $org_name .'</p>';
                        }
                    
                    ?>
                </div>
                <!--ORG BTN DISPLAY FOR AUTHORIZED USERS-->
                <div class="dashboard_admincontrol_layout">
                    <h2>Organization Controls</h2>
                    <?php 
                    //if user is not a standard user, do not display org controls
                        if ($role !== 'standard') {
                            echo "<form action='' id=adminControlForm method='POST'>";
                            echo "<button type='submit' name='create-announcement-btn'>Create Announcement</button>";
                            echo "<button type='submit' name='add-shift-btn'>Add Shift</button>";
                            echo "<button type='submit' name='timeoffreq-btn'>Time-Off Requests</button>";
                            echo "</form>";
                        }
                    ?>
                    
                </div>
            </div>
        </div>
        <!--CENTER DASHBOARD DISPLAY FOR SHIFTS-->
        <div class="dashboard_center_layout">
            <div class="dashboard_shift_layout">
                <?php
                    

                    //SCHEDULE SHIFT DISPLAY
                    //stmt to get current shift for selected date
                    $get_shift_stmt = $conn->prepare("SELECT * FROM shifts WHERE user_id = ? AND shift_date = ?");
                    $get_shift_stmt->bind_param("is", $user_id, $current_datetime);
                    $get_shift_stmt->execute();
                    $get_shift_stmt_result = $get_shift_stmt->get_result();
                    //if shift found display shift
                    if ($get_shift_stmt_result->num_rows > 0) {
                        $get_shift_result = $get_shift_stmt_result->fetch_assoc();
                        $shift_date = $get_shift_result['shift_date'];//save date as var
                        $shift_start_time = $get_shift_result['start_time'];//save start time as var
                        $shift_end_time = $get_shift_result['end_time'];//save end time as var

                        $shift_patient_fname = $get_shift_result['patient_fname'];//save patient fname as var
                        $shift_patient_lname = $get_shift_result['patient_lname'];//save patient lname as var
                        $shift_patient_display = strtoupper($shift_patient_fname) . " " . strtoupper($shift_patient_lname);//fomat patient name

                        $has_shift = true;//set has shift to true
                    }
                    else {
                        $has_shift = false;//set has shift to false
                    }

                    //if a user is part of an org, and has a shceduled shift, display the shoift
                    if ($in_org === true && $has_shift === true) {
                        echo 
                        '<div class="shift_header_layout">' .
                            '<form id=navForm method="POST">' .
                                '<button type="submit" name="prev-shift">Previous</button>' .//previous btn
                                '<h1>Scheduled Shift</h1>' . 
                                '<button type="submit" name="next-shift">Next</button>' .//next btn
                                '<input type="hidden" name="date" value="' . htmlspecialchars($current_datetime) . '">' .//hidden input value to capture date for POST
                            '</form>' .
                            '</div>' .
                            '<div class="shift_content_layout">' .//SHIFT INFORMATION DISPLAY
                                '<br>' .
                                '<p><strong>Date: </strong>' . $shift_date . '</p>' .
                                '<p><strong>Start Time: </strong>' . $shift_start_time . '</p>' .
                                '<p><strong>End Time: </strong>' . $shift_end_time . '</p>' . 
                                '<p><strong>Assigned Patient: </strong>' . $shift_patient_display . '</p>' .
                                '<form id=navForm method="POST">' .
                                    '<button type="submit" name="view-schedule-btn">View Full Schedule</button>' .//view full schedule btn, WORK IN PROGRESS
                                    '<button type="submit" name="request-off-btn">Request Off</button>' .//request off btn
                                '</form>' .
                            '</div>' .
                        '</div>';
                    }
                    //if user is not part of an org, do not display shift info, and btns will not work
                    else if ($in_org === false) {
                        echo 
                        '<div class="shift_header_layout">' .
                            '<form id=navForm>' .
                                '<button>Previous</button>' .
                                '<h1>Scheduled Shift</h1>' . 
                                '<button>Next</button>' .
                            '</form>' .
                            '</div>' .
                            '<div class="shift_content_layout">' .
                                '<br>' .
                                '<p><strong>Not Part of Organization</strong></p>' .
                            '</div>' .
                        '</div>';
                    }
                    //if user is not part of an org, and has no shift scheduled, do not display shift info, and btns will not work
                    else {
                        echo 
                        '<div class="shift_header_layout">' .
                            '<form id=navForm method="POST">' .
                                '<button type="submit" name="prev-shift">Previous</button>' .
                                '<h1>Scheduled Shift</h1>' . 
                                '<button type="submit" name="next-shift">Next</button>' .
                                '<input type="hidden" name="date" value="' . htmlspecialchars($current_datetime) . '">' .
                            '</form>' .
                            '</div>' .
                            '<div class="shift_content_layout">' .
                                '<br>' .
                                '<p><strong>No Shifts Found</strong></p>' .
                            '</div>' .
                        '</div>';
                    }
                ?>
        </div>
        <!--RIGHT SIDE OF DASHBOARD-->
        <div class="dashboard_right_layout">
            <div class="dashboard_announcements_layout">
                <?php
                    //ANNOUNCEMENTS DISPALY
                    $top_announcement_msg = "No new announcement.";//init top announcement msg
                    $bottom_announcement_msg = "No new announcement.";//init bottom announcement msg

                    //stmt to get announcements ordered in descending order with a limit of 2 records captured
                    $announcement_stmt = $conn->prepare("SELECT * FROM announcements WHERE organization_id = ? ORDER BY announcment_id DESC LIMIT 2");
                    $announcement_stmt->bind_param("i", $organization_id);
                    $announcement_stmt->execute();
                    $announcement_stmt_result = $announcement_stmt->get_result();
                    //if announcements are found
                    if ($announcement_stmt_result->num_rows > 0) {
                        $top_announcement = $announcement_stmt_result->fetch_assoc();
                        $top_announcement_msg = $top_announcement['announcement_msg'];//set top announcement to most recent announcment posted
                        if ($announcement_stmt_result->num_rows > 1) {
                            $bottom_announcement = $announcement_stmt_result->fetch_assoc();
                            $bottom_announcement_msg = $bottom_announcement['announcement_msg'];//set bottom announcement to 2nd most recent annoucnement posted
                        }
                    }

                ?>
                <!--TOP ANNOUNCEMENT DISPLAY-->
                <div class="dashboard_announcement">
                    <h2>Announcement</h2>
                    <?php echo '<p>' . $top_announcement_msg . '</p>'; ?>
                </div>
                <!--BOTTOM ANNOUNCEMENT DISPLAY-->
                <div class="dashboard_announcement">
                    <h2>Announcement</h2>
                    <?php echo '<p>' . $bottom_announcement_msg . '</p>'; ?>
                </div>
            </div>
        </div>
    </div>]
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
<?php
    //NOTE. THIS WEBPAGE IS STILL IN DEVELOPMENT AND IS NOT COMPLETE
    //THIS WEBPAGE IS FOR UPCOMING UPDATE IN ONGOING MAINTENANCE PHASE FOR ORG OWNER AND MANAGER TO VIEW FULL SCHEDULES, REQUESTED BY STAKEHOLDERS
    session_start();//start session
    include "../scripts/auth.php";//authenticate user
    include "../scripts/db_conn.php";//establish db connection

    #$user_id = 2;
    #CHECK MEMBER_ID
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);
    $role_stmt->execute();
    $role_stmt_result= $role_stmt->get_result();
    #IF MEMBER_ID FOUND
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $member_id = $role_result['member_id'];//store member id as var
        $role = $role_result['member_role'];//store role as var
        $organization_id = $role_result['organization_id'];//store org id as var
        
        //CHECK FOR ORG NAME
        $org_name_stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
        $org_name_stmt->bind_param("i", $organization_id);
        $org_name_stmt->execute();
        $org_name_stmt_result = $org_name_stmt->get_result();
        //IF ORG NAME FOUND
        if ($org_name_stmt_result->num_rows > 0) {
            $org_name_result = $org_name_stmt_result->fetch_assoc();
            $org_name = trim($org_name_result['organization_name']);//store org name as var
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
        if ($user_account_type === "owner") {
            #REDIRECT TO CREATE AN ORGANIZATION PAGE
        }
        else {
            #REDIRECT TO JOIN AN ORGANIZATION PAGE
        }
    }

    #EDIT SHIFT
    //if edit button is pressed
    if (isset($_POST['edit']) && $_POST['edit'] !== null) {
        $selected_user_id = $_POST['edit'];//get user id from edit button pressed
    }
    else {
        $selected_user_id = null;//user id is null if not being edited
    }

    #SAVE SHIFT INFO BUTTON
    if (isset($_POST['save'])) {
        $save_target_id = (int)$_POST['save']; #HAVE TO USE TYPE CAST AS IT WILL SAVE AS STRING
        
        //POST is array of var and target user id
        $save_new_start_time = $_POST['start_time'][$save_target_id];//store new start time as var
        $save_new_end_time = $_POST['end_time'][$save_target_id];//store new end time as var
        $save_new_shift_date = $_POST['shift_date'][$save_target_id];//store new shift date as var

        //db stmt to update shift
        $save_stmt = $conn->prepare("UPDATE shifts SET start_time = ?, end_time = ? WHERE user_id = ? AND organization_id = ? AND shift_date = ?");
        $save_stmt->bind_param("ssiis", $save_new_start_time, $save_new_end_time, $save_target_id, $organization_id, $save_new_shift_date);
        $save_stmt->execute();
        $save_stmt->close();
    }

    #DELETE SHIFT BUTTON
    if (isset($_POST['delete'])) {
        $save_target_id = (int)$_POST['delete']; #HAVE TO USE TYPE CAST AS IT WILL SAVE AS STRING
        $save_new_shift_date = $_POST['shift_date'][$save_target_id]; //store new date var

        $delete_stmt = $conn->prepare("DELETE FROM shifts WHERE user_id = ? AND organization_id = ? AND shift_date = ?");
        $delete_stmt->bind_param("iis", $save_target_id, $organization_id, $save_new_shift_date);
        $delete_stmt->execute();
        $delete_stmt->close();

    }

    $role_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM View Schedule</title>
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
                <h2>Schedule<br><?php $current_datetime = date("Y-m-d"); echo $current_datetime ?></h2><!--Display Current Date on Form-->
            </div>
            <!--Schedule Table-->
            <div class="table-form">
                <form method="POST" action="">
                    <table>
                        <!--Table Header Columns-->
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Date</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <!--Action Column Hidden From Standard Users-->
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

                                //db stmt to select all shifts from an org on a specific date
                                $stmt = $conn->prepare("SELECT * FROM shifts WHERE organization_id = ? AND shift_date = ?");
                                $stmt->bind_param("is", $organization_id, $current_datetime);
                                $stmt->execute();
                                $stmt_result = $stmt->get_result();
                                //if stmt executes successfully and results are found
                                if ($stmt_result->num_rows > 0) {
                                    //while loop for each row in db result
                                   while ($row = $stmt_result->fetch_assoc()) {
                                        $target_user_id = $row['user_id'];//store target user id var
                                        $target_shift_date = $row['shift_date'];//store shift date as var
                                        $target_start_time = $row['start_time'];//store start time as var
                                        $target_end_time = $row['end_time'];//store end time as var

                                        //stmt to get target user first and last name
                                        $user_id_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
                                        $user_id_stmt->bind_param("i", $target_user_id);
                                        $user_id_stmt->execute();
                                        $user_id_stmt_result = $user_id_stmt->get_result();
                                        if ($user_id_stmt_result->num_rows > 0) {
                                            $target_user_fname_result = $user_id_stmt_result->fetch_assoc();
                                            $target_user_fname = $target_user_fname_result['user_firstname'];//store target user name as var
                                            $target_user_lname = $target_user_fname_result['user_lastname'];//store target last name as var
                                        }
                                        #$selected_user_id = "";
                                        //set is editing to true if target user id is equal to selected user
                                        $is_editing = ($selected_user_id == $target_user_id);
                                    
                                        //format display name to include both first and last names
                                        $display_name = strtoupper($target_user_fname) . " " . strtoupper($target_user_lname);

                                        echo "<tr>";
                                        #DISPLAY NAME
                                        echo "<td>" . $display_name . "</td>";

                                        #DISPLAY SCHEDULE DATE
                                        #https://stackoverflow.com/questions/3676127/how-do-i-make-a-text-input-non-editable

                                        echo "<td>";
                                            //if editing row
                                            if ($is_editing) {
                                                echo "<input type='date' name='shift_date[$target_user_id]' value='$target_shift_date' readonly>";
                                                
                                            }
                                            else {
                                                #HIDDEN INPUT FOR DELETE
                                                echo "<input type='hidden' name='shift_date[$target_user_id]' value='$target_shift_date' readonly>";

                                                echo "$target_shift_date";
                                            }
                                        echo "</td>";

                                        #echo "<td>" . $current_datetime . "</td>";

                                        #START TIME COLUMN
                                        echo "<td>";
                                            if ($is_editing) {
                                                echo "<input type='time' name='start_time[$target_user_id]' value='$target_start_time'>";
                                                
                                            }
                                            else {
                                                echo "$target_start_time";
                                            }
                                        echo "</td>";

                                        #END TIME COLUMN
                                        echo "<td>";
                                            if ($is_editing) {
                                                echo "<input type='time' name='end_time[$target_user_id]' value='$target_end_time'>";
                                                
                                            }
                                            else {
                                                echo "$target_end_time";
                                            }
                                        echo "</td>";

                                        #ACTION BUTTONS CoLUMN
                                        if ($role !== 'standard') {
                                            echo "<td>";
                                            if ($is_editing) {
                                                echo "<button type='submit' name='save' value='$target_user_id'>Save</button>";
                                                echo "<button id='delete-btn' type='submit' name='cancel'>Cancel</button>";
                                            }
                                            else {
                                                echo "<button type='submit' name='edit' value='$target_user_id'>Edit</button>";
                                                echo "<button id='delete-btn' type='submit' name='delete' value='$target_user_id'>Delete</button>";
                                            }
                                            echo "</td>";
                                        }
                                        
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
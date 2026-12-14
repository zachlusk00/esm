<?php
    #gave inspiration to use array for table rows for identifying user id
    #https://stackoverflow.com/questions/46619727/how-can-edit-records-in-a-php-table-by-clicking-an-edit-button
    #https://stackoverflow.com/questions/13506616/how-to-edit-and-save-rows-in-a-table-using-php
    #https://stackoverflow.com/questions/6230131/how-to-update-database-from-dynamically-created-webpage-php-mysql
    #https://www.askingbox.com/question/php-get-dynamic-post-variables-from-form
    session_start();//start session
    include "../scripts/auth.php";//authenticate user
    include "../scripts/db_conn.php";//establish connection with db

    #$user_id = 2;
    #CHECK MEMBER_ID
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);
    $role_stmt->execute();
    $role_stmt_result= $role_stmt->get_result();
    #IF MEMBER_ID FOUND
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $role = $role_result['member_role'];//save role as var
        $organization_id = $role_result['organization_id'];//save org id as var
        $hourly_rate = $role_result['hourly_rate'];//save hourly rate as var

        //stmt to get org name and invite code
        $org_name_stmt = $conn->prepare("SELECT * FROM organizations WHERE organization_id = ?");
        $org_name_stmt->bind_param("i", $organization_id);
        $org_name_stmt->execute();
        $org_name_stmt_result = $org_name_stmt->get_result();
        //IF ORG NAME FOUND
        if ($org_name_stmt_result->num_rows > 0) {
            $org_name_result = $org_name_stmt_result->fetch_assoc();
            $org_name = trim($org_name_result['organization_name']);// save org name as var
            $org_code = $org_name_result['organization_invite_code'];//save org code as var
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
        //if user is owner account, redirect to create org page
        if ($user_account_type === "owner") {
            #REDIRECT TO CREATE AN ORGANIZATION PAGE
            header("Location: ../create_organization.php");
            exit;
        }
        //if user is not owner account, redirect to join org page
        else {
            #REDIRECT TO JOIN AN ORGANIZATION PAGE
            header("Location: ../join_organization.php");
            exit;
        }
    }

    # EDIT BUTTON
    //if edit button is pressed 
    if (isset($_POST['edit']) && $_POST['edit'] !== null) {
        $selected_user_id = $_POST['edit'];//save user id from edit button post
    }
    //if edit button not pressed, user id is set to null meaning not being edited
    else {
        $selected_user_id = null;
    }

    # SAVE BUTTON
    if (isset($_POST['save'])) {
        $save_target_id = (int)$_POST['save']; #HAVE TO USE TYPE CAST AS IT WILL SAVE AS STRING

        $save_new_role = $_POST['member_role'][$save_target_id];//save role as var from edited row
        $save_hourly_rate = $_POST['hourly_rate'][$save_target_id];//save hourly rate as var from edited row

        #echo "[SAVED INFO] TARGET_ID = '$save_target_id', NEW_ROLE = '$save_new_role', HOURLY_RATE = '$save_hourly_rate'";

        //db stmt to update org member role and hourly rate
        $save_stmt = $conn->prepare("UPDATE organization_members SET member_role = ?, hourly_rate = ? WHERE user_id = ?");
        $save_stmt->bind_param("sii", $save_new_role, $save_hourly_rate, $save_target_id);
        $save_stmt->execute();
        $save_stmt->close();
    }
    
    //if back button pressed
    if (isset($_POST['back-btn'])) {
        header("Location: dashboard.php");//redirect to dashboard
        exit;
    }

    #DELETE BUTTON
    if (isset($_POST['delete'])) {
        $delete_target_id = (int)$_POST['delete']; // save target user id as var
        //delete stmt to delete org member from org
        $delete_stmt = $conn->prepare("DELETE FROM organization_members WHERE user_id = ?");
        $delete_stmt->bind_param("i", $delete_target_id);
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
    <title>ESM Organization</title>
    <link rel="stylesheet" href="../templates/template1.css">
</head>
<body>
    <!--Nav Bar-->
    <div class="nav-bar-container">
        
        <div class="nav-logo"><form action="dashboard.php" id=navForm method="POST"><button>Back</button></form></div><!--NAV BAR BACK BTN-->
        <div class="nav-header">
            <h1>Employee Management and Scheduling</h1><!--Heading-->
        </div>
        <?php

            echo "<div class='nav-buttons'>" . 'Invite Code: ' . $org_code . "</div>"
            #<div class="nav-buttons">Invite Code: GSJKLJGKSDLF</div>
        ?>
        
    </div>
    <div class="content-container">
        <div class="form-container" id="container-alt-style">
            <div class="form-container-top" id="top-alt-style">
                <h2><?php echo"$org_name"; ?></h2><!--Display org name-->
            </div>
            <div class="table-form">
                <form method="POST" action="">
                <table>
                    <!--Table Heading Column-->
                    <thead>
                        <tr>
                            <th>Member</th>
                            <!--only display email to owner or manager accounts-->
                            <?php
                             if($role !== 'standard') {
                                echo "<th>Email</th>";
                             }
                             ?>
                            <th>Role</th>
                            <!--only display hourly rate and action columns to manager or owner accounts-->
                            <?php
                             if($role !== 'standard') {
                                echo "<th>Hourly Rate</th>";
                                echo "<th>Action</th>";
                             }
                             ?>
                        </tr>
                    </thead>
                    <!--Table Body-->
                    <tbody>
                        <?php
                            #$get_data = true;
                            //stmt to list org members based on org id of user visiting org page
                            $stmt = $conn->prepare("SELECT * FROM organization_members WHERE organization_id = ?");
                            $stmt->bind_param("i", $organization_id);
                            $stmt->execute();
                            $stmt_result = $stmt->get_result();
                            //if result succeeds
                            if ($stmt_result->num_rows > 0) {
                                //while loop to display all org member records
                                while ($row = $stmt_result->fetch_assoc()) {
                                    $target_user_id = $row['user_id'];//save target user id as var
                                    #$target_user_fname = $row['user_firstname'];
                                    $target_user_member_role = $row['member_role'];//save target user member role as var
                                    $target_user_hourly_rate = $row['hourly_rate'];//save target user hourly pay as var

                                    //stmt to get user first name, last name, and email address
                                    $user_id_stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
                                    $user_id_stmt->bind_param("i", $target_user_id);
                                    $user_id_stmt->execute();
                                    $user_id_stmt_result = $user_id_stmt->get_result();
                                    if ($user_id_stmt_result->num_rows > 0) {
                                        $target_user_fname_result = $user_id_stmt_result->fetch_assoc();
                                        $target_user_fname = $target_user_fname_result['user_firstname'];//save target user fname as var
                                        $target_user_lname = $target_user_fname_result['user_lastname'];//save target user lname as var
                                        $target_user_email = $target_user_fname_result['user_email'];//save target email as var
                                    }

                                    //if selected user id is same as target id then editing is true
                                    $is_editing = ($selected_user_id == $target_user_id);
                                    
                                    //format display name to have first and last name
                                    $display_name = strtoupper($target_user_fname) . " " . strtoupper($target_user_lname);

                                    echo "<tr>";
                                    echo "<td>" . $display_name . "</td>";

                                    #EMAIL column for owners and managers
                                    if ($role !== 'standard') {
                                        echo "<td>" . $target_user_email . "</td>";
                                    }

                                    #MEMBER ROLE column
                                    echo "<td>";
                                    //if editing, make row an input and allow edits
                                    if ($is_editing) {
                                        #PHP will make an array for member_role with target user ids
                                        echo "<input type='text' name='member_role[$target_user_id]' value='$target_user_member_role'>";
                                    }
                                    //if not editing display role as text not input
                                    else {
                                        $display_role = strtoupper($target_user_member_role);
                                        echo "$display_role";
                                    }
                                    echo "</td>";

                                    //if role is owner or manager display hourly rate and action button columns
                                    if ($role !== 'standard') {
                                    #MEMBER HOURLY RATE column
                                        echo "<td>";
                                        // if editing make row input
                                            if ($is_editing) {
                                                #PHP will make an array for hourly_rate with target user ids
                                                echo "<input type='number' name='hourly_rate[$target_user_id]' min='0' value='$target_user_hourly_rate'>" ;
                                            }
                                            //if not editing row is text
                                            else {
                                                echo "$target_user_hourly_rate";
                                            }
                                        echo "</td>";

                                    #action button column
                                    
                                        echo "<td>";
                                            if ($is_editing) {
                                                echo "<button type='submit' name='save' value='$target_user_id'>Save</button>";
                                            }
                                            else {
                                                echo "<button type='submit' name='edit' value='$target_user_id'>Edit</button>";
                                                echo "<button id='delete-btn' type='submit' name='delete' value='$target_user_id'>Delete</button>";
                                            }
                                        echo "</td>";
                                    }
                                    
                                    
                                    #echo "<td>" . $row['hourly_rate'] . "</td>";
                                    #echo "<td>EDIT|SAVE</td>";
                                    echo "</tr>";
                                }
                            }
                            $stmt->close();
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
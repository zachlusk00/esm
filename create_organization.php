<?php
    #https://www.geeksforgeeks.org/php/generating-random-string-using-php/
    session_start();//start session
    include "scripts/auth.php";//authenticate user
    include "scripts/db_conn.php";//establish db connection

    $error_msg = '';//init error msg

    //if account type session is found and its not an owner account, redirect to dashboard
    if (isset($_SESSION["user_account_type"])) {
        if ($_SESSION["user_account_type"] !== 'owner') {
            header("Location: todo/dashboard.php");
            exit;
        }
    }

    //if org name is found in POST
    if (isset($_POST['org_name'])) {
        $org_name = $_POST['org_name'];//save org name to var

        //create org code function
        function getInviteCode($n) {
            return bin2hex(random_bytes($n/2));
        }

        //while loop to create new invite code
        $invite_code_check = true;
        while ($invite_code_check) {
            $invite_code = getInviteCode(9);
            $invite_code_check_db = $conn->prepare("SELECT * FROM organizations WHERE organization_invite_code = ?");
            $invite_code_check_db->bind_param("s", $invite_code);
            $invite_code_check_db->execute();
            $invite_code_check_result = $invite_code_check_db->get_result();

            //if code does not already exist in db, exit loop
            if ($invite_code_check_result->num_rows === 0) {
                $invite_code_check = false;
            }
        }

        //stmt to see if org name already exists
        $check_org_name = $conn->prepare("SELECT * FROM organizations WHERE organization_name = ?");
        $check_org_name->bind_param("s", $org_name);
        $check_org_name->execute();
        $check_org_name_result = $check_org_name->get_result();
        //if org name already exists, display error
        if ($check_org_name_result->num_rows > 0) {
            $error_msg = "Organization Name Already Exists";
        }
        //if org name does not exist proceed
        else {
            //stmt to create new org
            $stmt = $conn->prepare("INSERT INTO organizations (organization_name, user_id, organization_invite_code) VALUES (?, ?, ?)");
            #$temp_user_id = 1;//hardcoded user id for testing
            $stmt->bind_param("sis", $org_name, $user_id, $invite_code);//bind param for new org, org name, user id of creaetor, and new invite code for org

            //execute db stmt to create new org
            if ($stmt->execute()) {
                //db stnt to add org owner to org member table
                $get_org_id_stmt = $conn->prepare("SELECT * FROM organizations WHERE user_id = ?");
                $get_org_id_stmt->bind_param("i", $user_id);
                $get_org_id_stmt->execute();
                $get_org_id_stmt_result = $get_org_id_stmt->get_result();
                //if org and org owner are found
                if ($get_org_id_stmt_result->num_rows > 0) {
                    $get_result = $get_org_id_stmt_result->fetch_assoc();
                    $org_id = $get_result['organization_id'];//store org id
                    $org_role = "owner";//owner org role
                    $org_hourly_rate = 15;//temp hourly rate for org owner

                    //db stmt to add owner to org member db
                    $add_to_org_stmt = $conn->prepare("INSERT INTO organization_members (organization_id, user_id, member_role, hourly_rate) VALUES (?, ?, ?, ?)");
                    $add_to_org_stmt->bind_param("iisi", $org_id, $user_id, $org_role, $org_hourly_rate);//bind param for stmt
                    //execute db stmt to add org owner to org member db
                    if ($add_to_org_stmt->execute()) {
                        $error_msg = "Created Organization Successfully";
                        header("Location: todo/dashboard.php");
                        exit;
                    }
                    //if error creating org member, display error
                    else {
                        $error_msg = "Error Creating Organization Member";
                    }
                }
            }
            //if error creating org
            else {
                $error_msg = "Error Creating Organization";
            }
        }
    }
    else {
        #echo "POST NOT FOUND";
        #$error_msg = 'POST NOT FOUND';
    }

    $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Create Organization</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Create an organization</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">

                <form action="create_organization.php" id="loginForm" method="POST">
                    <label for="org_name">Organization Name</label><br>
                    <input id="org_name" name="org_name" type="text" max_length="72"><br>
                </form>
                <?php echo "<h2 style='color:red;''>$error_msg</h2>"; ?><!--Error Msg-->
                

            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="loginForm">Create Organization</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
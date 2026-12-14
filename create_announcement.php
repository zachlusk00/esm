<?php
    session_start();//start session
    include "scripts/auth.php";//authenticate user
    include "scripts/db_conn.php";//establish connection to db
    $error_msg = '';//init error msg

    //stmt to find user id from org member table to find which org to post announcement
    $role_stmt = $conn->prepare("SELECT * FROM organization_members WHERE user_id = ?");
    $role_stmt->bind_param("i", $user_id);
    $role_stmt->execute();
    $role_stmt_result = $role_stmt->get_result();
    //if user id found in org member table
    if ($role_stmt_result->num_rows > 0) {
        $role_result = $role_stmt_result->fetch_assoc();
        $role = $role_result['member_role'];//create role var
        $member_id = $role_result['member_id'];//create member id var
        $organization_id = $role_result['organization_id'];//create org id var
        //if user role is owner or manager proceed to create announcement
        if ($role === "owner" || $role === "manager") {
            //if announcement msg POST is found
            if (isset($_POST['announcement-msg'])) {
                $announcement_msg = $_POST['announcement-msg'];//store msg as var

                #$stmt = "INSERT INTO announcements (announcement_msg, user_id) VALUES ('$announcement_msg', '$user_id')"; 
                //create db stmt to create new announcement with msg
                $stmt = $conn->prepare("INSERT INTO announcements (announcement_msg, organization_id, member_id) VALUES (?, ?, ?)");
                $stmt->bind_param("sii", $announcement_msg, $organization_id, $member_id);//bind param
                //execute stmt
                if ($stmt->execute()) {
                    $error_msg = "Created Announcement Successfully";
                    header("Location: todo/dashboard.php");
                    exit;
                }
                //if stmt cant execute
                else {
                    $error_msg = "Error Creating Announcement";
                }
            }
            else {
                #echo "POST NOT FOUND";
                #$error_msg = 'POST NOT FOUND';
            }
        }
        else {
            #INSUFFICIENT ROLE
            header("Location: todo/dashboard.php");
            exit;
        }
    }
    else {
        #NOT A PART OF AN ORGANIZATION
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
    <title>ESM Create Announcement</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Create Announcement</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">
                <!--Form-->
                <form action="create_announcement.php" id="loginForm" method="POST">
                    <label for="announcement-msg">Message</label><br>
                    <textarea id="announcement-msg" name="announcement-msg" rows=8 cols=50 max_length="255"></textarea>
                </form>
                <?php echo "<h2 style='color:red;''>$error_msg</h2>"; ?>

            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="loginForm">Create Announcement</button>
            </div>
        </div>
    </div>
    <!--Form Footer-->
    <div class="footer-container"></div>
</body>
</html>
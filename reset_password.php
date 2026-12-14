<?php
    session_start(); // start session
    include "scripts/db_conn.php"; // establish db connection 

    $current_datetime = new DateTime(); // current date and time var
    // if user id, token code, expiration date, and current time is less than expired time POST is found
    if (isset($_SESSION['pw_reset_user_id']) && isset($_SESSION['token-code']) && isset($_SESSION['pw_reset_expiration_date']) && $current_datetime < $_SESSION['pw_reset_expiration_date']) {
        //if password and retyped password POST is found
        if (isset($_POST['password']) && isset($_POST['retyped-password'])) {
            $password = $_POST['password']; //create password var
            $retyped_password = $_POST['retyped-password']; //create retypes password var
            // if password is equal to retyped password
            if ($password === $retyped_password) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);// hash the password
                $user_id = trim($_SESSION['pw_reset_user_id']);// trim the user id
                $stmt = $conn->prepare("UPDATE users SET user_pass = ? WHERE user_id = ?"); //prepare the db stmt
                $stmt->bind_param("si", $hashed_password, $user_id);// bind the stmt paramets for user password and id
                // execute stmt
                if ($stmt->execute()) {
                        //destory session and redirect to login webpage
                        session_unset();
                        session_destroy();
                        echo("PASSWORD RESET SUCCESSFUL!");
                        #REDIRECT
                        header("Location: login.php");
                        exit;
                }
                else {
                    #echo "Failed to reset password";
                }
            }
            else {
                #echo "PASSWORDS DO NOT MATCH";
            }
            
        }
        else {
            #echo "POST NOT FOUND";
        }
    }
    else {
        #echo "Session Expired or Not Found";
        #REDIRECT
        header("Location: forgot_password.php");
        exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Password Reset</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Reset your password</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">
                <!--Form-->
                <form id="loginForm" method="POST">
                    <label for="password">New Password</label><br>
                    <input id="password" name="password" type="text" maxlength="255" required>
                    <label for="retyped-password">Re-type New Password</label><br>
                    <input id="retyped-password" name="retyped-password" type="text" maxlength="255" required>
                </form>
                

            </div>
            <!--Reset PW Button-->
            <div class="form-container-bottom">
                <button type="submit" form="loginForm">Reset Password</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
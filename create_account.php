<?php
    include "scripts/db_conn.php";//establish connection with db

    $error_msg = '';//init error msg

    //if email, pw, firstname, lastname, account type are found in POST
    if (isset($_POST['email']) && isset($_POST['password']) && isset($_POST['fname']) && isset($_POST['account_type']) && isset($_POST['lname'])) {
        //validate email
        if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $fname = trim($_POST['fname']);//store firstname var
            $lname = trim($_POST['lname']);//store lastname var
            $account_type = trim($_POST['account_type']);//store account type var
            $password = trim($_POST['password']);//store password var
            $email = trim($_POST['email']);//store email var
            
            //hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            //stmt to check if email already exists
            $stmt = $conn->prepare("SELECT user_email FROM users WHERE user_email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $email_result = $stmt->get_result();
            //if email already exists
            if ($email_result->num_rows > 0) {
                $error_msg = "Email already exists";
            }
            //if email does not exist
            else {
                //db stmt to create new user account
                $stmt = $conn->prepare("INSERT INTO users (user_email, user_firstname, user_lastname, user_account_type, user_pass) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $email, $fname, $lname, $account_type, $hashed_password);
                //if stmt executes succesfully creating new user account
                if ($stmt->execute()) {
                    $error_msg = "Created Account Successfully";
                    $stmt->close();
                    $conn->close();
                    header("Location: login.php");
                    exit;
                }
                //if cant create new user account
                else {
                    $error_msg = 'Error Creating Account';
                    $stmt->close();
                }
            }
        }
        //if email is not valid
        else {
            $error_msg = "Not a valid email address";
        }
        
    }
    else {
        #echo "POST NOT FOUND";
        #$error_msg = 'POST NOT FOUND';
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Create Account</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Create an account</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">
                <!--Form-->
                <form action="create_account.php" id="createAccountForm" method="POST">
                    <label for="email">Email</label><br>
                    <input id="email" name="email" type="email" maxlength="100" required><br>
                    <label for="fname">First Name</label><br>
                    <input id="fname" name="fname" type="text" maxlength="100" required><br>
                    <label for="lname">Last Name</label><br>
                    <input id="lname" name="lname" type="text" maxlength="100" required><br>
                    <label for="account_type">Account Type</label><br>
                    <select name="account_type" id="account_type">
                        <option value="standard">Standard</option>
                        <option value="owner">Owner</option>
                    </select><br>
                    <label for="password">Password</label><br>
                    <input id="password" name="password" type="password" maxlength="100" required>
                    <?php echo "<h4 style='color:red;''>$error_msg</h4>"; ?><!--Error Msg-->
                </form>
            </div>
            <!--Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" form="createAccountForm">Create Account</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
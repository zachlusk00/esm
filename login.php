<?php
    //REFERENCES: https://www.geeksforgeeks.org/php/creating-a-registration-and-login-system-with-php-and-mysql/
    //https://stackoverflow.com/questions/35086115/retrieving-data-from-database-using-prepared-statement
    //https://www.w3schools.com/php/php_sessions.asp
    //https://www.w3schools.com/php/php_mysql_prepared_statements.asp
    //https://www.w3schools.com/php/php_mysql_insert.asp
    //https://www.w3schools.com/php/php_mysql_insert_multiple.asp
    //https://www.w3schools.com/php/php_mysql_select_where.asp

    include "scripts/db_conn.php"; //script to connect to database
    session_start(); //start session
    $error_msg = ''; //init error message

    //If create account post is set
    if (isset($_POST['create-account'])) {
        header("Location: create_account.php"); //redirect to create account page
        exit;
    }
    //If email and password POST is set
    if (isset($_POST['email']) && isset($_POST['password'])) {
        //if email or password is not string, display error
        if (!is_string($_POST['email']) || !is_string($_POST['password'])) {
            $error_msg = ("Invalid Input");
        }
        //if email and password is string
        else {
            $email = trim($_POST['email']); //trim whitespace from email, store in email var
            $password = $_POST['password']; //store password in password var
            
            // email verificaiton
            if (filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {

                //SQL Injection Vulnerability [DO NOT USE]
                //$stmt = mysqli_query($conn, "SELECT * FROM users WHERE user_email = '$email' and user_pass = '$password'");
                //Need to get password after email, hash values dont match, php generates new hash
                //$stmt = $conn->prepare("SELECT * FROM users WHERE user_email = ? and user_pass = ?");

                // prepare db statement
                $stmt = $conn->prepare("SELECT * FROM users WHERE user_email = ?");
                $stmt->bind_param("s", $email); //bind email parameter to stmt
                $stmt->execute(); // execute statement
                $result = $stmt->get_result(); // get results

                //if email is found
                if ($result->num_rows > 0) {
                    $db_result = $result->fetch_assoc(); //store result
                    $db_password = $db_result['user_pass']; //get hashed pw from db
                    // verify hashed password against password from form
                    if (password_verify($password, $db_password)) {
                        // if correct pw
                        session_regenerate_id(true); // regenerate the session id
                        $_SESSION["email"] = $email; // create email session var
                        $_SESSION["user_account_type"] = $db_result['user_account_type']; // create account type session var
                        $_SESSION["user_id"] = $db_result["user_id"]; // create user id session var
                        $_SESSION["logged_in"] = true; // create logged in as true session var

                        #REDIRECT LOGIN SUCCESS
                        header("Location: todo/dashboard.php");
                        exit;
                    }
                    #incorrect pw
                    else {
                        $error_msg = "Invalid email or password";
                    }
                }
                #email not found
                else {
                    $error_msg = "Invalid email or password";
                }
            }
            #invalid email
            else {
                $error_msg = "Invalid email or password, invalid email cannot validate";
            }
        }
    }
    else {
        #echo "POST NOT FOUND";
        
    }
    $conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Login</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1> <!--Heading-->
    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Log in to your account</h2> <!--Form Heading-->
            </div>
            <div class="form-container-content">
                <!--Login Form-->
                <form action="login.php" id="loginForm" method="POST">
                    <label for="email">Email</label><br>
                    <input id="email" name="email" type="text" maxlength="100"><br>
                    <label for="password">Password</label><br>
                    <input id="password" name="password" type="password" maxlength="255">
                    <a href="forgot_password.php">Forgot your password?</a>
                    <?php echo "<h2 style='color:red;'>" . htmlspecialchars($error_msg) . "</h2>"; ?>
                </form>
                

            </div>
            <!--Login Form Buttons-->
            <div class="form-container-bottom">
                <button type="submit" name='login-btn' form="loginForm">Login</button>
                <button type="submit" name='create-account' form="loginForm">Create Account</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
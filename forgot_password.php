<?php
#https://stackoverflow.com/questions/11929471/how-do-i-use-two-submit-buttons-and-differentiate-between-which-one-was-used-to
#https://stackoverflow.com/questions/1853516/how-to-get-delay-of-30-sec-in-current-time-in-php
#https://stackoverflow.com/questions/51566143/retrieve-datetime-object-from-mysql-database-in-php
    session_start();//start session

    //code to display errors with email function
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);

    include "scripts/db_conn.php";//establish db connection

    //more email functions to make email code work
    require 'vendor/autoload.php';

    use PHPMailer\PHPMailer\Exception;
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\SMTP;

    $error_msg = ""; //init error message

    //if code button is pressed
    if (isset($_POST['code_btn'])) {
        #echo "code btn pressed";
        //if email POST is found
        if (isset($_POST['email'])) {
            $email = trim($_POST['email']);//trim email
            //db stmt to get user based on email provided in form
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_email = ?");
            $stmt->bind_param("s", $email);//bind email param
            $stmt->execute();//execute db stmt
            $stmt_result = $stmt->get_result();//get result from stmt
            //if user found with email
            if ($stmt_result->num_rows > 0) {
                #echo "Email found";
                $result = $stmt_result->fetch_assoc();//store result
                $user_id = $result['user_id'];//user id var

                #generate random email code
                function getInviteCode($n) {
                    return bin2hex(random_bytes($n/2));
                }

                #while loop to check if code aleady exists
                $verification_code_check = true;
                while ($verification_code_check) {
                    $email_verification_code = getInviteCode(6);
                    $retrieve_email_verification_codes_stmt = $conn->prepare("SELECT * FROM email_verification_codes WHERE email_verification_code = ?");
                    $retrieve_email_verification_codes_stmt->bind_param("s", $email_verification_code);
                    $retrieve_email_verification_codes_stmt->execute();
                    $email_stmt_result = $retrieve_email_verification_codes_stmt->get_result();
                    if ($email_stmt_result->num_rows === 0) {
                        $verification_code_check = false;
                        #echo "generated code";
                    }
                }
                #echo "<br>broke out of while loop successful";

                #save email verification code to database
                $create_email_verification_code_stmt = $conn->prepare("INSERT INTO email_verification_codes (user_id, email_verification_code, expire_date) VALUES (?, ?, ?)");
                $expire_date = date("Y-m-d H:i:s", time() + 300);//create expiration date for code
                $create_email_verification_code_stmt->bind_param("iss", $user_id, $email_verification_code, $expire_date);
                if ($create_email_verification_code_stmt->execute()) {

                    
                    //EMAIL CODE
                    $mail = new PHPMailer(true);

                    try {
                        #Settings
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'luminylbusiness@gmail.com';
                        $mail->Password = 'jlvc holr fkou pviw';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        #Sender and Recipient
                        $mail->setFrom('luminylbusiness@gmail.com', 'ESM Caregivers');
                        $mail->addAddress($email);

                        #Content
                        $mail->isHTML(false);
                        $mail->Subject = 'ESM - Forgot Password';
                        $mail->Body = 'Your verificaiton code is: ' . $email_verification_code . ' - This code will expire in 5 minutes.';

                        #Send
                        $mail->send();
                        $error_msg = 'Email Verification Code Sent';
                    }
                    catch (Exception $e) {
                        $error_msg = 'Error Sending Email';
                    }

                    #EMAIL USER TOKEN CODE, USES PHP mail() function
                    #$email_msg = 'Easy Schedules - Forgot Password Verification Code: ' . $email_verification_code;
                    #mail($email, "Easy Schedules Forgotten Password Code", $email_msg);
                    #echo "assigned code with expiration to user email";
                    #$error_msg = 'Email Verification Code Sent';
                }
                else {
                    #echo "could not create new code with expiration";
                    $error_msg = 'Error Sending Code';
                }
            }
            else {
                #echo "An Account With That Email Does Not Exist";
                $error_msg = "An Account With That Email Does Not Exist";
            }
        }
        else {
            #echo "email post not found";
        }
    }

    //if submit button is pressed
    if (isset($_POST['submit_btn'])) {
        // if email and token code from POST are found
        if (isset($_POST['email']) && isset($_POST['token-code'])) {
            $email = trim($_POST['email']);//trim email whitespace
            $token_code = trim($_POST['token-code']);//trim code whitespace

            //db stmt to find user from email
            $stmt = $conn->prepare("SELECT * FROM users WHERE user_email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt_result = $stmt->get_result();
            // if user is found based on email
            if ($stmt_result->num_rows > 0) {
                $result = $stmt_result->fetch_assoc();
                $user_id = $result['user_id'];//store user id from db as user id var
                #CHECK IF VERIFICATION CODE EXISTS
                $verify_code_stmt = $conn->prepare("SELECT * FROM email_verification_codes WHERE user_id = ? AND email_verification_code = ?");
                $verify_code_stmt->bind_param("is", $user_id, $token_code);
                $verify_code_stmt->execute();
                $verify_code_stmt_result = $verify_code_stmt->get_result();
                //if code exists
                if ($verify_code_stmt_result->num_rows > 0) {
                    $verify_result = $verify_code_stmt_result->fetch_assoc();
                    $expiration_date = $verify_result['expire_date'];//expiration date for code
                    $expiration_date_datetime = new DateTime($expiration_date);//get current time
                    $current_datetime = new DateTime();// get current time
                    if ($current_datetime < $expiration_date_datetime) {//if current time is less than expiration time, proceed
                        $_SESSION['pw_reset_user_id'] = $user_id; //create session of the user id for user resetting pw, if this is not set you cant reset a pw
                        $session_expire = date("Y-m-d H:i:s", time() + 300);//session expiration time
                        $_SESSION['pw_reset_expiration_date'] = new DateTime($session_expire); //create session var for session expiration time, user can use reset password page for 5 minutes, otherwise the webpage wont allow pw reset
                        $_SESSION['token-code'] = $token_code; //session var for token code
                        #echo "Verification Code Successful Redirecting Now";
                        header("Location: reset_password.php");//redirect to reset pw page
                        exit();
                    }  
                    //if code is expired
                    else {
                        #$delete_stmt = $conn->prepare("DELETE FROM email_verification_codes WHERE email_verification_code = ?");
                        #$delete_stmt->bind_param("s", $email_verification_code);
                        #$delete_stmt->execute();
                        #echo "deleted verification code";
                        
                        $error_msg = "Verification Code has expired";
                    }

                }
                //if verification code does not exist
                else {
                    $error_msg = "No verification code found";
                }
            }
            //if email does not exist
            else {
                $error_msg = "An Account With That Email Does Not Exist";
            }
        }
        else {
            #echo "email and code post not found";
        }
    }       

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ESM Forgot Password</title>
    <link rel="stylesheet" href="templates/template1.css">
</head>
<body>
    <div class="nav-bar-container">
        <h1>Employee Management and Scheduling</h1><!-- Heading-->

    </div>
    <div class="content-container">
        <div class="form-container">
            <div class="form-container-top">
                <h2>Forgot your password?</h2><!--Form Heading-->
            </div>
            <div class="form-container-content">

                <form action="forgot_password.php" id="loginForm" method="POST">
                    <label for="email">Email</label><br>
                    <input id="email" name="email" type="text" maxlength="100" required><br>
                    <label for="token-code">Code</label><br>
                    <input id="token-code" name="token-code" type="text" maxlength="6"><br>
                    <button type="submit" name="code_btn" value="code_btn">Send Code</button>
                    <?php echo "<h2 style='color:red;''>$error_msg</h2>"; ?><!--Error Message-->
                </form>
            </div>
            <div class="form-container-bottom">
                <!--Form Buttons-->
                <button type="submit" name="submit_btn" value="submit_btn" form="loginForm">Submit</button>
            </div>
        </div>
    </div>
    <!--Footer-->
    <div class="footer-container"></div>
</body>
</html>
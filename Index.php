<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    $email = trim($_POST['email']);
    $inpassword = $_POST['password'];
    
    include('db.php');

    $sql = "SELECT id, username, email, userpassword, role, user_img FROM users WHERE email = ?";
    $stm = $conn->prepare($sql);
    $stm->bind_param('s', $email);
    $status = $stm->execute();
    $stm->bind_result($id, $name, $dbemail, $hashed_password, $role, $user_img);

    $email_error = '';
    $password_error = '';
    $general_error = '';
    
    if($status){
        if($stm->fetch()){
            if(password_verify($inpassword, $hashed_password)){
                $_SESSION['user_id'] = $id;
                $_SESSION['name'] = $name;
                $_SESSION['role'] = $role;
                $_SESSION['email'] = $dbemail;
                $_SESSION['img'] = $user_img;
                $_SESSION['logged_in'] = true;

                header('Location: home.php');
                exit;
            } else {
                $password_error = 'Invalid password. Please try again.';
            }
        } else {
            $email_error = 'Invalid email address. Please check your email.';
        }
        
    } else {
        $general_error = 'Database error. Please try again later.';
    }
    
    $stm->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <title>MUBAS Blog - Login</title>
    <style>
        
    </style>
</head>
<body>
    <form action="<?= $_SERVER["PHP_SELF"]?>" method="post" class="form">
        <section id="formHead">
            <img src="https://www.mubas.ac.mw/images/mubas-logo-full.png" id="mubas_icon" alt="MUBAS Logo">
            <section>
                <h2 id="head_h2">MUBAS UNIVERSITY</h2>
                <h3 id="head_h3">BLOG</h3>
            </section>
        </section>

        <h2 style="color: rgba(62, 51, 97, 1);">Login</h2>

        <?php if(!empty($general_error)): ?>
            <section class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= $general_error ?>
            </section>
        <?php endif; ?>

        <section id="form_inp">
            
            <input type="text" 
                   name="email" 
                   id="email" 
                   placeholder="&#xf0e0;  Email" 
                   required
                   class="<?= !empty($email_error) ? 'input-error' : '' ?>"
                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">

            
            <?php if(!empty($email_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $email_error ?>
                </section>
            <?php endif; ?>

            <input type="password" 
                   name="password" 
                   id="password" 
                   placeholder="&#xf023;  Password" 
                   required
                   class="<?= !empty($password_error) ? 'input-error' : '' ?>">

            <?php if(!empty($password_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $password_error ?>
                </section>
            <?php endif; ?>

            <button type="submit">Login</button>
        </section>

        <p>Don't have an account? <a href="register.php">Go to Register</a></p>
    </form>
</body>
<script src="style/style.js"></script>
</html>
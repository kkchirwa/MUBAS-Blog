<?php
session_start();

$username_error = '';
$email_error = '';
$password_error = '';
$confirm_password_error = '';
$profile_pic_error = '';
$general_error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == "POST"){
    $name = trim($_POST['username']);
    $email = trim($_POST['email']);
    $inpassword = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $profile_pic = null;
    
    $is_valid = true;
    
    if(empty($name)) {
        $username_error = 'Username is required';
        $is_valid = false;
    } elseif(strlen($name) < 3) {
        $username_error = 'Username must be at least 3 characters long';
        $is_valid = false;
    } elseif(!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        $username_error = 'Username can only contain letters, numbers, and underscores';
        $is_valid = false;
    }
    
    if(empty($email)) {
        $email_error = 'Email is required';
        $is_valid = false;
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = 'Please enter a valid email address';
        $is_valid = false;
    } elseif(!preg_match('/@mubas\.ac\.mw$/', $email)) {
        $email_error = 'Only MUBAS email addresses (@mubas.ac.mw) are allowed';
        $is_valid = false;
    }
    
    if(empty($inpassword)) {
        $password_error = 'Password is required';
        $is_valid = false;
    } elseif(strlen($inpassword) < 8) {
        $password_error = 'Password must be at least 8 characters long';
        $is_valid = false;
    } elseif(!preg_match('/[A-Z]/', $inpassword)) {
        $password_error = 'Password must contain at least one uppercase letter';
        $is_valid = false;
    } elseif(!preg_match('/[a-z]/', $inpassword)) {
        $password_error = 'Password must contain at least one lowercase letter';
        $is_valid = false;
    } elseif(!preg_match('/[0-9]/', $inpassword)) {
        $password_error = 'Password must contain at least one number';
        $is_valid = false;
    }
    
    if(empty($confirm_password)) {
        $confirm_password_error = 'Please confirm your password';
        $is_valid = false;
    } elseif($inpassword !== $confirm_password) {
        $confirm_password_error = 'Passwords do not match';
        $is_valid = false;
    }
    
    if(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        $file_type = $_FILES['profile_pic']['type'];
        $file_size = $_FILES['profile_pic']['size'];
        
        if(!in_array($file_type, $allowed_types)) {
            $profile_pic_error = 'Only JPG, PNG, GIF, and WebP images are allowed';
            $is_valid = false;
        } elseif($file_size > $max_size) {
            $profile_pic_error = 'Image size cannot exceed 2MB';
            $is_valid = false;
        } else {
            $extension = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid() . '.' . $extension;
            $source = $_FILES['profile_pic']['tmp_name'];
            $profile_pic = 'user_img/' . $new_filename;
            
            if (!is_dir('user_img')) {
                mkdir('user_img', 0755, true);
            }
            
            if(!move_uploaded_file($source, $profile_pic)) {
                $profile_pic_error = 'Failed to upload profile picture. Please try again.';
                $is_valid = false;
            }
        }
    } elseif(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $profile_pic_error = 'Profile picture upload failed. Error code: ' . $_FILES['profile_pic']['error'];
        $is_valid = false;
    }
    
    if($is_valid) {
        include('db.php');
        
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stm = $conn->prepare($check_sql);
        $check_stm->bind_param('s', $email);
        $check_stm->execute();
        $check_stm->store_result();
        
        if($check_stm->num_rows > 0) {
            $email_error = 'This email is already registered';
            $is_valid = false;
        }
        $check_stm->close();
        
        $check_user_sql = "SELECT id FROM users WHERE username = ?";
        $check_user_stm = $conn->prepare($check_user_sql);
        $check_user_stm->bind_param('s', $name);
        $check_user_stm->execute();
        $check_user_stm->store_result();
        
        if($check_user_stm->num_rows > 0) {
            $username_error = 'This username is already taken';
            $is_valid = false;
        }
        $check_user_stm->close();
    }
    
    if($is_valid) {

        if($profile_pic === null) {
            $profile_pic = '';
            
        }
        

        $hashed_password = password_hash($inpassword, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (username, email, userpassword, user_img) VALUES(?,?,?,?)";
        $stm = $conn->prepare($sql);
        $stm->bind_param('ssss', $name, $email, $hashed_password, $profile_pic);
        $status = $stm->execute();
        
        if($status){
            $success_message = 'Registration successful! Redirecting to login...';
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'index.php';
                }, 2000);
            </script>";
        } else {
            $general_error = 'Registration failed. Please try again.';
        }
        $stm->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <title>MUBAS Blog - Register</title>
    <style>
        
    </style>
</head>
<body>
    <form action="<?= $_SERVER["PHP_SELF"]?>" method="post" class="form" enctype="multipart/form-data">
        <section id="formHead">
            <img src="https://www.mubas.ac.mw/images/mubas-logo-full.png" id="mubas_icon" alt="MUBAS Logo">
            <section>
                <h2 id="head_h2">MUBAS UNIVERSITY</h2>
                <h3 id="head_h3">BLOG</h3>
            </section>
        </section>

        <h2 style="color: rgba(62, 51, 97, 1);">Register</h2>

        <?php if(!empty($success_message)): ?>
            <section class="success-message">
                <i class="fas fa-check-circle"></i> <?= $success_message ?>
            </section>
        <?php endif; ?>

        <?php if(!empty($general_error)): ?>
            <section class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= $general_error ?>
            </section>
        <?php endif; ?>

        <section id="form_inp">
            <section class="email-notice">
                <i class="fas fa-info-circle"></i> 
                <strong>MUBAS Email Required:</strong> Please use your official MUBAS email address ending with @mubas.ac.mw
            </section>

            <input type="text" 
                   name="username" 
                   id="username" 
                   placeholder="&#xf007; Username"
                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                   class="<?= !empty($username_error) ? 'input-error' : '' ?>"
                   required>

            <?php if(!empty($username_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $username_error ?>
                </section>
            <?php endif; ?>

            <input type="email" 
                   name="email" 
                   id="email" 
                   placeholder="&#xf0e0; Email"
                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                   class="<?= !empty($email_error) ? 'input-error' : '' ?>"
                   required>

            <?php if(!empty($email_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $email_error ?>
                </section>
            <?php endif; ?>

            <section class="file-input-info">
                <strong>Profile Picture (Optional):</strong><br>
                • Supported formats: JPG, PNG, GIF, WebP<br>
                • Maximum file size: 2MB<br>
                • Recommended: Square image, 200x200 pixels
            </section>

            <div class="file-input-wrapper">
                <input type="file" 
                       name="profile_pic" 
                       id="profile_pic" 
                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                       class="<?= !empty($profile_pic_error) ? 'input-error' : '' ?>">
            </div>

            <?php if(!empty($profile_pic_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $profile_pic_error ?>
                </section>
            <?php endif; ?>

            <div class="profile-pic-preview" id="imagePreview">
                <p><small>No image selected</small></p>
            </div>

            <section class="password-requirements">
                <strong>Password must contain:</strong><br>
                • At least 8 characters<br>
                • One uppercase letter<br>
                • One lowercase letter<br>
                • One number
            </section>

            <input type="password" 
                   name="password" 
                   id="password" 
                   placeholder="&#xf023; Password"
                   class="<?= !empty($password_error) ? 'input-error' : '' ?>"
                   required>

            <?php if(!empty($password_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $password_error ?>
                </section>
            <?php endif; ?>

            <input type="password" 
                   name="confirm_password" 
                   id="confirm_password" 
                   placeholder="&#xf023; Confirm Password"
                   class="<?= !empty($confirm_password_error) ? 'input-error' : '' ?>"
                   required>

            <?php if(!empty($confirm_password_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $confirm_password_error ?>
                </section>
            <?php endif; ?>

            <button type="submit">Register</button>
        </section>

        <p>Already have an account? <a href="index.php">Log in</a></p>
    </form>

    <script>
        document.getElementById('profile_pic').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Profile preview">`;
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '<p><small>No image selected</small></p>';
            }
        });

      
        document.getElementById('email').addEventListener('blur', function() {
            const email = this.value;
            const emailError = document.querySelector('.email-error');
            
            if (email && !email.endsWith('@mubas.ac.mw')) {
                if (!emailError) {
                    const errorSection = document.createElement('section');
                    errorSection.className = 'error-message email-error';
                    errorSection.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Only MUBAS email addresses (@mubas.ac.mw) are allowed';
                    this.parentNode.insertBefore(errorSection, this.nextSibling);
                }
            } else if (emailError) {
                emailError.remove();
            }
        });
    </script>
</body>
<script src="style/style.js"></script>
</html>
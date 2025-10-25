<?php
session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: index.php");
    exit;
}

include('db.php');

$title = $content = $image = $post_type = '';
$is_edit = false;
$post_id = '';
$title_error = $content_error = $image_error = $post_type_error = $general_error = '';

if(isset($_GET['post_id'])){
    $post_id = $_GET['post_id'];
    $is_edit = true;

    $sql = "SELECT title, content, image_url, post_type FROM posts WHERE id = ? AND user_id = ?";
    $stm = $conn->prepare($sql);
    $stm->bind_param('ii', $post_id, $_SESSION['user_id']);
    $status = $stm->execute();
    $stm->bind_result($title, $content, $image, $post_type);
    
    if($status){
        $stm->fetch(); 
    } else {
        $general_error = 'Post not found or you do not have permission to edit it.';
    }
    $stm->close();
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $post_type = isset($_POST['post_type']) ? trim($_POST['post_type']) : '';
    $destination = NULL;
    
    $is_valid = true;
    
    if(empty($title)) {
        $title_error = 'Post title is required';
        $is_valid = false;
    } elseif(strlen($title) < 5) {
        $title_error = 'Title must be at least 5 characters long';
        $is_valid = false;
    } elseif(strlen($title) > 200) {
        $title_error = 'Title cannot exceed 200 characters';
        $is_valid = false;
    }
    
    if(empty($content)) {
        $content_error = 'Post content is required';
        $is_valid = false;
    } elseif(strlen($content) < 10) {
        $content_error = 'Content must be at least 10 characters long';
        $is_valid = false;
    } elseif(strlen($content) > 5000) {
        $content_error = 'Content cannot exceed 5000 characters';
        $is_valid = false;
    }
    
    if(empty($post_type)) {
        $post_type_error = 'Please select a post type';
        $is_valid = false;
    } elseif(!in_array($post_type, ['academic', 'sports', 'social'])) {
        $post_type_error = 'Please select a valid post type';
        $is_valid = false;
    }
    
    if(isset($_FILES['post_img']) && $_FILES['post_img']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $file_type = $_FILES['post_img']['type'];
        $file_size = $_FILES['post_img']['size'];
        
        if(!in_array($file_type, $allowed_types)) {
            $image_error = 'Only JPG, PNG, GIF, and WebP images are allowed';
            $is_valid = false;
        } elseif($file_size > $max_size) {
            $image_error = 'Image size cannot exceed 5MB';
            $is_valid = false;
        } else {
            $extension = pathinfo($_FILES['post_img']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid() . '.' . $extension;
            $source = $_FILES['post_img']['tmp_name'];
            $destination = 'img/' . $new_filename;
            
            if (!is_dir('img')) {
                mkdir('img', 0755, true);
            }
            
            if(!move_uploaded_file($source, $destination)) {
                $image_error = 'Failed to upload image. Please try again.';
                $is_valid = false;
            }
        }
    } elseif(isset($_FILES['post_img']) && $_FILES['post_img']['error'] !== UPLOAD_ERR_NO_FILE) {
        $image_error = 'Image upload failed. Error code: ' . $_FILES['post_img']['error'];
        $is_valid = false;
    }
    
    if($is_valid) {
        if(isset($_POST['post_id']) && !empty($_POST['post_id'])) {
            $post_id = $_POST['post_id'];
            
            if($destination) {
                $sql = "UPDATE posts SET title = ?, content = ?, post_type = ?, image_url = ? WHERE id = ? AND user_id = ?";
                $stm = $conn->prepare($sql);
                $stm->bind_param('ssssii', $title, $content, $post_type, $destination, $post_id, $_SESSION['user_id']);
            } else {
                $sql = "UPDATE posts SET title = ?, content = ?, post_type = ? WHERE id = ? AND user_id = ?";
                $stm = $conn->prepare($sql);
                $stm->bind_param('sssii', $title, $content, $post_type, $post_id, $_SESSION['user_id']);
            }
        } else {
            $sql = "INSERT INTO posts (user_id, title, content, post_type, image_url) VALUES(?,?,?,?,?)";
            $stm = $conn->prepare($sql);
            $stm->bind_param('issss', $_SESSION['user_id'], $title, $content, $post_type, $destination);
        }
        
        $status = $stm->execute();

        if($status){
            header("Location: home.php");
            exit;
        } else {
            $general_error = 'Failed to save post. Please try again.';
        }
        $stm->close();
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
    <title><?= $is_edit ? 'Edit Post' : 'Create Post' ?></title>
    <style>
        
    </style>
</head>
<body>
    <form action="<?= $_SERVER["PHP_SELF"]?>" method="post" enctype="multipart/form-data" class="form">
        <section id="formHead">
            <img src="https://www.mubas.ac.mw/images/mubas-logo-full.png" id="mubas_icon" alt="MUBAS Logo">
            <section>
                <h2 id="head_h2">MUBAS UNIVERSITY</h2>
                <h3 id="head_h3">BLOG</h3>
            </section>
        </section>

        <h2 style="color: rgba(62, 51, 97, 1);"><?= $is_edit ? 'Edit Post' : 'Create Post' ?></h2>

        <?php if(!empty($general_error)): ?>
            <section class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?= $general_error ?>
            </section>
        <?php endif; ?>

        <section id="form_inp">
            
            <?php if($is_edit): ?>
                <input type="hidden" name="post_id" value="<?= htmlspecialchars($post_id) ?>">
            <?php endif; ?>

            <input type="text" 
                   name="title" 
                   id="title" 
                   placeholder="&#xf040; Post Title" 
                   value="<?= htmlspecialchars($title) ?>"
                   class="<?= !empty($title_error) ? 'input-error' : '' ?>"
                   required>

            <?php if(!empty($title_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $title_error ?>
                </section>
            <?php endif; ?>

            <select name="post_type" id="post_type" class="<?= !empty($post_type_error) ? 'input-error' : '' ?>" required>
                <option value="">Select Post Type</option>
                <option value="academic" <?= $post_type === 'academic' ? 'selected' : '' ?>>Academic</option>
                <option value="sports" <?= $post_type === 'sports' ? 'selected' : '' ?>>Sports</option>
                <option value="social" <?= $post_type === 'social' ? 'selected' : '' ?>>Social</option>
            </select>

            <?php if(!empty($post_type_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $post_type_error ?>
                </section>
            <?php endif; ?>

            <textarea 
                name="content" 
                id="content" 
                placeholder="Write your post content here..."
                class="<?= !empty($content_error) ? 'input-error' : '' ?>"
                required><?= htmlspecialchars($content) ?></textarea>

            <?php if(!empty($content_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $content_error ?>
                </section>
            <?php endif; ?>

            <section class="file-input-info">
                <strong>Image Upload (Optional):</strong><br>
                • Supported formats: JPG, PNG, GIF, WebP<br>
                • Maximum file size: 5MB<br>
                • Recommended aspect ratio: 16:9
            </section>

            <input type="file" 
                   name="post_img" 
                   id="post_img" 
                   accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                   class="<?= !empty($image_error) ? 'input-error' : '' ?>">

            <?php if(!empty($image_error)): ?>
                <section class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?= $image_error ?>
                </section>
            <?php endif; ?>
            
            <?php if($is_edit && !empty($image)): ?>
                <section class="current-image">
                    <p><strong>Current Image:</strong></p>
                    <img src="<?= htmlspecialchars($image) ?>" alt="Current post image">
                    <p><small><i class="fas fa-info-circle"></i> Upload a new image to replace the current one</small></p>
                </section>
            <?php endif; ?>

            <button type="submit">
                <i class="fas fa-<?= $is_edit ? 'save' : 'plus' ?>"></i> 
                <?= $is_edit ? 'Update Post' : 'Create Post' ?>
            </button>
        </section>

        <p>Would you like to? <a href="home.php">Cancel</a></p>
    </form>
</body>
<script src="style/style.js"></script>
</html>
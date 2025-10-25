<?php
session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: index.php");
    exit;
}

include('db.php');


$username_error = $email_error = $profile_pic_error = $general_error = $success_message = '';
$name = $_SESSION['name'];
$email = $_SESSION['email'];
$user_img = $_SESSION['img'];
$role = $_SESSION['role'];
$is_viewing_other_profile = false;
$viewed_user = null;
$is_admin = ($_SESSION['role'] === 'admin');


if (isset($_GET['post_id']) && !empty($_GET['post_id'])) {
    $post_id = $_GET['post_id'];
    
    
    $author_sql = "SELECT users.id, users.username, users.email, users.user_img, users.role 
                   FROM posts 
                   JOIN users ON posts.user_id = users.id 
                   WHERE posts.id = ?";
    $author_stm = $conn->prepare($author_sql);
    $author_stm->bind_param('i', $post_id);
    $author_stm->execute();
    $author_stm->bind_result($author_id, $author_name, $author_email, $author_img, $author_role);
    
    if ($author_stm->fetch()) {
        
        if ($author_id != $_SESSION['user_id']) {
            $is_viewing_other_profile = true;
            $viewed_user = [
                'id' => $author_id,
                'name' => $author_name,
                'email' => $author_email,
                'img' => $author_img,
                'role' => $author_role
            ];
            
            
            $name = $viewed_user['name'];
            $email = $viewed_user['email'];
            $user_img = $viewed_user['img'];
            $role = $viewed_user['role'];
        }
    }
    $author_stm->close();
}


if (isset($_POST['delete_account']) && (!$is_viewing_other_profile || $is_admin)) {
    $user_id_to_delete = $is_viewing_other_profile ? $viewed_user['id'] : $_SESSION['user_id'];
    $is_deleting_own_account = ($user_id_to_delete == $_SESSION['user_id']);
    
    
    if ($is_admin && $is_viewing_other_profile) {
        $check_role_sql = "SELECT role FROM users WHERE id = ?";
        $check_role_stm = $conn->prepare($check_role_sql);
        $check_role_stm->bind_param('i', $user_id_to_delete);
        $check_role_stm->execute();
        $check_role_stm->bind_result($target_role);
        $check_role_stm->fetch();
        $check_role_stm->close();
        
        if ($target_role === 'admin') {
            $general_error = 'Admins cannot delete other admin accounts.';
            header("Location: profile_view.php?error=cannot_delete_admin");
            exit;
        }
    }
    
    
    $conn->begin_transaction();
    
    try {
        
        $delete_likes_sql = "DELETE FROM likes WHERE user_id = ?";
        $delete_likes_stm = $conn->prepare($delete_likes_sql);
        $delete_likes_stm->bind_param('i', $user_id_to_delete);
        $delete_likes_stm->execute();
        $delete_likes_stm->close();
        
        
        $delete_comments_sql = "DELETE FROM comments WHERE user_id = ?";
        $delete_comments_stm = $conn->prepare($delete_comments_sql);
        $delete_comments_stm->bind_param('i', $user_id_to_delete);
        $delete_comments_stm->execute();
        $delete_comments_stm->close();
        
        
        $delete_post_likes_sql = "DELETE likes FROM likes 
                                 JOIN posts ON likes.post_id = posts.id 
                                 WHERE posts.user_id = ?";
        $delete_post_likes_stm = $conn->prepare($delete_post_likes_sql);
        $delete_post_likes_stm->bind_param('i', $user_id_to_delete);
        $delete_post_likes_stm->execute();
        $delete_post_likes_stm->close();
        
        
        $delete_post_comments_sql = "DELETE comments FROM comments 
                                    JOIN posts ON comments.post_id = posts.id 
                                    WHERE posts.user_id = ?";
        $delete_post_comments_stm = $conn->prepare($delete_post_comments_sql);
        $delete_post_comments_stm->bind_param('i', $user_id_to_delete);
        $delete_post_comments_stm->execute();
        $delete_post_comments_stm->close();
        
        
        $get_post_images_sql = "SELECT image_url FROM posts WHERE user_id = ? AND image_url IS NOT NULL";
        $get_post_images_stm = $conn->prepare($get_post_images_sql);
        $get_post_images_stm->bind_param('i', $user_id_to_delete);
        $get_post_images_stm->execute();
        $get_post_images_stm->bind_result($post_image_url);
        
        while ($get_post_images_stm->fetch()) {
            if ($post_image_url && file_exists($post_image_url) && $post_image_url !== 'img/default-post.jpg') {
                unlink($post_image_url);
            }
        }
        $get_post_images_stm->close();
        
        
        $delete_posts_sql = "DELETE FROM posts WHERE user_id = ?";
        $delete_posts_stm = $conn->prepare($delete_posts_sql);
        $delete_posts_stm->bind_param('i', $user_id_to_delete);
        $delete_posts_stm->execute();
        $delete_posts_stm->close();
        
        
        $get_user_img_sql = "SELECT user_img FROM users WHERE id = ?";
        $get_user_img_stm = $conn->prepare($get_user_img_sql);
        $get_user_img_stm->bind_param('i', $user_id_to_delete);
        $get_user_img_stm->execute();
        $get_user_img_stm->bind_result($user_profile_pic);
        $get_user_img_stm->fetch();
        $get_user_img_stm->close();
        
        if ($user_profile_pic && file_exists($user_profile_pic) && $user_profile_pic !== 'user_img/default-avatar.png') {
            unlink($user_profile_pic);
        }
        
        
        $delete_user_sql = "DELETE FROM users WHERE id = ?";
        $delete_user_stm = $conn->prepare($delete_user_sql);
        $delete_user_stm->bind_param('i', $user_id_to_delete);
        $delete_user_stm->execute();
        $delete_user_stm->close();
        
        
        $conn->commit();
        
        if ($is_deleting_own_account) {
            
            session_destroy();
            header("Location: index.php?message=account_deleted");
            exit;
        } else {
            
            header("Location: home.php?message=user_deleted");
            exit;
        }
        
    } catch (Exception $e) {
        
        $conn->rollback();
        $general_error = 'Failed to delete account. Please try again.';
        error_log("Account deletion error: " . $e->getMessage());
    }
}

if (isset($_POST['delete_post']) && $is_admin) {
    $post_id_to_delete = $_POST['post_id'];
    
    $conn->begin_transaction();
    
    try {
        $get_post_image_sql = "SELECT image_url FROM posts WHERE id = ?";
        $get_post_image_stm = $conn->prepare($get_post_image_sql);
        $get_post_image_stm->bind_param('i', $post_id_to_delete);
        $get_post_image_stm->execute();
        $get_post_image_stm->bind_result($post_image_url);
        $get_post_image_stm->fetch();
        $get_post_image_stm->close();
        
        if ($post_image_url && file_exists($post_image_url) && $post_image_url !== 'img/default-post.jpg') {
            unlink($post_image_url);
        }
        
        $delete_post_likes_sql = "DELETE FROM likes WHERE post_id = ?";
        $delete_post_likes_stm = $conn->prepare($delete_post_likes_sql);
        $delete_post_likes_stm->bind_param('i', $post_id_to_delete);
        $delete_post_likes_stm->execute();
        $delete_post_likes_stm->close();
        
        $delete_post_comments_sql = "DELETE FROM comments WHERE post_id = ?";
        $delete_post_comments_stm = $conn->prepare($delete_post_comments_sql);
        $delete_post_comments_stm->bind_param('i', $post_id_to_delete);
        $delete_post_comments_stm->execute();
        $delete_post_comments_stm->close();
        
        $delete_post_sql = "DELETE FROM posts WHERE id = ?";
        $delete_post_stm = $conn->prepare($delete_post_sql);
        $delete_post_stm->bind_param('i', $post_id_to_delete);
        $delete_post_stm->execute();
        $delete_post_stm->close();
        
        $conn->commit();
        $success_message = 'Post deleted successfully!';
        
    } catch (Exception $e) {
        $conn->rollback();
        $general_error = 'Failed to delete post. Please try again.';
        error_log("Post deletion error: " . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] == "POST" && !$is_viewing_other_profile && !isset($_POST['delete_account']) && !isset($_POST['delete_post'])) {
    $name = trim($_POST['username']);
    $email = trim($_POST['email']);
    $new_profile_pic = $user_img;
    
    $is_valid = true;
    
    if(empty($name)) {
        $username_error = 'Username is required';
        $is_valid = false;
    } elseif(strlen($name) < 3) {
        $username_error = 'Username must be at least 3 characters long';
        $is_valid = false;
    } elseif(!preg_match('/^[a-zA-Z0-9_ ]+$/', $name)) {
        $username_error = 'Username can only contain letters, numbers, spaces, and underscores';
        $is_valid = false;
    }
    
    if(empty($email)) {
        $email_error = 'Email is required';
        $is_valid = false;
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = 'Please enter a valid email address';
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
            $new_profile_pic = 'user_img/' . $new_filename;
            
            if (!is_dir('user_img')) {
                mkdir('user_img', 0755, true);
            }
            
            if(!move_uploaded_file($source, $new_profile_pic)) {
                $profile_pic_error = 'Failed to upload profile picture. Please try again.';
                $is_valid = false;
            } else {
                if($user_img !== "" && $user_img !== 'user_img/default-avatar.png' && file_exists($user_img)) {
                    unlink($user_img);
                }
            }
        }
    } elseif(isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $profile_pic_error = 'Profile picture upload failed. Error code: ' . $_FILES['profile_pic']['error'];
        $is_valid = false;
    }
    
    if($is_valid && $email !== $_SESSION['email']) {
        $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $check_stm = $conn->prepare($check_sql);
        $check_stm->bind_param('si', $email, $_SESSION['user_id']);
        $check_stm->execute();
        $check_stm->store_result();
        
        if($check_stm->num_rows > 0) {
            $email_error = 'This email is already registered by another user';
            $is_valid = false;
        }
        $check_stm->close();
    }
    
    if($is_valid && $name !== $_SESSION['name']) {
        $check_user_sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $check_user_stm = $conn->prepare($check_user_sql);
        $check_user_stm->bind_param('si', $name, $_SESSION['user_id']);
        $check_user_stm->execute();
        $check_user_stm->store_result();
        
        if($check_user_stm->num_rows > 0) {
            $username_error = 'This username is already taken';
            $is_valid = false;
        }
        $check_user_stm->close();
    }
    
    if($is_valid) {
        $sql = "UPDATE users SET username = ?, email = ?, user_img = ? WHERE id = ?";
        $stm = $conn->prepare($sql);
        $stm->bind_param('sssi', $name, $email, $new_profile_pic, $_SESSION['user_id']);
        $status = $stm->execute();
        
        if($status){
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $_SESSION['img'] = $new_profile_pic;
            
            $user_img = $new_profile_pic;
            $success_message = 'Profile updated successfully!';
        } else {
            $general_error = 'Failed to update profile. Please try again.';
        }
        $stm->close();
    }
}

$user_id_for_stats = $is_viewing_other_profile ? $viewed_user['id'] : $_SESSION['user_id'];

$stats_sql = "SELECT 
    (SELECT COUNT(*) FROM posts WHERE user_id = ?) as post_count,
    (SELECT COUNT(*) FROM likes 
     JOIN posts ON likes.post_id = posts.id 
     WHERE posts.user_id = ?) as like_count,
    (SELECT COUNT(*) FROM comments 
     JOIN posts ON comments.post_id = posts.id 
     WHERE posts.user_id = ?) as comment_count";

$stats_stm = $conn->prepare($stats_sql);
$stats_stm->bind_param('iii', $user_id_for_stats, $user_id_for_stats, $user_id_for_stats);
$stats_stm->execute();
$stats_stm->bind_result($post_count, $like_count, $comment_count);
$stats_stm->fetch();
$stats_stm->close();

$recent_posts = [];
if ($is_admin && !$is_viewing_other_profile) {
    $posts_sql = "SELECT p.id, p.title, p.content, p.created_at, u.username, u.role 
                  FROM posts p 
                  JOIN users u ON p.user_id = u.id 
                  ORDER BY p.created_at DESC 
                  LIMIT 10";
    $posts_result = $conn->query($posts_sql);
    while ($row = $posts_result->fetch_assoc()) {
        $recent_posts[] = $row;
    }
}

$all_users = [];
if ($is_admin && !$is_viewing_other_profile) {
    $users_sql = "SELECT id, username, email, role FROM users WHERE id != ? AND role != 'admin'";
    $users_stm = $conn->prepare($users_sql);
    $users_stm->bind_param('i', $_SESSION['user_id']);
    $users_stm->execute();
    $users_result = $users_stm->get_result();
    while ($row = $users_result->fetch_assoc()) {
        $all_users[] = $row;
    }
    $users_stm->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <title><?= $is_viewing_other_profile ? htmlspecialchars($name) . "'s Profile" : 'My Profile' ?> - MUBAS Blog</title>
    <style>
        
    </style>
</head>
<body>
    <?php
        
        include('header.php')
    ?>

    <main class="profile-container">

        <section class="profile-header">
            <div class="profile-avatar">
                <?php if($user_img !== ""): ?>
                    <img src="<?= htmlspecialchars($user_img) ?>" alt="Profile Picture">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            <h1 class="profile-name"><?= htmlspecialchars($name) ?></h1>
            <div class="profile-role"><?= htmlspecialchars($role) ?></div>
            <div class="profile-email"><?= htmlspecialchars($email) ?></div>
        </section>

        <section class="profile-stats">
            <div class="stat-card">
                <span class="stat-number"><?= $post_count ?></span>
                <span class="stat-label">Posts</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= $like_count ?></span>
                <span class="stat-label">Likes Received</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= $comment_count ?></span>
                <span class="stat-label">Comments Received</span>
            </div>
        </section>

        <?php if(!$is_viewing_other_profile): ?>
           
            <section class="profile-form-container">
                <h2 class="form-section-title">Edit Profile</h2>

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

                <form action="<?= $_SERVER["PHP_SELF"]?>" method="post" enctype="multipart/form-data">
                    
                    <div class="current-avatar">
                        <p><strong>Current Profile Picture:</strong></p>
                        <?php if($user_img !== ""): ?>
                            <img src="<?= htmlspecialchars($user_img) ?>" alt="Current Profile Picture">
                        <?php else: ?>
                            <p><i>No profile picture set</i></p>
                        <?php endif; ?>
                    </div>

                    
                    <section class="file-input-info">
                        <strong>Update Profile Picture (Optional):</strong><br>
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

                        
                    <input type="text" 
                           name="username" 
                           id="username" 
                           placeholder="&#xf007; Username"
                           value="<?= htmlspecialchars($name) ?>"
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
                           value="<?= htmlspecialchars($email) ?>"
                           class="<?= !empty($email_error) ? 'input-error' : '' ?>"
                           required>

                    <?php if(!empty($email_error)): ?>
                        <section class="error-message">
                            <i class="fas fa-exclamation-triangle"></i> <?= $email_error ?>
                        </section>
                    <?php endif; ?>

                    
                    <div class="form-actions">
                        <a href="home.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Home
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </section>

            <?php if($is_admin): ?>
                
                <section class="admin-zone">
                    <h2 class="admin-zone-title">
                        <i class="fas fa-shield-alt"></i> Admin Controls
                    </h2>
                    
                    <div class="admin-warning">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>Admin Privileges:</strong> You have special permissions to manage content and users.
                    </div>

                    
                    <div class="admin-table">
                        <h3>Recent Posts</h3>
                        <?php if(!empty($recent_posts)): ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Role</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_posts as $post): ?>
                                        <tr>
                                            <td><?= htmlspecialchars(substr($post['title'], 0, 50)) ?><?= strlen($post['title']) > 50 ? '...' : '' ?></td>
                                            <td><?= htmlspecialchars($post['username']) ?></td>
                                            <td><?= htmlspecialchars($post['role']) ?></td>
                                            <td><?= date('M j, Y', strtotime($post['created_at'])) ?></td>
                                            <td>
                                                <form method="post" style="display: inline;">
                                                    <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                                                    <button type="submit" name="delete_post" class="btn-warning" onclick="return confirm('Are you sure you want to delete this post?')">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="no-data">No posts found.</div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>


            <section class="danger-zone">
                <h2 class="danger-zone-title">
                    <i class="fas fa-exclamation-triangle"></i> Danger Zone
                </h2>
                
                <div class="danger-zone-warning">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Warning:</strong> This action cannot be undone. Please be certain.
                </div>

                <div class="delete-info">
                    <p><strong>Deleting your account will permanently remove:</strong></p>
                    <ul>
                        <li>All your posts and their images</li>
                        <li>All comments you've made on other posts</li>
                        <li>All likes you've given to other posts</li>
                        <li>All comments and likes on your posts</li>
                        <li>Your profile information and picture</li>
                    </ul>
                </div>

                <button type="button" class="btn-danger" id="deleteAccountBtn">
                    <i class="fas fa-trash"></i> Delete My Account
                </button>

                <div class="delete-confirm" id="deleteConfirm">
                    <p><strong>Are you absolutely sure you want to delete your account?</strong><br>
                    This action cannot be undone and all your data will be permanently lost.</p>
                    <div class="delete-actions">
                        <form method="post" style="display: inline;">
                            <button type="submit" name="delete_account" class="btn-danger">
                                <i class="fas fa-trash"></i> Yes, Delete My Account
                            </button>
                        </form>
                        <button type="button" class="btn-cancel" id="cancelDelete">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </div>
            </section>

        <?php else: ?>
            
            <div class="form-actions">
                <a href="home.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>
                <?php if(isset($_GET['post_id'])): ?>
                    <a href="post_view.php" class="btn btn-primary" onclick="event.preventDefault(); history.back();">
                        <i class="fas fa-arrow-left"></i> Back to Post
                    </a>
                <?php endif; ?>

                <?php if($is_admin && $viewed_user && $viewed_user['role'] !== 'admin'): ?>
                    <form method="post" style="display: inline;">
                        <button type="submit" name="delete_account" class="btn-danger" onclick="return confirm('Are you sure you want to delete this student account? This action cannot be undone.')">
                            <i class="fas fa-trash"></i> Delete Student Account
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include('footer.php')?>

    <script  src="style/style.js">
        <?php if(!$is_viewing_other_profile): ?>
        
        document.getElementById('profile_pic').addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const currentAvatar = document.querySelector('.current-avatar');
                    currentAvatar.innerHTML = `
                        <p><strong>New Profile Picture Preview:</strong></p>
                        <img src="${e.target.result}" alt="New Profile Picture Preview">
                    `;
                }
                
                reader.readAsDataURL(file);
            }
        });

        <?php endif; ?>
    </script>
</body>
</html>
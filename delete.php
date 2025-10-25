<?php
session_start();
include('db.php');

if(isset($_POST['post_id'])){
    $post_id = $_POST['post_id'];
    
    $verify_sql = "SELECT user_id FROM posts WHERE id = ?";
    $verify_stm = $conn->prepare($verify_sql);
    $verify_stm->bind_param('i', $post_id);
    $verify_stm->execute();
    $verify_stm->bind_result($user_id);
    $verify_stm->fetch();
    $verify_stm->close();
    
    if($user_id && $user_id == $_SESSION['user_id']){
        
        $conn->begin_transaction();
        
        try {
            $delete_likes_sql = "DELETE FROM likes WHERE post_id = ?";
            $delete_likes_stm = $conn->prepare($delete_likes_sql);
            $delete_likes_stm->bind_param('i', $post_id);
            $delete_likes_stm->execute();
            $delete_likes_stm->close();
            
            $delete_comments_sql = "DELETE FROM comments WHERE post_id = ?";
            $delete_comments_stm = $conn->prepare($delete_comments_sql);
            $delete_comments_stm->bind_param('i', $post_id);
            $delete_comments_stm->execute();
            $delete_comments_stm->close();
            
            $delete_post_sql = "DELETE FROM posts WHERE id = ?";
            $delete_post_stm = $conn->prepare($delete_post_sql);
            $delete_post_stm->bind_param('i', $post_id);
            $delete_post_stm->execute();
            $delete_post_stm->close();
            
            $conn->commit();
            
            header('Location: home.php');
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Delete post error: " . $e->getMessage());
            echo 'Failed to delete post and associated data. Please try again.';
        }
        
    } else {
        echo 'Post not found or you do not have permission to delete it.';
    }
    
} else {
    echo 'Invalid request.';
}
?>
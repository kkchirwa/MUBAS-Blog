<?php

function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    }
    
    if ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' min' . ($minutes > 1 ? 's' : '') . ' ago';
    }
    
    if ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    }
    
    if ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
    
    return date('M j, Y', $time);
}

if($_SERVER['REQUEST_METHOD'] == "POST"){
        
        
    $post_id = $_POST['post_in_id'];

if(isset($_POST['action'])){
    if($_POST['action'] == "like"){

        $sql = "SELECT id FROM likes WHERE post_id = ? AND user_id = ?";

        $stm = $conn->prepare($sql);

        $stm->bind_param('ii', $post_id, $_SESSION['user_id']);

        $status = $stm->execute();

        $stm->store_result();


        if($stm->num_rows > 0){
            $sql = "DELETE FROM likes WHERE post_id = ? AND user_id = ?";

            $stm = $conn->prepare($sql);

            $stm->bind_param('ii', $post_id, $_SESSION['user_id']);

            $status = $stm->execute();

            

        }else{
            $sql = "INSERT INTO likes (post_id, user_id) VALUES(?, ?)";
            $stm = $conn->prepare($sql);

            $stm->bind_param('ii', $post_id, $_SESSION['user_id']);

            $status = $stm->execute();
        }

    }elseif($_POST['action'] == "comment"){

        if(isset($_POST['comment_input'])){
            $comment = $_POST['comment_input'];
        
            $sql = "INSERT INTO comments (post_id, user_id, content) VALUES(?,?,?)";

            $stm = $conn->prepare($sql);

            $stm->bind_param('iis', $post_id, $_SESSION['user_id'], $comment);

            $status = $stm->execute();
            
        }

    $sql2 = "SELECT comments.content, comments.created_at, users.username
    FROM comments
    JOIN users ON comments.user_id = users.id
    JOIN posts ON comments.post_id = posts.id
    WHERE comments.post_id = ?
    ORDER BY comments.created_at DESC";

    $stm2 = $conn->prepare($sql2);

    $stm2->bind_param('i', $post_id);

    

    $status = $stm2->execute();

    $stm2->bind_result($c_content, $c_time, $username);
   

    echo '<section id="comments_popup">';
    if($status){
            
        echo '<section>';
            echo '<section class="popup_header">';
                echo '<h3 id="com_label">Comments ';
                echo '<span id="com_num"><span>';
                echo '</h3>';
                echo '<button class="close_btn" id="close">';
                    echo '<i class="fas fa-times"></i>';
                echo '</button>';
            echo '</section>';

            

                
                echo '<section class="comments_container" id="comments_container">';
                    
                while($stm2->fetch()){
                echo '<section class="comment">';
                        echo '<section class="post_head_user" id="user_pic">';
                        echo '<i class="fa-solid fa-user"></i>';
                        echo '</section>';
                        echo '<section class="comment_content">';
                            echo '<section class="c_content">';
                            echo '<h5>';
                            echo $username;
                            echo '</h5>';
                            echo '<p class="comment_text">';
                            echo $c_content;
                            echo '</p>';
                            echo '</section>';
                            echo '<section class="comment_actions">';
                                echo '<a href="#">Like</a>';
                                echo '<a href="#">Reply</a>';
                                echo '<p>';
                                echo time_ago($c_time);
                                echo '</p>';
                            echo '</section>';
                        echo '</section>';
                    echo '</section>';
            }
                echo '</section>';
            
        echo '</section>';

        echo '<section class="comment_input_area">';
            echo '<section class="comment_input">';
                echo '<form action="';
                $_SERVER["PHP_SELF"];
                echo '" method="post" style="width: 100%">';
                echo '<input type="text" name="comment_input" placeholder="Write a comment..." id="commentInput">';
                echo '<input type="hidden" name="post_in_id" value="'.$post_id.'">';
                echo '<button type="submit" name="action" value="comment" class="send_btn">';
                    echo '<i class="fas fa-paper-plane"></i>';
                echo '</button>';
                echo '</form>';
            echo '</section>';
        echo '</section>';
    }
    echo '</section>';
    } 
    }
}

?>

<?php
session_start();
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
    <title>home</title>
    <style>
    </style>
</head>
<body>
    <?php
        
        include('header.php')
    ?>
    <main id="home">
        <?php
        include("db.php");
        include("comments.php");

        function like($p_id){
            include("db.php");
            $like_sql = "SELECT likes.id, users.username 
            FROM likes 
            JOIN users ON likes.user_id = users.id 
            WHERE likes.post_id = ?";
            $like_stm = $conn->prepare($like_sql);
            $like_stm->bind_param('i', $p_id);
            $like_status = $like_stm->execute();
            $like_stm->bind_result($like_id, $liker);
            $count = 0;
            if($like_status){
                while($like_stm->fetch()){
                    $count++;
                }
            }
            return $count;
        }

        function comment($p_id){
            include("db.php");
            $sql = "SELECT comments.id, users.username 
            FROM comments 
            JOIN users ON comments.user_id = users.id 
            WHERE comments.post_id = ?";
            $stm = $conn->prepare($sql);
            $stm->bind_param('i', $p_id);
            $status = $stm->execute();
            $stm->bind_result($comment_id, $commenter);
            $count = 0;
            if($status){
                while($stm->fetch()){
                    $count++;
                }
            }
            return $count == 1 ? $count." Comment" : $count." Comments";
        }

        function check_like($id){
            include('db.php');
            $check_like_sql = "SELECT id FROM likes WHERE post_id = ? AND user_id = ?";
            $check_like_stm = $conn->prepare($check_like_sql);
            $check_like_stm->bind_param('ii', $id, $_SESSION['user_id']);
            $check_like_stm->execute();
            $check_like_stm->store_result();
            $button_color = $check_like_stm->num_rows > 0 ? 'color: #1877F2;' : 'color: #65676B;';
            return $button_color;
        }

        function post($id,$userId,$title,$content,$post_type,$img,$time,$name,$user_img,$count){
            if($count < 3){
                echo '<section class="home_post_card">';
                echo '<section class="post_main">';
                if(htmlspecialchars($img) != NULL){
                echo '<section class="post_img">';
                echo '<img class="post" src="'.htmlspecialchars($img).'" alt="">';
                echo '</section>';
                }
                echo '<section class="post_head">';
                echo '<section class="post_head_user" style="margin: 10px;">';
    
                if($user_img !== "" && $user_img !== null){
                    echo '<img src="'.htmlspecialchars($user_img).'" alt="" id="user_img">';
                }else{
                    echo '<i class="fa-solid fa-user"></i>';
                }
    
                echo '<section class="user-info-section">';
                echo '<a href="profile_view.php?post_id='.$id.'" class="profile-link">';
                echo "<h4>".ucwords($name)."</h4>";
                echo "<p>".time_ago($time)."</p>";
                echo '</a>';
                echo '</section>';

                if($_SESSION['name'] == $name){
                    echo '<form action="createpost.php" method="get">';
                    echo '<input type="hidden" name="post_id" value="'.$id.'">';
                    echo '<button action="submit" class="edit_btn"><i class="fa-solid fa-edit"></i></button>';
                    echo '</form>';
                }
                echo "</section>";
                echo '<section class="hidden_opt" data-post="'.$id.'">';
                echo '<button>Copy Link</button>';
                if($_SESSION['name'] == $name){
                    echo '<section id="delete">';
                    echo '<form action="delete.php" method="post">';
                    echo '<input type="hidden" name="post_id" value="'.$id.'">';
                    echo '<button action="submit" id="del_btn">Delete Post</button>';
                    echo '</form>';
                    echo '</section>';
                }
                echo '</section>';
                echo '<aside class="menu_i">';
                echo '<i class="fa-solid fa-ellipsis-vertical" style="cursor: pointer; font-size: 24px; margin: 10px;"></i>';
                echo "</aside>";
                echo "</section>";
                echo '<h3 id="post_title">'.ucwords($title).'</h3>';
                echo '<p id="desc_p"><span class="desc" id="s'.$id.'">';
                echo htmlspecialchars($content);
                echo '</span></p>';
                echo "</section>";
                echo '<form action="post_view.php" method="post">';
                echo '<input type="hidden" name="post_in_id" value="'.$id.'">';
                echo '<button type="submit" id="read"> Read Article <i class="fas fa-arrow-right"></i></button>';
                echo '</form>';
                echo '<section class="post_foot">';
                echo '<p id="like_num"><i class="fa-regular fa-heart"></i> '.like($id).'<span id="com_num" style="float: right;">'.comment($id).'<span></p>';
                echo '<form action="'.$_SERVER["PHP_SELF"].'" method="post">';
                echo '<input type="hidden" name="post_in_id" value="'.$id.'">';
                echo '<button type="submit" name="action" value="like" id="like" style="'.check_like($id).'"><i class="fa-regular fa-thumbs-up"></i> Like</button>';
                echo '<button type="submit" name="action" value="comment" id="comment"><i class="fa-regular fa-comment"></i> Comment</button>';
                echo '<button><i class="fa-solid fa-share"></i> Share</button></form>';
                echo "</section>";
                echo "</section>";
                return true; 
            }
            return false;
        }

        $sql = "SELECT posts.id, posts.user_id, posts.title, posts.content, posts.post_type, posts.image_url, posts.created_at, users.username, users.user_img
                FROM posts
                JOIN users ON posts.user_id = users.id
                ORDER BY posts.created_at DESC";    
        
        $stm = $conn->prepare($sql);
        $status = $stm->execute();
        $stm->bind_result($id,$userId,$title,$content,$post_type,$post_img,$time,$name,$user_img);

        
        $all_posts = [];
        if($status){
            while($stm->fetch()){
                $all_posts[] = [
                    'id' => $id,
                    'userId' => $userId,
                    'title' => $title,
                    'content' => $content,
                    'post_type' => $post_type,
                    'post_img' => $post_img,
                    'time' => $time,
                    'name' => $name,
                    'user_img' => $user_img
                ];
            }

            
            echo '<button id="latest_btn" class="p_btn">Latest Posts</button>';
            echo '<section id="latest" class="home_p">';
            $latest_count = 0;
            foreach($all_posts as $post) {
                if($latest_count < 3) {
                    post($post['id'], $post['userId'], $post['title'], $post['content'], $post['post_type'], $post['post_img'], $post['time'], $post['name'], $post['user_img'], $latest_count);
                    $latest_count++;
                }
            }
            echo '</section>';

            echo '<a href="academic.php"><button id="academic_btn" class="p_btn">Academic Posts <i class="fas fa-arrow-right"></i></button></a>';
            echo '<section id="academic" class="home_p">';
            $academic_count = 0;
            foreach($all_posts as $post) {
                if($post['post_type'] == "academic" && $academic_count < 3) {
                    post($post['id'], $post['userId'], $post['title'], $post['content'], $post['post_type'], $post['post_img'], $post['time'], $post['name'], $post['user_img'], $academic_count);
                    $academic_count++;
                }
            }
            echo '</section>';

            echo '<a href="sport.php"><button id="sports_btn" class="p_btn">Sports Posts <i class="fas fa-arrow-right"></i></button></a>';
            echo '<section id="sports" class="home_p">';
            $sports_count = 0;
            foreach($all_posts as $post) {
                if($post['post_type'] == "sports" && $sports_count < 3) {
                    post($post['id'], $post['userId'], $post['title'], $post['content'], $post['post_type'], $post['post_img'], $post['time'], $post['name'], $post['user_img'], $sports_count);
                    $sports_count++;
                }
            }
            echo '</section>';

            echo '<a href="social.php"><button id="social_btn" class="p_btn">Social Posts <i class="fas fa-arrow-right"></i></button></a>';
            echo '<section id="social" class="home_p">';
            $social_count = 0;
            foreach($all_posts as $post) {
                if($post['post_type'] == "social" && $social_count < 3) {
                    post($post['id'], $post['userId'], $post['title'], $post['content'], $post['post_type'], $post['post_img'], $post['time'], $post['name'], $post['user_img'], $social_count);
                    $social_count++;
                }
            }
            echo '</section>';

        } else {
            echo "Error loading posts";
        }
        ?>
    </main>

    <?php include('footer.php')?>
</body>
<script src="style/style.js"></script>
</html>
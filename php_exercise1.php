<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "Root@1234";
$database = "facebook_db";
$con = new mysqli($servername, $username, $password, $database);
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
// Main user: stays fixed for Welcome message
$main_user_id = 1; 
$sql_main_user = "SELECT * FROM tUser WHERE User_id = $main_user_id";
$result_main_user = $con->query($sql_main_user);
$main_user = $result_main_user->fetch_assoc();
// Wall user: initially same as main user
$wall_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
// Fetch friends of main user (optional: could fetch wall_user friends if desired)
$sql_friend = "SELECT DISTINCT u.User_id, u.Name 
               FROM tFriends f 
               JOIN tUser u ON f.friend_id=u.User_id 
               WHERE f.user_id=$main_user_id";
$result_friend = $con->query($sql_friend);
// Fetch initial posts for main user
if($wall_user_id)
{
    $sql_post = "SELECT post, posting_date FROM tWall WHERE user_id=$wall_user_id ORDER BY posting_date DESC";
}
else{
    $sql_post="SELECT post, posting_date FROM tWall
        WHERE user_id = $main_user_id
        OR user_id IN (SELECT friend_id FROM tFriends WHERE user_id=$main_user_id)
        ORDER BY posting_date DESC";
}
$result_post = $con->query($sql_post);
if (isset($_POST['post_submit'])) {
    $post = trim($_POST['new_post']); 
    $user_id = $main_user_id; 

    if (!empty($post)) {
        $sql_insert = "INSERT INTO tWall (user_id, post, posting_date) VALUES ($user_id, '$post', NOW())";

        if ($con->query($sql_insert)) {
            // Redirect to same page to clear textarea and prevent resubmission
            header("Location:sam.php"); 
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Social Media Landing</title>
<link rel="stylesheet" href="php_exercise.css">
</head>
<body>
<div class="header">
    <header>
        <h2>Welcome <a href="profile.php?user_id=<?php echo $main_user['User_id']; ?>">
        <?php echo htmlspecialchars($main_user['Name']); ?></a></h2>
    </header>
</div>
<div class="container">
    <!-- Friends List -->
    <div class="friends">
        <h3>Friends</h3>
        <?php
        if ($result_friend->num_rows > 0) {
            while($friend = $result_friend->fetch_assoc()) {
                echo '<span class="friend-link" data-userid="'. $friend['User_id'] .'">'
                     . htmlspecialchars($friend['Name']) . '</span>';
            }
        } else {
            echo "No friends yet.";
        }
        ?>
    </div>
    <!-- Wall Posts -->
    <div class="wall" id="wall-posts">
        <h3>Posts</h3>
        <?php
        if ($result_post->num_rows > 0) {
            while($post = $result_post->fetch_assoc()) {
                echo '<div class="post">';
                echo '<strong>' . $post['posting_date'] . '</strong><br>';
                echo htmlspecialchars($post['post']);
                echo '</div>';
            }
        } else {
            echo "No posts yet.";
        }
        ?>
        <div class="create-post">
            <form method="POST">
                <textarea name="new_post" class="post-textarea" placeholder="Write something..." required></textarea><br>
                <button type="submit" name="post_submit">Post</button>
            </form>
        </div>
    </div>  
</div>

<script>
// Attach click event to all friend links
document.querySelectorAll('.friend-link').forEach(link => {
    link.addEventListener('click', function(){
        const friend_id = this.dataset.userid;
        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'get_posts.php?user_id=' + friend_id, true);
        xhr.onload = function() {
            if(xhr.status === 200){
                document.getElementById('wall-posts').innerHTML = '<h3>Posts</h3>' + xhr.responseText;
            }
        };
        xhr.send();
    });
});
</script>
</body>
</html>
<?php $con->close(); ?>

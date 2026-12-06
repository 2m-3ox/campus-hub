<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
require_once 'includes/upload.php';
$success = $error = '';
$user_id = (int) $_SESSION['user_id'];
if(isset($_POST['submit_feedback'])){
    csrf_verify();
    $subject = trim($_POST['subject'] ?? '');
    $msg     = trim($_POST['message'] ?? '');
    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $upload  = save_image_upload('image', 'feedback');
    if($subject === '' || $msg === ''){
        $error = 'Please fill in the subject and your message.';
    } elseif(isset($upload['error'])){
        $error = $upload['error'];
    } elseif(db_exec($conn, "INSERT INTO feedback (user_id, subject, message, image, rating, created_at) VALUES (?, ?, ?, ?, ?, NOW())", 'isssi', $user_id, $subject, $msg, $upload['path'], $rating) > 0){
        $success = 'Thank you! Your feedback has been submitted successfully.';
    } else {
        $error = 'Something went wrong. Please try again.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Feedback - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.star-rating{display:flex;flex-direction:row-reverse;justify-content:flex-end;gap:6px;margin-top:6px;}
.star-rating input{display:none;}
.star-rating label{font-size:30px;cursor:pointer;color:#ddd;transition:color 0.2s;}
.star-rating input:checked~label,.star-rating label:hover,.star-rating label:hover~label{color:#f39c12;}
.upload-preview{width:100%;max-height:220px;object-fit:cover;border-radius:10px;margin-top:12px;display:none;border:2px solid #e0ddf5;}
.upload-zone{border:2px dashed #e0ddf5;border-radius:12px;padding:28px;text-align:center;cursor:pointer;transition:all 0.2s;background:#faf9ff;}
.upload-zone:hover{border-color:#7F77DD;background:#f0eeff;}
.upload-zone p{font-size:13px;color:#9490b8;margin-top:8px;}
</style>


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Feedback</h2><p>Share your experience with us</p></div>
  </div>
  <div class="form-box">
    <div class="form-intro">We value your feedback! Help us improve Campus Hub and our campus services by sharing your thoughts, suggestions, or experience. Your feedback goes directly to our admin team and helps us serve you better.</div>
    <?php if($success): ?><div class="alert alert-success">&#10003; <?php echo $success; ?></div><?php endif; ?>
    <?php if($error):   ?><div class="alert alert-danger">&#10007; <?php echo $error; ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="form-group">
        <label>Rating</label>
        <div class="star-rating">
          <input type="radio" name="rating" id="s5" value="5" checked><label for="s5">&#9733;</label>
          <input type="radio" name="rating" id="s4" value="4"><label for="s4">&#9733;</label>
          <input type="radio" name="rating" id="s3" value="3"><label for="s3">&#9733;</label>
          <input type="radio" name="rating" id="s2" value="2"><label for="s2">&#9733;</label>
          <input type="radio" name="rating" id="s1" value="1"><label for="s1">&#9733;</label>
        </div>
      </div>
      <div class="form-group">
        <label>Subject</label>
        <input type="text" name="subject" placeholder="What is your feedback about?" required>
      </div>
      <div class="form-group">
        <label>Your Message</label>
        <textarea name="message" rows="5" placeholder="Share your thoughts, suggestions, or experience in detail..." required></textarea>
      </div>
      <div class="form-group">
        <label>Attach Screenshot (optional)</label>
        <div class="upload-zone" onclick="document.getElementById('fb-img').click()">
          <div style="font-size:32px;">&#128247;</div>
          <p>Click to upload a screenshot or image<br><small>JPG, PNG, GIF, WEBP accepted</small></p>
        </div>
        <input type="file" id="fb-img" name="image" accept="image/*" style="display:none" onchange="previewImg(this)">
        <img id="img-preview" class="upload-preview" src="" alt="Preview">
      </div>
      <button type="submit" name="submit_feedback" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;">Submit Feedback</button>
    </form>
  </div>
</div>
<script>
function previewImg(input){
    if(input.files&&input.files[0]){
        const reader=new FileReader();
        reader.onload=e=>{const img=document.getElementById('img-preview');img.src=e.target.result;img.style.display='block';}
        reader.readAsDataURL(input.files[0]);
    }
}
if(localStorage.getItem('darkMode')==='1') document.body.classList.add('dark-mode');
</script>

<?php include_once 'includes/chatbot.php'; ?>
</body></html>

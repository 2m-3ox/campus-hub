<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
require_once 'includes/upload.php';
$success = $error = '';
$user_id = (int) $_SESSION['user_id'];
if(isset($_POST['submit_report'])){
    csrf_verify();
    $title  = trim($_POST['title'] ?? '');
    $desc   = trim($_POST['description'] ?? '');
    $upload = save_image_upload('image', 'report');
    if($title === '' || $desc === ''){
        $error = 'Please fill in the title and the description.';
    } elseif(isset($upload['error'])){
        $error = $upload['error'];
    } elseif(db_exec($conn, "INSERT INTO reports (user_id, title, description, image, status, created_at) VALUES (?, ?, ?, ?, 'open', NOW())", 'isss', $user_id, $title, $desc, $upload['path']) > 0){
        $success = 'Your report has been submitted successfully. Our team will review it shortly.';
    } else {
        $error = 'Something went wrong. Please try again.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Report Issue - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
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
    <div class="topbar-left"><h2>Report an Issue</h2><p>Let us know about any campus problems</p></div>
  </div>
  <div class="form-box">
    <div class="form-intro">Found a problem on campus? Use this form to report maintenance issues, broken equipment, safety concerns, or anything that needs admin attention. Our team will review and resolve your report as soon as possible.</div>
    <?php if($success): ?><div class="alert alert-success">&#10003; <?php echo $success; ?></div><?php endif; ?>
    <?php if($error):   ?><div class="alert alert-danger">&#10007; <?php echo $error; ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="form-group">
        <label>Issue Title</label>
        <input type="text" name="title" placeholder="e.g. Broken projector in Tower Block Room T201" required>
      </div>
      <div class="form-group">
        <label>Describe the Issue</label>
        <textarea name="description" rows="5" placeholder="Describe the issue in detail — location, what happened, urgency level..." required></textarea>
      </div>
      <div class="form-group">
        <label>Attach a Photo (optional)</label>
        <div class="upload-zone" onclick="document.getElementById('img-input').click()">
          <div style="font-size:32px;">&#128247;</div>
          <p>Click to upload a photo of the issue<br><small>JPG, PNG, GIF, WEBP accepted</small></p>
        </div>
        <input type="file" id="img-input" name="image" accept="image/*" style="display:none" onchange="previewImg(this)">
        <img id="img-preview" class="upload-preview" src="" alt="Preview">
      </div>
      <button type="submit" name="submit_report" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;">Submit Report</button>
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

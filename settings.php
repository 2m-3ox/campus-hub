<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
require_once 'includes/upload.php';
$success = $error = '';
$user_id = (int) $_SESSION['user_id'];
$user    = db_one($conn, "SELECT * FROM users WHERE id = ?", 'i', $user_id);
if(!$user){ header('Location: auth/logout.php'); exit(); }

if(isset($_POST['update_profile'])){
    csrf_verify();
    $name   = trim($_POST['name'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $upload = save_image_upload('profile_pic', 'profile');
    $pic    = $upload['path'] ?? '' ?: ($user['profile_pic'] ?? '');
    if($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = 'Please enter your name and a valid email address.';
    } elseif(isset($upload['error'])){
        $error = $upload['error'];
    } elseif(db_value($conn, "SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", 'si', $email, $user_id) > 0){
        $error = 'That email address is already used by another account.';
    } elseif(db_exec($conn, "UPDATE users SET name = ?, email = ?, profile_pic = ? WHERE id = ?", 'sssi', $name, $email, $pic, $user_id) >= 0){
        $_SESSION['user_name'] = $_SESSION['name'] = $name;
        $success = 'Profile updated successfully!';
        $user['name'] = $name; $user['email'] = $email; $user['profile_pic'] = $pic;
    } else {
        $error = 'Failed to update profile.';
    }
}
if(isset($_POST['change_password'])){
    csrf_verify();
    $old  = $_POST['old_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    if(!password_verify($old, $user['password']))  $error = 'Current password is incorrect.';
    elseif($new !== $conf)                         $error = 'New passwords do not match.';
    elseif(strlen($new) < 8)                       $error = 'Password must be at least 8 characters.';
    else {
        db_exec($conn, "UPDATE users SET password = ? WHERE id = ?", 'si', password_hash($new, PASSWORD_DEFAULT), $user_id);
        $user['password'] = password_hash($new, PASSWORD_DEFAULT);
        session_regenerate_id(true);
        log_activity($conn, $user_id, 'password_changed');
        $success = 'Password changed successfully!';
    }
}
$initial = strtoupper(substr($user['name'],0,1));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Settings - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.settings-tabs{display:flex;gap:4px;margin-bottom:24px;background:#f5f4fc;padding:4px;border-radius:12px;}
.tab-btn{flex:1;padding:10px;border:none;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;background:transparent;color:#9490b8;transition:all 0.2s;font-family:'Poppins',sans-serif;}
.tab-btn.active{background:#fff;color:#4a3fb5;box-shadow:0 2px 8px rgba(74,63,181,0.12);}
.tab-content{display:none;}.tab-content.active{display:block;}
.profile-pic-wrap{display:flex;align-items:center;gap:20px;margin-bottom:24px;padding:20px;background:#f8f7ff;border-radius:12px;}
.avatar-pic{width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid #e0ddf5;}
.avatar-letter{width:80px;height:80px;border-radius:50%;background:#4a3fb5;color:#fff;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;}
.switch{position:relative;width:44px;height:24px;display:inline-block;}
.switch input{opacity:0;width:0;height:0;}
.slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#ddd;border-radius:24px;transition:.3s;}
.slider:before{position:absolute;content:"";width:18px;height:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s;}
input:checked+.slider{background:#4a3fb5;}
input:checked+.slider:before{transform:translateX(20px);}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:18px 0;border-bottom:1px solid #e0ddf5;}
.toggle-row:last-child{border-bottom:none;}
</style>


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Settings</h2><p>Manage your account and preferences</p></div>
  </div>
  <?php if($success): ?><div class="alert alert-success">&#10003; <?php echo $success; ?></div><?php endif; ?>
  <?php if($error):   ?><div class="alert alert-danger">&#10007; <?php echo $error; ?></div><?php endif; ?>
  <div class="form-box" style="max-width:700px;">
    <div class="settings-tabs">
      <button class="tab-btn active" onclick="switchTab('profile',this)">Profile</button>
      <button class="tab-btn"        onclick="switchTab('password',this)">Password</button>
      <button class="tab-btn"        onclick="switchTab('appearance',this)">Appearance</button>
    </div>

    <!-- Profile Tab -->
    <div class="tab-content active" id="tab-profile">
      <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="profile-pic-wrap">
          <?php if(!empty($user['profile_pic']) && file_exists($user['profile_pic'])): ?>
            <img src="<?php echo e($user['profile_pic']); ?>" alt="Profile" class="avatar-pic">
          <?php else: ?>
            <div class="avatar-letter"><?php echo e($initial); ?></div>
          <?php endif; ?>
          <div>
            <div style="font-weight:600;color:#2d2460;font-size:15px;margin-bottom:4px;"><?php echo htmlspecialchars($user['name']); ?></div>
            <div style="font-size:13px;color:#9490b8;margin-bottom:10px;"><?php echo htmlspecialchars($user['email']); ?></div>
            <label style="cursor:pointer;" onclick="document.getElementById('pic-input').click()">
              <span class="btn btn-secondary btn-sm">Change Photo</span>
            </label>
            <input type="file" id="pic-input" name="profile_pic" accept="image/*" style="display:none" onchange="previewPic(this)">
          </div>
        </div>
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
        </div>
        <div class="form-group">
          <label>Email Address</label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
      </form>
    </div>

    <!-- Password Tab -->
    <div class="tab-content" id="tab-password">
      <form method="POST">
        <?php echo csrf_field(); ?>
        <div class="form-group"><label>Current Password</label><input type="password" name="old_password" placeholder="Enter current password" required></div>
        <div class="form-group"><label>New Password</label><input type="password" name="new_password" placeholder="Min 8 characters" required></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" placeholder="Repeat new password" required></div>
        <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
      </form>
    </div>

    <!-- Appearance Tab -->
    <div class="tab-content" id="tab-appearance">
      <div class="toggle-row">
        <div>
          <div style="font-size:14px;font-weight:600;color:#2d2460;">Dark Mode</div>
          <div style="font-size:12px;color:#9490b8;margin-top:3px;">Switch between light and dark theme</div>
        </div>
        <label class="switch"><input type="checkbox" id="dark-toggle" onchange="toggleDark(this.checked)"><span class="slider"></span></label>
      </div>
    </div>
  </div>
</div>
<script>
function switchTab(name,btn){
    document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.getElementById('tab-'+name).classList.add('active');
    btn.classList.add('active');
}
function toggleDark(on){ document.body.classList.toggle('dark-mode',on); document.documentElement.classList.toggle('dark-mode',on); localStorage.setItem('darkMode',on?'1':'0'); }
function previewPic(input){
    if(input.files&&input.files[0]){
        const reader=new FileReader();
        reader.onload=e=>{
            let el=document.querySelector('.avatar-pic')||document.querySelector('.avatar-letter');
            if(el.tagName==='DIV'){
                const img=document.createElement('img');
                img.className='avatar-pic'; img.src=e.target.result;
                el.replaceWith(img);
            } else { el.src=e.target.result; }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
if(localStorage.getItem('darkMode')==='1'){ document.body.classList.add('dark-mode'); document.getElementById('dark-toggle').checked=true; }
</script>

<?php include_once 'includes/chatbot.php'; ?>
</body></html>

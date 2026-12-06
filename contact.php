<?php
require_once __DIR__ . '/includes/session.php';
require_once 'includes/db.php';
require_once 'includes/auth_check.php';
require_once 'includes/csrf.php';
$success = '';
if(isset($_POST['send_message'])) { csrf_verify(); $success = 'Your message has been sent! We will get back to you within 24 hours.'; }
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Contact Us - Campus Hub</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=9">
<style>
.contact-grid{display:grid;grid-template-columns:1fr 1.6fr;gap:24px;}
@media(max-width:900px){.contact-grid{grid-template-columns:1fr;}}
.info-card{background:linear-gradient(135deg,#2d2460,#4a3fb5);border-radius:16px;padding:32px;color:#fff;}
.info-card h3{font-size:20px;font-weight:700;margin-bottom:8px;}
.info-card p{font-size:13px;opacity:0.8;margin-bottom:28px;line-height:1.7;}
.contact-item{display:flex;align-items:flex-start;gap:14px;margin-bottom:22px;}
.c-icon{width:42px;height:42px;background:rgba(255,255,255,0.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;}
.c-text{font-size:13px;line-height:1.6;}
.c-text strong{display:block;font-size:13px;font-weight:600;margin-bottom:2px;}
.social-row{display:flex;gap:10px;margin-top:24px;}
.soc{width:40px;height:40px;background:rgba(255,255,255,0.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;text-decoration:none;transition:background 0.2s;}
.soc:hover{background:rgba(255,255,255,0.3);}
</style>


</head>
<body><script>if(localStorage.getItem("darkMode")==="1"){document.documentElement.classList.add("dark-mode");document.addEventListener("DOMContentLoaded",function(){document.body.classList.add("dark-mode");});}</script>
<?php include 'includes/sidebar.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-left"><h2>Contact Us</h2><p>Get in touch with the Campus Hub team</p></div>
  </div>
  <?php if($success): ?><div class="alert alert-success">&#10003; <?php echo $success; ?></div><?php endif; ?>
  <div class="contact-grid">
    <div class="info-card">
      <h3>We are here to help</h3>
      <p>Have questions or need assistance? Reach out through any of the channels below and our team will respond promptly.</p>
      <div class="contact-item">
        <div class="c-icon">&#128205;</div>
        <div class="c-text"><strong>Address</strong>University of Cyberjaya, Persiaran Bestari, Cyber 11, 63000 Cyberjaya, Selangor</div>
      </div>
      <div class="contact-item">
        <div class="c-icon">&#128222;</div>
        <div class="c-text"><strong>Phone</strong>+603-8313 7000<br>Mon–Fri, 8:30am–5:30pm</div>
      </div>
      <div class="contact-item">
        <div class="c-icon">&#128140;</div>
        <div class="c-text"><strong>Email</strong>campushub@ucy.edu.my<br>We reply within 24 hours</div>
      </div>
      <div class="contact-item">
        <div class="c-icon">&#128187;</div>
        <div class="c-text"><strong>Live Chat</strong>Use the chatbot on any page for instant help</div>
      </div>
      <div class="social-row">
        <a href="#" class="soc">&#127760;</a>
        <a href="#" class="soc">&#128247;</a>
        <a href="#" class="soc">&#128038;</a>
        <a href="#" class="soc">&#128188;</a>
      </div>
    </div>
    <div class="card" style="margin-bottom:0;">
      <div class="card-title">Send Us a Message</div>
      <form method="POST">
        <?php echo csrf_field(); ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div class="form-group"><label>Your Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($_SESSION['user_name']??''); ?>" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="your@email.com" required></div>
        </div>
        <div class="form-group">
          <label>Subject</label>
          <select name="subject">
            <option>General Inquiry</option>
            <option>Booking Issue</option>
            <option>Technical Problem</option>
            <option>Feedback & Suggestions</option>
            <option>Other</option>
          </select>
        </div>
        <div class="form-group"><label>Message</label><textarea name="message" rows="6" placeholder="How can we help you?" required></textarea></div>
        <button type="submit" name="send_message" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;">&#128140; Send Message</button>
      </form>
    </div>
  </div>
</div>
<script>if(localStorage.getItem('darkMode')==='1') document.body.classList.add('dark-mode');</script>

<?php include_once 'includes/chatbot.php'; ?>
</body></html>
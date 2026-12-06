<?php /* includes/chatbot.php — paste at bottom of every page, just before </body> */ ?>

<!-- ==================== CAMPUS HUB CHATBOT ==================== -->
<style>
#chatbot-btn {
  position: fixed;
  bottom: 28px;
  right: 28px;
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background: linear-gradient(135deg, #6c3fc5, #8b5cf6);
  color: #fff;
  border: none;
  cursor: pointer;
  font-size: 26px;
  box-shadow: 0 4px 18px rgba(108,63,197,.45);
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform .2s, box-shadow .2s;
}
#chatbot-btn:hover { transform: scale(1.1); box-shadow: 0 6px 24px rgba(108,63,197,.6); }

#chatbot-box {
  position: fixed;
  bottom: 100px;
  right: 28px;
  width: 340px;
  max-height: 480px;
  background: var(--card-bg, #fff);
  border-radius: 18px;
  box-shadow: 0 8px 40px rgba(0,0,0,.18);
  display: none;
  flex-direction: column;
  z-index: 9998;
  overflow: hidden;
  border: 1px solid rgba(108,63,197,.15);
}
#chatbot-box.open { display: flex; }

#chat-header {
  background: linear-gradient(135deg, #6c3fc5, #8b5cf6);
  color: #fff;
  padding: 14px 18px;
  font-weight: 600;
  font-size: 15px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: 'Poppins', sans-serif;
}
#chat-header span.dot {
  width: 9px; height: 9px;
  background: #4ade80;
  border-radius: 50%;
  display: inline-block;
}
#chat-header .close-btn {
  margin-left: auto;
  background: none;
  border: none;
  color: #fff;
  font-size: 20px;
  cursor: pointer;
  line-height: 1;
  padding: 0 4px;
}

#chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 14px 14px 6px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  background: var(--bg, #f8f7fc);
}
.chat-bubble {
  max-width: 82%;
  padding: 10px 14px;
  border-radius: 16px;
  font-size: 13.5px;
  line-height: 1.5;
  font-family: 'Poppins', sans-serif;
  word-break: break-word;
}
.chat-bubble.bot {
  background: #fff;
  color: #1e1b4b;
  align-self: flex-start;
  border-bottom-left-radius: 4px;
  box-shadow: 0 2px 8px rgba(0,0,0,.07);
}
.chat-bubble.user {
  background: linear-gradient(135deg, #6c3fc5, #8b5cf6);
  color: #fff;
  align-self: flex-end;
  border-bottom-right-radius: 4px;
}
#chat-typing {
  font-size: 12px;
  color: #888;
  padding: 0 4px;
  display: none;
  font-family: 'Poppins', sans-serif;
}

#chat-footer {
  display: flex;
  padding: 10px 12px;
  gap: 8px;
  border-top: 1px solid rgba(108,63,197,.1);
  background: var(--card-bg, #fff);
}
#chat-input {
  flex: 1;
  border: 1.5px solid #d1c4f0;
  border-radius: 20px;
  padding: 8px 14px;
  font-size: 13px;
  font-family: 'Poppins', sans-serif;
  outline: none;
  background: var(--bg, #f8f7fc);
  color: var(--text, #1e1b4b);
  transition: border .2s;
}
#chat-input:focus { border-color: #6c3fc5; }
#chat-send {
  background: linear-gradient(135deg, #6c3fc5, #8b5cf6);
  color: #fff;
  border: none;
  border-radius: 50%;
  width: 36px;
  height: 36px;
  cursor: pointer;
  font-size: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: transform .15s;
}
#chat-send:hover { transform: scale(1.1); }

/* Quick reply chips */
.quick-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 4px;
}
.chip {
  background: #ede9ff;
  color: #6c3fc5;
  border: 1px solid #c4b5fd;
  border-radius: 20px;
  padding: 4px 12px;
  font-size: 12px;
  cursor: pointer;
  font-family: 'Poppins', sans-serif;
  transition: background .15s;
}
.chip:hover { background: #d8ccff; }
</style>

<!-- Floating button -->
<button id="chatbot-btn" onclick="toggleChat()" title="Campus Hub Assistant">💬</button>

<!-- Chat box -->
<div id="chatbot-box">
  <div id="chat-header">
    <span class="dot"></span>
    🎓 Campus Hub Assistant
    <button class="close-btn" onclick="toggleChat()">✕</button>
  </div>
  <div id="chat-messages">
    <!-- welcome bubble injected by JS -->
  </div>
  <div id="chat-typing">Assistant is typing…</div>
  <div id="chat-footer">
    <input id="chat-input" type="text" placeholder="Ask me anything…" onkeydown="if(event.key==='Enter') sendMsg()">
    <button id="chat-send" onclick="sendMsg()">➤</button>
  </div>
</div>

<script>
(function(){

  /* ---- helpers ---- */
  function $(id){ return document.getElementById(id); }

  function addMsg(text, who, chips){
    const wrap = document.createElement('div');
    wrap.style.display = 'flex';
    wrap.style.flexDirection = 'column';
    wrap.style.alignItems = who === 'user' ? 'flex-end' : 'flex-start';

    const b = document.createElement('div');
    b.className = 'chat-bubble ' + who;
    b.innerHTML = text;
    wrap.appendChild(b);

    if(chips && chips.length){
      const row = document.createElement('div');
      row.className = 'quick-chips';
      chips.forEach(c => {
        const btn = document.createElement('button');
        btn.className = 'chip';
        btn.textContent = c;
        btn.onclick = () => { addMsg(c,'user'); row.remove(); handleReply(c); };
        row.appendChild(btn);
      });
      wrap.appendChild(row);
    }

    $('chat-messages').appendChild(wrap);
    $('chat-messages').scrollTop = 99999;
  }

  /* ---- bot brain ---- */
  function getBotReply(msg){
    const m = msg.toLowerCase().trim();

    // Greetings
    if(/^(hi|hello|hey|good\s*(morning|afternoon|evening)|howdy|yo)\b/.test(m))
      return { text: 'Hello! 👋 How can I help you today?',
               chips: ['Book a room','My bookings','Report an issue','Contact support'] };

    // Booking
    if(/book|reserv|room/.test(m))
      return { text: '📅 To book a room:<br>1. Click <b>Book a Room</b> in the sidebar.<br>2. Pick a room and choose your date & time.<br>3. Submit — admin will approve shortly.' };

    // My bookings / status
    if(/my.booking|booking.status|view.booking|cancel/.test(m))
      return { text: '📋 Go to <b>My Bookings</b> in the sidebar to see all your bookings, their status (Pending / Approved / Rejected), and to cancel pending ones.' };

    // Availability
    if(/availab|free|empty|when/.test(m))
      return { text: '🔍 On the <b>Book a Room</b> page, select a room and date — available time slots will show in green, booked slots in red, in real time.' };

    // Report
    if(/report|issue|problem|broken|fault|mainten/.test(m))
      return { text: '🛠️ Go to <b>Report an Issue</b> in the sidebar. Fill in a title, describe the problem, and optionally upload a photo. Our team will look into it!' };

    // Feedback
    if(/feedback|review|rating|comment|suggest/.test(m))
      return { text: '⭐ You can leave feedback from the <b>Feedback</b> page in the sidebar. Rate your experience, choose a subject, and add a message.' };

    // Password / login
    if(/password|login|sign.in|forgot|reset/.test(m))
      return { text: '🔑 Forgot your password? On the login page, click <b>Forgot Password</b> and enter your email. A temporary password will be sent to you.' };

    // Profile / settings
    if(/profile|setting|photo|avatar|dark.mode/.test(m))
      return { text: '⚙️ Head to <b>Settings</b> in the sidebar to update your name, email, profile photo, change your password, or toggle dark mode.' };

    // Admin
    if(/admin|approve|reject|manage/.test(m))
      return { text: '🛡️ Admin functions (approve/reject bookings, manage reports & feedback) are accessible only to admin accounts via the Admin Dashboard.' };

    // Contact
    if(/contact|email|phone|address|support/.test(m))
      return { text: '📞 You can reach us at:<br>📧 campushub@ucy.edu.my<br>📱 +60 12-345 6789<br>🏢 Block A, Level 3, University of Cyberjaya<br>Or visit the <b>Contact Us</b> page for a message form.' };

    // Notifications
    if(/notif|alert|remind/.test(m))
      return { text: '🔔 Notifications about your booking approvals/rejections will appear in the <b>Notifications</b> section (coming soon!).' };

    // Help / what can you do
    if(/help|what.can|option|menu/.test(m))
      return { text: 'I can help you with:',
               chips: ['Book a room','My bookings','Report an issue','Feedback','Settings','Contact support'] };

    // Thanks
    if(/thank|thanks|thx|cheers/.test(m))
      return { text: 'You\'re welcome! 😊 Is there anything else I can help you with?',
               chips: ['Book a room','My bookings','Contact support'] };

    // Bye
    if(/bye|goodbye|see.you|later/.test(m))
      return { text: 'Goodbye! Have a great day! 👋' };

    // Fallback
    return { text: 'I\'m not sure about that. Try asking me about bookings, room availability, reporting issues, or contact info. You can also visit the <b>Contact Us</b> page for direct support.' };
  }

  function handleReply(text){
    $('chat-typing').style.display = 'block';
    $('chat-messages').scrollTop = 99999;
    setTimeout(() => {
      $('chat-typing').style.display = 'none';
      const r = getBotReply(text);
      addMsg(r.text, 'bot', r.chips || []);
    }, 800);
  }

  /* ---- public functions ---- */
  window.toggleChat = function(){
    const box = $('chatbot-box');
    box.classList.toggle('open');
    if(box.classList.contains('open') && $('chat-messages').children.length === 0){
      // Welcome message
      setTimeout(() => addMsg(
        'Hi there! 👋 I\'m your <b>Campus Hub Assistant</b>. How can I help you today?',
        'bot',
        ['Book a room','My bookings','Report an issue','Contact support']
      ), 200);
    }
  };

  window.sendMsg = function(){
    const input = $('chat-input');
    const text  = input.value.trim();
    if(!text) return;
    addMsg(text, 'user');
    input.value = '';
    handleReply(text);
  };

})();
</script>
<!-- ==================== END CHATBOT ==================== -->

/* XZ OS 注册/登录页脚本：滑屏溶解 + 验证码发送 */
(function () {
  'use strict';

  /* ---- 滑屏 Splash 溶解转场（快速版：约 0.45s 停留 + 0.9s 溶解） ---- */
  var splash = document.getElementById('splash');
  if (splash) {
    var dissolve = function () {
      splash.classList.add('dissolving');
      setTimeout(function () { splash.classList.add('hidden'); }, 1500);
    };
    splash.addEventListener('click', dissolve);
    setTimeout(dissolve, 450);
  }

  /* ---- 注册页：发送邮箱验证码 ---- */
  var btn = document.getElementById('send-code-btn');
  if (!btn) { return; }

  var msg = document.getElementById('code-msg');
  btn.addEventListener('click', function () {
    var emailInput = document.getElementById('email');
    var email = (emailInput.value || '').trim();
    if (!email) {
      if (msg) { msg.textContent = '请先填写 QQ 邮箱'; msg.style.color = 'var(--danger)'; }
      emailInput.focus();
      return;
    }
    btn.disabled = true;
    if (msg) { msg.textContent = '正在发送…'; msg.style.color = ''; }

    fetch('register.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        action: 'send_code',
        csrf: (document.getElementById('reg-csrf') || {}).value || '',
        email: email
      }).toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (msg) {
          msg.textContent = data.error || (data.ok ? '发送成功' : '发送失败');
          msg.style.color = data.ok ? '' : 'var(--danger)';
        }
        if (data.ok) {
          var left = parseInt(btn.getAttribute('data-resend') || '60', 10);
          var timer = setInterval(function () {
            btn.textContent = left + 's 后重发';
            if (--left < 0) {
              clearInterval(timer);
              btn.textContent = '获取验证码';
              btn.disabled = false;
            }
          }, 1000);
        } else {
          btn.disabled = false;
        }
      })
      .catch(function () {
        if (msg) { msg.textContent = '网络错误，请稍后再试'; msg.style.color = 'var(--danger)'; }
        btn.disabled = false;
      });
  });
})();

/* XZ OS 聊天：轮询新消息 + 无刷新发送 */
(function () {
  'use strict';

  var box = document.querySelector('[data-chat-poll]');
  if (!box) { return; }

  var pollUrl = box.getAttribute('data-chat-poll');
  var lastId = parseInt(box.getAttribute('data-last-id') || '0', 10);
  var csrf = box.getAttribute('data-csrf') || '';
  var list = document.querySelector('.chat-messages');
  var atBottom = true;

  if (list) {
    list.scrollTop = list.scrollHeight;
    list.addEventListener('scroll', function () {
      atBottom = list.scrollTop + list.clientHeight >= list.scrollHeight - 60;
    });
  }

  function esc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  function render(m) {
    return '<div class="msg' + (m.mine ? ' mine' : '') + '">'
      + '<div class="msg-bubble">' + esc(m.content).replace(/\n/g, '<br>') + '</div>'
      + '<div class="msg-meta">' + esc(m.author ? m.author + ' · ' : '') + esc(m.time) + '</div>'
      + '</div>';
  }

  function append(messages) {
    if (!list || !messages.length) { return; }
    var html = '';
    messages.forEach(function (m) {
      html += render(m);
      if (m.id > lastId) { lastId = m.id; }
    });
    list.insertAdjacentHTML('beforeend', html);
    if (atBottom) { list.scrollTop = list.scrollHeight; }
  }

  function poll() {
    fetch(pollUrl + '&after=' + lastId, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok && data.messages && data.messages.length) {
          append(data.messages);
        }
      })
      .catch(function () { /* 网络波动时静默，下轮再试 */ });
  }

  setInterval(poll, 3000);

  // 发送
  var form = document.querySelector('[data-chat-send]');
  if (form) {
    var input = form.querySelector('textarea');
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var content = (input.value || '').trim();
      if (!content) { return; }
      var btn = form.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; }
      fetch(form.getAttribute('data-chat-send'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-Token': csrf
        },
        body: new URLSearchParams(new FormData(form)).toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.ok && data.message) {
            append([data.message]);
            input.value = '';
          }
          if (btn) { btn.disabled = false; }
          input.focus();
        })
        .catch(function () {
          if (btn) { btn.disabled = false; }
        });
    });
    // Ctrl+Enter 发送
    input.addEventListener('keydown', function (ev) {
      if (ev.ctrlKey && ev.key === 'Enter') {
        form.dispatchEvent(new Event('submit'));
      }
    });
  }
})();

(function () {
  'use strict';

  // ---- 页面进场动画 ----
  var main = document.querySelector('.col-main');
  if (main) { main.classList.add('xz-page-enter'); }

  // ---- 确认弹窗 ----
  var confirmForms = document.querySelectorAll('form[data-confirm]');
  Array.prototype.forEach.call(confirmForms, function (form) {
    form.addEventListener('submit', function (ev) {
      var msg = form.getAttribute('data-confirm') || '确定执行该操作吗？';
      if (!window.confirm(msg)) {
        ev.preventDefault();
      }
    });
  });

  // ---- 编辑页未保存提醒 ----
  var editor = document.querySelector('form[data-warn-unsaved]');
  if (editor) {
    var dirty = false;
    editor.addEventListener('input', function () { dirty = true; });
    editor.addEventListener('change', function () { dirty = true; });
    editor.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (ev) {
      if (!dirty) { return; }
      ev.preventDefault();
      ev.returnValue = '';
    });
  }

  // ---- 按钮涟漪（照搬 fomalhaut ripple-out） ----
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('.btn, .glass-btn, .feed-act, .pagination a, .cat-filter a, .feed-tabs a');
    if (!btn) { return; }
    btn.classList.add('xz-ripple-host');
    var rect = btn.getBoundingClientRect();
    var size = Math.max(rect.width, rect.height);
    var span = document.createElement('span');
    span.className = 'ripple';
    span.style.width = span.style.height = size + 'px';
    span.style.left = (ev.clientX - rect.left - size / 2) + 'px';
    span.style.top = (ev.clientY - rect.top - size / 2) + 'px';
    btn.appendChild(span);
    setTimeout(function () { if (span.parentNode) { span.parentNode.removeChild(span); } }, 600);
  });

  // ---- 站内链接：不阻止默认跳转（点了立即响应），新页面有进场动画 ----
  document.addEventListener('click', function (ev) {
    if (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) { return; }
    if (!ev.target.closest) { return; }
    var a = ev.target.closest('a');
    if (!a || a.target === '_blank' || a.hasAttribute('download')) { return; }
    if (a.hasAttribute('data-modal-open')) { return; }
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') { return; }
    if (href.indexOf('://') !== -1 && href.indexOf(location.host) === -1) { return; } // 外链
    document.body.classList.add('xz-leaving');
  });

  // ---- 模态框开关 ----
  var closeModal = function (modal) {
    if (!modal) { return; }
    modal.classList.remove('open');
    document.body.style.overflow = '';
  };
  document.addEventListener('click', function (ev) {
    var opener = ev.target.closest('[data-modal-open]');
    if (opener) {
      ev.preventDefault();
      var id = opener.getAttribute('data-modal-open');
      var modal = document.getElementById(id);
      if (modal) {
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
      }
      return;
    }
    var closer = ev.target.closest('.xz-modal-close');
    if (closer) { closeModal(closer.closest('.xz-modal')); return; }
    if (ev.target.classList.contains('xz-modal-backdrop')) { closeModal(ev.target.closest('.xz-modal')); return; }
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') {
      var open = document.querySelector('.xz-modal.open');
      if (open) { closeModal(open); }
    }
  });

  // ---- 模态框内 tab 切换 ----
  document.addEventListener('click', function (ev) {
    var tabBtn = ev.target.closest('.modal-tabs [data-pane]');
    if (!tabBtn) { return; }
    var panel = tabBtn.closest('.xz-modal-panel');
    var pane = tabBtn.getAttribute('data-pane');
    var btns = panel.querySelectorAll('.modal-tabs [data-pane]');
    var panes = panel.querySelectorAll('.modal-pane');
    Array.prototype.forEach.call(btns, function (b) { b.classList.toggle('active', b === tabBtn); });
    Array.prototype.forEach.call(panes, function (p) { p.classList.toggle('active', p.getAttribute('data-pane-content') === pane); });
  });

  // ---- 模态框表单 AJAX 提交 ----
  var modalForms = document.querySelectorAll('[data-modal-form]');
  Array.prototype.forEach.call(modalForms, function (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var msg = form.querySelector('.modal-msg');
      var btn = form.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; }
      fetch(form.getAttribute('action'), {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: new FormData(form)
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.ok) {
            location.reload();
          } else {
            if (msg) {
              msg.style.display = 'block';
              msg.className = 'modal-msg form-error';
              msg.textContent = (data && data.message) || '操作失败';
            }
            if (btn) { btn.disabled = false; }
          }
        })
        .catch(function () {
          if (msg) { msg.style.display = 'block'; msg.className = 'modal-msg form-error'; msg.textContent = '网络错误，请稍后再试'; }
          if (btn) { btn.disabled = false; }
        });
    });
  });

  // ---- 动态点赞 ----
  var likeBtns = document.querySelectorAll('.like-btn');
  Array.prototype.forEach.call(likeBtns, function (btn) {
    btn.addEventListener('click', function () {
      var postId = btn.getAttribute('data-post');
      var csrf = btn.getAttribute('data-csrf');
      fetch('api/like.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-Token': csrf
        },
        body: new URLSearchParams({ post_id: postId, csrf: csrf }).toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data || !data.ok) { return; }
          var countEl = btn.querySelector('.like-count');
          if (countEl) { countEl.textContent = data.count; }
          btn.classList.toggle('liked', data.liked === 1);
        })
        .catch(function () { /* 静默 */ });
    });
  });

  // ---- 文章收藏（无刷新） ----
  var favBtns = document.querySelectorAll('.fav-btn');
  Array.prototype.forEach.call(favBtns, function (btn) {
    btn.addEventListener('click', function () {
      var postId = btn.getAttribute('data-post');
      var csrf = btn.getAttribute('data-csrf');
      fetch('api/favorite.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-Token': csrf
        },
        body: new URLSearchParams({ post_id: postId, csrf: csrf }).toString()
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data || !data.ok) { return; }
          var countEl = btn.querySelector('.fav-count');
          if (countEl) { countEl.textContent = data.count; }
          btn.classList.toggle('favorited', data.favorited === 1);
        })
        .catch(function () { /* 静默 */ });
    });
  });

  // ---- 文章卡片整体可点（标题/作者本身是真链接，点其余空白也能进） ----
  document.addEventListener('click', function (ev) {
    if (ev.button !== 0) { return; }               // 只响应左键
    if (!ev.target.closest) { return; }
    var item = ev.target.closest('.post-item[data-href]');
    if (!item) { return; }
    if (ev.target.closest('a')) { return; }        // 卡内真实链接走浏览器默认行为
    var href = item.getAttribute('data-href');
    if (href) { window.location.href = href; }
  });

  // ---- 字数统计 ----
  var postTextarea = document.querySelector('.post-box textarea');
  if (postTextarea) {
    var counter = document.querySelector('.char-count');
    var update = function () {
      if (counter) {
        counter.textContent = postTextarea.value.length + '/' + postTextarea.getAttribute('maxlength');
      }
    };
    postTextarea.addEventListener('input', update);
    update();
  }

  // ---- 滚动渐入动画 ----
  var revealTargets = document.querySelectorAll('.feed .feed-item, .post-list .post-item, .group-grid .group-card, .link-grid .link-card, .user-grid .user-chip');
  if (revealTargets.length && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.06, rootMargin: '0px 0px -20px 0px' });
    Array.prototype.forEach.call(revealTargets, function (el) {
      el.classList.add('xz-reveal');
      io.observe(el);
    });
  }

  // ---- 文件选择：显示文件名 + 本地预览 ----
  document.addEventListener('change', function (ev) {
    var input = ev.target;
    if (!input.matches || !input.matches('input[type=file][data-file-name]')) { return; }
    var nameEl = document.getElementById(input.getAttribute('data-file-name'));
    var previewEl = document.getElementById(input.getAttribute('data-file-preview'));
    if (input.files && input.files[0]) {
      var f = input.files[0];
      if (nameEl) { nameEl.textContent = f.name; }
      if (previewEl && f.type.indexOf('image/') === 0) {
        var reader = new FileReader();
        reader.onload = function (e) { previewEl.src = e.target.result; previewEl.style.display = 'block'; };
        reader.readAsDataURL(f);
      }
    } else {
      if (nameEl) { nameEl.textContent = '未选择文件'; }
      if (previewEl) { previewEl.style.display = 'none'; }
    }
  });

  // ---- 返回顶部 ----
  var backTop = document.getElementById('back-top');
  if (backTop) {
    var toggleBackTop = function () {
      var show = window.scrollY > 400;
      backTop.style.opacity = show ? '1' : '0';
      backTop.style.pointerEvents = show ? 'auto' : 'none';
      backTop.style.transform = show ? 'translateY(0)' : 'translateY(10px)';
    };
    window.addEventListener('scroll', toggleBackTop, { passive: true });
    toggleBackTop();
    backTop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }
})();

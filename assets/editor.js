/* 古腾堡式编辑器：工具栏 + contenteditable */
(function () {
  'use strict';
  var editor = document.getElementById('editor');
  var content = document.getElementById('content');
  var toolbar = document.querySelector('.editor-toolbar');
  if (!editor || !content || !toolbar) { return; }

  toolbar.addEventListener('mousedown', function (e) {
    var btn = e.target.closest('button[data-cmd], button[data-block]');
    if (!btn) { return; }
    e.preventDefault(); // 保持编辑区焦点
    var cmd = btn.getAttribute('data-cmd');
    var block = btn.getAttribute('data-block');
    if (cmd === 'createLink') {
      var url = prompt('输入链接地址', 'https://');
      if (url) { document.execCommand('createLink', false, url); }
    } else if (cmd === 'insertImage') {
      var img = prompt('输入图片地址', 'https://');
      if (img) { document.execCommand('insertImage', false, img); }
    } else if (cmd) {
      document.execCommand(cmd, false, null);
    } else if (block) {
      document.execCommand('formatBlock', false, '<' + block + '>');
    }
    editor.focus();
  });

  // placeholder 用 JS 控制（contenteditable 空时浏览器可能插入 <br>，CSS :empty 会失效）
  var updatePlaceholder = function () {
    var empty = editor.textContent.trim() === '' && !editor.querySelector('img, hr, li, table');
    editor.classList.toggle('is-empty', empty);
  };
  editor.addEventListener('input', updatePlaceholder);
  editor.addEventListener('focus', updatePlaceholder);
  editor.addEventListener('blur', updatePlaceholder);
  updatePlaceholder();

  // 提交时把 HTML 同步到隐藏 textarea
  var form = editor.closest('form');
  if (form) {
    form.addEventListener('submit', function () {
      content.value = editor.innerHTML;
    });
  }

  // 粘贴时清洗成纯文本，避免带入乱格式
  editor.addEventListener('paste', function (e) {
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, text);
  });
})();

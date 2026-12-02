<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$me = require_login();
$pageTitle = '写文章';
$error = '';

$boards = boards_list();
$postable = array_values(array_filter($boards, fn($b) => board_postable($b, $me)));
$isAdmin = is_admin($me);

if (!$postable) {
    include __DIR__ . '/inc/head.php';
    echo '<div class="empty"><p>当前用户组没有可发文板块。' . ($isAdmin ? '' : '请联系站长调整板块权限。') . '</p><p style="margin-top:14px"><a class="back" href="blog.php">← 返回文章列表</a></p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

$title = '';
$content = '';
$boardId = (int) ($_GET['board'] ?? 0);
if (!in_array($boardId, array_map(fn($b) => (int) $b['id'], $postable), true)) {
    $boardId = (int) $postable[0]['id'];
    // 默认选中「随笔」板块
    foreach ($postable as $b) {
        if (str_contains((string) $b['name'], '随笔')) {
            $boardId = (int) $b['id'];
            break;
        }
    }
}
$status = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = (string) ($_POST['content'] ?? '');
        $boardId = (int) ($_POST['board_id'] ?? 0);
        $status = $isAdmin ? (((int) ($_POST['status'] ?? 1)) === 0 ? 0 : 1) : 1;

        $validBoard = null;
        foreach ($boards as $b) {
            if ((int) $b['id'] === $boardId) { $validBoard = $b; }
        }

        if ($title === '' || trim(strip_tags($content)) === '') {
            $error = '标题和正文不能为空。';
        } elseif (mb_strlen($title) > 200) {
            $error = '标题过长（最多 200 字）。';
        } elseif (!$validBoard || !board_postable($validBoard, $me)) {
            $error = '没有该板块的发帖权限。';
        } else {
            $uid = (int) $me['id'];
            $stmt = db()->prepare('INSERT INTO `blog_posts` (title, content, status, board_id, user_id) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssiii', $title, $content, $status, $boardId, $uid);
            $stmt->execute();
            $newId = (int) $stmt->insert_id;
            $stmt->close();
            task_progress_inc((int) $me['id'], 'post');
            $_SESSION['flash'] = $status === 1 ? '文章已发布。' : '草稿已保存。';
            header('Location: ' . ($status === 1 ? 'post.php?id=' . $newId : 'write.php'));
            exit;
        }
    }
}

include __DIR__ . '/inc/head.php';
?>
<link rel="stylesheet" href="assets/editor.css">
<div class="list-head">
  <h1 class="page-title" style="margin-bottom:0">写文章</h1>
  <a class="btn" href="blog.php">返回文章列表</a>
</div>

<form class="card form-card wide" method="post" action="write.php" data-warn-unsaved>
  <?php if ($error !== ''): ?>
    <p class="form-error"><?= e($error) ?></p>
  <?php endif; ?>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <label for="title">标题</label>
  <input type="text" id="title" name="title" required maxlength="200" value="<?= e($title) ?>" placeholder="文章标题">

  <div class="form-row">
    <div>
      <label for="board_id">板块</label>
      <select id="board_id" name="board_id">
        <?php foreach ($postable as $b): ?>
          <option value="<?= (int) $b['id'] ?>"<?= $boardId === (int) $b['id'] ? ' selected' : '' ?>>
            <?= !empty($b['icon']) ? e((string) $b['icon']) . ' ' : '' ?><?= e((string) $b['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <?php if ($isAdmin): ?>
        <label for="status">发布状态</label>
        <select id="status" name="status">
          <option value="1" selected>发布</option>
          <option value="0">草稿（前台不显示）</option>
        </select>
      <?php endif; ?>
    </div>
  </div>

  <label>正文</label>
  <style>
    .xz-editor { border: 1px solid #e4e7ec; border-radius: 12px; overflow: hidden; background: #fff; }
    .editor-toolbar { position: static !important; display: flex; flex-wrap: wrap; gap: 1px; padding: 6px; border-bottom: 1px solid #e4e7ec; background: #fafafa; }
    .editor-toolbar button { min-width: 28px; height: 28px; padding: 0 6px; border: 0; border-radius: 6px; background: none; color: #6b7280; cursor: pointer; font-size: 12px; font-family: inherit; }
    .editor-toolbar button:hover { background: #eceef2; color: #4f6ef7; }
    .editor-toolbar button.active { background: #4f6ef7; color: #fff; box-shadow: 0 2px 8px rgba(79,110,247,.35); }
    .editor-toolbar button.active:hover { background: #3f5ef0; color: #fff; }
    .editor-toolbar button[data-block] { font-size: 12px; font-weight: 700; }
    .et-sep { width: 1px; height: 20px; background: #e4e7ec; margin: 6px 5px; }
    .editor-area { display: block; min-height: 320px; padding: 16px 18px; outline: none; font-size: 16px; line-height: 1.8; color: #191d27; background: #fff; position: relative; }
    .editor-area.is-empty::before { content: attr(data-placeholder); color: #9ca3af; pointer-events: none; position: absolute; }
    .editor-area h2 { font-size: 22px; margin: 14px 0 8px; }
    .editor-area h3 { font-size: 18px; margin: 12px 0 6px; }
    .editor-area p, .editor-area div { margin: 0 0 12px; }
    .editor-area ul, .editor-area ol { padding-left: 24px; margin: 0 0 12px; }
    .editor-area blockquote { border-left: 3px solid #4f6ef7; padding: 2px 14px; margin: 0 0 12px; color: #6b7280; background: rgba(79,110,247,.05); border-radius: 0 8px 8px 0; }
    .editor-area pre { background: #1e2230; color: #e5e9f5; padding: 12px 14px; border-radius: 8px; margin: 0 0 12px; font-family: monospace; font-size: 14px; white-space: pre-wrap; }
    .editor-area img { max-width: 100%; border-radius: 8px; }
    .editor-area hr { border: 0; border-top: 1px solid #e4e7ec; margin: 16px 0; }
    .editor-area a { color: #4f6ef7; text-decoration: underline; }
  </style>
  <div class="xz-editor">
    <div class="editor-toolbar">
      <button type="button" data-cmd="bold" title="加粗"><i class="fa-solid fa-bold"></i></button>
      <button type="button" data-cmd="italic" title="斜体"><i class="fa-solid fa-italic"></i></button>
      <button type="button" data-cmd="underline" title="下划线"><i class="fa-solid fa-underline"></i></button>
      <button type="button" data-cmd="strikeThrough" title="删除线"><i class="fa-solid fa-strikethrough"></i></button>
      <span class="et-sep"></span>
      <button type="button" data-block="h2">H2</button>
      <button type="button" data-block="h3">H3</button>
      <button type="button" data-block="p">正文</button>
      <span class="et-sep"></span>
      <button type="button" data-cmd="insertUnorderedList" title="无序列表"><i class="fa-solid fa-list-ul"></i></button>
      <button type="button" data-cmd="insertOrderedList" title="有序列表"><i class="fa-solid fa-list-ol"></i></button>
      <button type="button" data-block="blockquote" title="引用"><i class="fa-solid fa-quote-left"></i></button>
      <button type="button" data-block="pre" title="代码块"><i class="fa-solid fa-code"></i></button>
      <span class="et-sep"></span>
      <button type="button" data-cmd="createLink" title="链接"><i class="fa-solid fa-link"></i></button>
      <button type="button" data-cmd="insertImage" title="图片"><i class="fa-solid fa-image"></i></button>
      <button type="button" data-cmd="insertHorizontalRule" title="分割线"><i class="fa-solid fa-minus"></i></button>
      <span class="et-sep"></span>
      <button type="button" data-cmd="undo" title="撤销"><i class="fa-solid fa-rotate-left"></i></button>
      <button type="button" data-cmd="redo" title="重做"><i class="fa-solid fa-rotate-right"></i></button>
    </div>
    <div class="editor-area" id="editor" contenteditable="true" data-placeholder="在这里开始写作…"></div>
    <textarea id="content" name="content" hidden></textarea>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">发布文章</button>
    <a class="btn" href="blog.php">取消</a>
  </div>
</form>

<script>
(function () {
  'use strict';
  var editor = document.getElementById('editor');
  var content = document.getElementById('content');
  var toolbar = document.querySelector('.editor-toolbar');
  if (!editor || !content || !toolbar) { return; }
  toolbar.addEventListener('mousedown', function (e) {
    var btn = e.target.closest('button[data-cmd], button[data-block]');
    if (!btn) { return; }
    e.preventDefault();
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
  var updatePlaceholder = function () {
    var empty = editor.textContent.trim() === '' && !editor.querySelector('img, hr, li, table');
    editor.classList.toggle('is-empty', empty);
  };
  editor.addEventListener('input', updatePlaceholder);
  editor.addEventListener('focus', updatePlaceholder);
  editor.addEventListener('blur', updatePlaceholder);
  updatePlaceholder();
  // 工具栏按钮激活状态（光标所在格式高亮）
  var syncState = function () {
    Array.prototype.forEach.call(toolbar.querySelectorAll('button[data-cmd]'), function (btn) {
      var cmd = btn.getAttribute('data-cmd');
      if (['bold', 'italic', 'underline', 'strikeThrough', 'insertUnorderedList', 'insertOrderedList'].indexOf(cmd) === -1) { return; }
      var on = false;
      try { on = document.queryCommandState(cmd); } catch (e) { on = false; }
      btn.classList.toggle('active', !!on);
    });
    var block = '';
    try { block = String(document.queryCommandValue('formatBlock') || '').toLowerCase(); } catch (e) { block = ''; }
    Array.prototype.forEach.call(toolbar.querySelectorAll('button[data-block]'), function (btn) {
      btn.classList.toggle('active', block === btn.getAttribute('data-block'));
    });
  };
  editor.addEventListener('keyup', syncState);
  editor.addEventListener('mouseup', syncState);
  editor.addEventListener('focus', syncState);
  toolbar.addEventListener('mousedown', function () { setTimeout(syncState, 0); });
  document.addEventListener('selectionchange', function () {
    if (document.activeElement === editor) { syncState(); }
  });
  syncState();

  var form = editor.closest('form');
  if (form) {
    form.addEventListener('submit', function () { content.value = editor.innerHTML; });
  }
  editor.addEventListener('paste', function (e) {
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, text);
  });
})();
</script>
<?php include __DIR__ . '/inc/foot.php'; ?>

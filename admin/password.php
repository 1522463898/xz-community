<?php
declare(strict_types=1);
require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/db.php';
require __DIR__ . '/../inc/functions.php';

$adminUser = require_admin();
$adminTitle = '修改密码';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if ($old === '' || $new === '' || $confirm === '') {
            $error = '请填写完整。';
        } elseif (mb_strlen($new) < 8) {
            $error = '新密码长度至少 8 位。';
        } elseif ($new !== $confirm) {
            $error = '两次输入的新密码不一致。';
        } else {
            $stmt = db()->prepare('SELECT password FROM `users` WHERE id = ? LIMIT 1');
            $id = (int) $adminUser['id'];
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row || !password_verify($old, $row['password'])) {
                $error = '原密码不正确。';
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $up = db()->prepare('UPDATE `users` SET password = ? WHERE id = ?');
                $up->bind_param('si', $hash, $id);
                $up->execute();
                $up->close();
                $_SESSION['flash'] = '密码已修改，请牢记新密码。';
                header('Location: index.php');
                exit;
            }
        }
    }
}

include __DIR__ . '/_head.php';
?>

<div class="admin-head">
  <h1>修改密码</h1>
  <div class="actions">
    <a class="btn" href="index.php">返回列表</a>
  </div>
</div>

<form class="form-card" method="post" action="password.php">
  <?php if ($error !== ''): ?>
    <p class="form-error"><?= e($error) ?></p>
  <?php endif; ?>
  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

  <label for="old_password">原密码</label>
  <input type="password" id="old_password" name="old_password" required autocomplete="current-password">

  <label for="new_password">新密码（至少 8 位）</label>
  <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">

  <label for="confirm_password">确认新密码</label>
  <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">保存修改</button>
  </div>
</form>

<?php include __DIR__ . '/_foot.php'; ?>

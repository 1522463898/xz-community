<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';
$next = preg_replace('/[^a-zA-Z0-9_\-\/\.\?=&]/', '', (string) ($_GET['next'] ?? 'index.php'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $account = trim((string) ($_POST['account'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($account === '' || $password === '') {
            $error = '请输入账号和密码。';
        } else {
            $stmt = db()->prepare('SELECT * FROM `users` WHERE username = ? OR email = ? LIMIT 1');
            $stmt->bind_param('ss', $account, $account);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$user || !password_verify($password, $user['password'])) {
                $error = '账号或密码不正确。';
                usleep(500000);
            } elseif ((int) $user['gid'] === GID_BANNED) {
                $error = '账号已被封禁，请联系站长。';
            } else {
                session_regenerate_id(true);
                $_SESSION['uid'] = (int) $user['id'];
                $now = date('Y-m-d H:i:s');
                $up = db()->prepare('UPDATE `users` SET last_login_at = ? WHERE id = ?');
                $uid = (int) $user['id'];
                $up->bind_param('si', $now, $uid);
                $up->execute();
                $up->close();
                task_progress_inc($uid, 'login');
                header('Location: ' . ($next !== '' ? $next : 'index.php'));
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>登录 - <?= e(SITE_NAME) ?></title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="stylesheet" href="assets/vendor/font-awesome/css/all.min.css">
<link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<div class="auth-bg"><div class="auth-grid"></div></div>

<div id="splash">
  <div class="splash-inner">
    <img class="splash-logo" src="assets/logo.png" alt="<?= e(SITE_NAME) ?>">
    <div class="splash-name"><?= e(SITE_NAME) ?></div>
    <div class="splash-rule"></div>
    <div class="splash-slogan"><?= e(SITE_DESC) ?></div>
  </div>
  <div class="splash-tip">点击任意处进入</div>
</div>

<main class="auth-main">
  <section class="auth-card stagger-in">
    <div class="auth-brand">
      <img src="assets/logo.png" alt="<?= e(SITE_NAME) ?>">
      <span><?= e(SITE_NAME) ?></span>
    </div>
    <h1 class="auth-title">登录</h1>
    <p class="auth-sub">登录后可发布动态、关注好友、私聊群聊</p>

    <?php if ($error !== ''): ?>
      <p class="auth-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php?next=<?= e($next) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label for="account">用户名 / 邮箱</label>
      <input type="text" id="account" name="account" required autofocus autocomplete="username" placeholder="输入用户名或 QQ 邮箱">
      <label for="password">密码</label>
      <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="输入密码">
      <div class="auth-actions">
        <button class="glass-btn glass-btn-primary" type="submit"><i class="fa-solid fa-right-to-bracket"></i>登录</button>
        <a class="glass-btn" href="index.php"><i class="fa-solid fa-house"></i>返回社区</a>
      </div>
    </form>
    <p class="auth-foot">还没有账号？<a href="register.php">立即注册</a>（仅支持 QQ 邮箱）</p>
  </section>
</main>

<script src="assets/auth.js" defer></script>
</body>
</html>

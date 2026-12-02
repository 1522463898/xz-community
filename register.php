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
$username = '';
$email = '';

// 发送验证码（AJAX）
if (($_POST['action'] ?? '') === 'send_code') {
    header('Content-Type: application/json; charset=utf-8');
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        exit(json_encode(['ok' => false, 'error' => '表单已过期，请刷新页面'], JSON_UNESCAPED_UNICODE));
    }
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!valid_register_email($email)) {
        exit(json_encode(['ok' => false, 'error' => '仅支持 QQ 邮箱注册（如 123456@qq.com）'], JSON_UNESCAPED_UNICODE));
    }
    $exists = db()->prepare('SELECT 1 FROM `users` WHERE email = ? LIMIT 1');
    $exists->bind_param('s', $email);
    $exists->execute();
    $taken = (bool) $exists->get_result()->fetch_assoc();
    $exists->close();
    if ($taken) {
        exit(json_encode(['ok' => false, 'error' => '该邮箱已注册，请直接登录'], JSON_UNESCAPED_UNICODE));
    }
    // 重发间隔
    $recent = db()->query(
        "SELECT id FROM `email_codes` WHERE email = '" . db()->real_escape_string($email) . "'
         AND purpose = 'register' AND created_at > (NOW() - INTERVAL " . CODE_RESEND_SECONDS . " SECOND) LIMIT 1"
    );
    if ($recent && $recent->fetch_assoc()) {
        exit(json_encode(['ok' => false, 'error' => '发送太频繁，请 ' . CODE_RESEND_SECONDS . ' 秒后再试'], JSON_UNESCAPED_UNICODE));
    }
    $code = (string) random_int(100000, 999999);
    $expires = date('Y-m-d H:i:s', time() + CODE_EXPIRE_MINUTES * 60);
    $stmt = db()->prepare("INSERT INTO `email_codes` (email, code, purpose, expires_at) VALUES (?, ?, 'register', ?)");
    $stmt->bind_param('sss', $email, $code, $expires);
    $stmt->execute();
    $stmt->close();

    $result = send_verify_code_email($email, $code);
    if (!$result['ok']) {
        exit(json_encode(['ok' => false, 'error' => '验证码发送失败：' . $result['error']], JSON_UNESCAPED_UNICODE));
    }
    exit(json_encode(['ok' => true, 'error' => '验证码已发送到 ' . $email . '，' . CODE_EXPIRE_MINUTES . ' 分钟内有效'], JSON_UNESCAPED_UNICODE));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $error = '表单已过期，请重新提交。';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $code = trim((string) ($_POST['code'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm'] ?? '');

        if (!valid_username($username)) {
            $error = '用户名 2-20 位，仅限中英文、数字、下划线。';
        } elseif (!valid_register_email($email)) {
            $error = '仅支持 QQ 邮箱注册（如 123456@qq.com）。';
        } elseif (mb_strlen($password) < 8) {
            $error = '密码至少 8 位。';
        } elseif ($password !== $confirm) {
            $error = '两次输入的密码不一致。';
        } else {
            // 校验验证码
            $stmt = db()->prepare(
                "SELECT id, code, tries FROM `email_codes`
                 WHERE email = ? AND purpose = 'register' AND used = 0 AND expires_at > NOW()
                 ORDER BY id DESC LIMIT 1"
            );
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) {
                $error = '验证码不存在或已过期，请重新获取。';
            } elseif ((int) $row['tries'] >= 5) {
                $error = '验证码错误次数过多，请重新获取。';
            } elseif (!hash_equals((string) $row['code'], $code)) {
                $up = db()->prepare('UPDATE `email_codes` SET tries = tries + 1 WHERE id = ?');
                $cid = (int) $row['id'];
                $up->bind_param('i', $cid);
                $up->execute();
                $up->close();
                $error = '验证码不正确。';
            } else {
                // 占用检查
                $dup = db()->prepare('SELECT 1 FROM `users` WHERE username = ? OR email = ? LIMIT 1');
                $dup->bind_param('ss', $username, $email);
                $dup->execute();
                $taken = (bool) $dup->get_result()->fetch_assoc();
                $dup->close();
                if ($taken) {
                    $error = '用户名或邮箱已被使用。';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $ins = db()->prepare(
                        "INSERT INTO `users` (username, email, password, gid, credits, title_id, title_auto)
                         VALUES (?, ?, ?, 101, ?, 1, 1)"
                    );
                    $bonus = CREDITS_REGISTER;
                    $ins->bind_param('sssi', $username, $email, $hash, $bonus);
                    $ins->execute();
                    $newId = (int) $ins->insert_id;
                    $ins->close();
                    $mark = db()->prepare('UPDATE `email_codes` SET used = 1 WHERE id = ?');
                    $cid = (int) $row['id'];
                    $mark->bind_param('i', $cid);
                    $mark->execute();
                    $mark->close();
                    session_regenerate_id(true);
                    $_SESSION['uid'] = $newId;
                    header('Location: index.php');
                    exit;
                }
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
<title>注册 - <?= e(SITE_NAME) ?></title>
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
    <h1 class="auth-title">注册</h1>
    <p class="auth-sub">本站仅支持 QQ 邮箱注册，需接收邮箱验证码</p>

    <?php if ($error !== ''): ?>
      <p class="auth-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
      <input type="hidden" name="csrf" id="reg-csrf" value="<?= e(csrf_token()) ?>">
      <label for="username">用户名</label>
      <input type="text" id="username" name="username" required minlength="2" maxlength="20" value="<?= e($username) ?>" placeholder="2-20 位中英文、数字、下划线">
      <label for="email">QQ 邮箱</label>
      <div class="input-with-btn">
        <input type="email" id="email" name="email" required value="<?= e($email) ?>" placeholder="123456@qq.com">
        <button class="glass-btn glass-btn-sm" type="button" id="send-code-btn" data-resend="<?= CODE_RESEND_SECONDS ?>"><i class="fa-solid fa-paper-plane"></i>获取验证码</button>
      </div>
      <p class="auth-tip" id="code-msg">验证码将发送到该邮箱，<?= CODE_EXPIRE_MINUTES ?> 分钟内有效</p>
      <label for="code">邮箱验证码</label>
      <input type="text" id="code" name="code" required maxlength="6" placeholder="6 位数字验证码">
      <label for="password">密码</label>
      <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="至少 8 位">
      <label for="confirm">确认密码</label>
      <input type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password" placeholder="再输入一次密码">
      <div class="auth-actions">
        <button class="glass-btn glass-btn-primary" type="submit"><i class="fa-solid fa-user-plus"></i>注册并登录</button>
      </div>
    </form>
    <p class="auth-foot">已有账号？<a href="login.php">直接登录</a></p>
  </section>
</main>

<script src="assets/auth.js" defer></script>
</body>
</html>

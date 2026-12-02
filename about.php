<?php
declare(strict_types=1);
require __DIR__ . '/inc/config.php';
require __DIR__ . '/inc/db.php';
require __DIR__ . '/inc/smtp.php';
require __DIR__ . '/inc/functions.php';

$pageTitle = '关于';
include __DIR__ . '/inc/head.php';
?>

<article class="card post">
  <h1>关于</h1>
  <div class="post-meta">ABOUT</div>
  <div class="post-content">
    <p><b><?= e(SITE_NAME) ?></b> 是一个个人社区小站：既有站长撰写的文章，也支持注册用户发布动态、关注好友、点赞评论、私聊与群聊。</p>
    <p>站点仅支持 <b>QQ 邮箱</b> 注册（需邮箱验证码），注册即赠 <?= CREDITS_REGISTER ?> 积分；积分随发动态、评论、被赞增长，用户组与等级会随积分自动提升。</p>
    <p>博客文章由站长本人在后台发布，前台不开放游客发文。</p>
  </div>
  <div class="about-qq">
    <span class="qq-label">站长 QQ</span>
    <span class="qq-number"><?= e(ADMIN_QQ) ?></span>
    <a class="btn" href="<?= e(QQ_LINK) ?>" target="_blank" rel="noopener">发起 QQ 聊天</a>
  </div>
</article>

<?php include __DIR__ . '/inc/foot.php'; ?>

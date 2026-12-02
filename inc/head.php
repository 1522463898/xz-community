<?php
/** 全站页面骨架（白色清新三栏）；引入前需定义 $pageTitle */ ?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= isset($pageTitle) && $pageTitle !== '' ? e($pageTitle) . ' - ' : '' ?><?= e(SITE_NAME) ?></title>
<meta name="description" content="<?= e(SITE_DESC) ?>">
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
<link rel="stylesheet" href="assets/vendor/fonts/fonts.css">
<link rel="stylesheet" href="assets/vendor/font-awesome/css/all.min.css">
<script src="assets/vendor/tailwind.js"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      fontFamily: { sans: ['Quicksand','PingFang SC','Hiragino Sans GB','Noto Serif SC','Microsoft YaHei','-apple-system','BlinkMacSystemFont','Segoe UI','sans-serif'] },
    }
  }
}
</script>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="min-h-screen antialiased">

<!-- 顶部导航（白色毛玻璃） -->
<header class="fixed top-0 inset-x-0 z-50 border-b border-black/[0.06] bg-white/70 backdrop-blur-xl">
  <div class="mx-auto max-w-[1720px] px-4 lg:px-6 h-16 flex items-center justify-between gap-4">
    <a class="flex items-center gap-3 group" href="index.php">
      <img class="w-9 h-9 logo-glow group-hover:scale-110 transition-transform duration-300" src="assets/logo.png" alt="<?= e(SITE_NAME) ?>">
      <span class="text-lg font-bold tracking-widest"><?= e(SITE_NAME) ?></span>
    </a>
    <div class="flex items-center gap-2 text-sm">
      <?php $__me = current_user(); ?>
      <?php if ($__me): ?>
        <a class="flex items-center gap-2 px-3 py-1.5 rounded-full border border-black/10 hover:border-[#4f6ef7]/40 hover:bg-[#4f6ef7]/5 transition-all duration-300" href="user.php?id=<?= (int) $__me['id'] ?>">
          <?= avatar_html($__me, 'avatar-xs') ?>
          <span><?= e((string) $__me['username']) ?></span>
          <?= verified_badge($__me) ?>
        </a>
        <?php $__unread = unread_notify_count((int) $__me['id']); ?>
        <a class="relative px-2.5 py-1.5 rounded-full text-[#6b7280] hover:text-[#4f6ef7] hover:bg-[#4f6ef7]/5 transition-all duration-300" href="notifications.php" title="通知">
          <i class="fa-solid fa-bell"></i>
          <?php if ($__unread > 0): ?><span class="xz-bell-dot"><?= $__unread ?></span><?php endif; ?>
        </a>
        <?php if (is_admin($__me)): ?>
          <a class="px-3 py-1.5 rounded-full border border-[#e5484d]/40 text-[#e5484d] hover:bg-[#e5484d]/10 transition-all duration-300" href="admin/index.php"><i class="fa-solid fa-gauge-high mr-1"></i>后台</a>
        <?php endif; ?>
        <a class="px-3 py-1.5 rounded-full text-[#6b7280] hover:text-[#4f6ef7] transition-colors duration-300" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
      <?php else: ?>
        <a class="px-3 py-1.5 rounded-full text-[#6b7280] hover:text-[#4f6ef7] transition-colors duration-300" href="login.php"><i class="fa-solid fa-right-to-bracket mr-1"></i>登录</a>
        <a class="px-4 py-1.5 rounded-full bg-gradient-to-r from-[#4f6ef7] to-[#8b5cf6] text-white font-semibold hover:opacity-90 transition-all duration-300 hover:shadow-[0_6px_20px_rgba(79,110,247,0.35)]" href="register.php"><i class="fa-solid fa-user-plus mr-1"></i>注册</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- 顶部留白 -->
<div class="h-16"></div>

<?php if (($pageTitle ?? '') === '文章'): ?>
<!-- 首页大横幅 -->
<section class="xz-banner relative overflow-hidden mt-4 mx-auto max-w-[1720px]">
  <div class="xz-banner-bg absolute inset-0"></div>
  <div class="xz-banner-orb xz-orb-a"></div>
  <div class="xz-banner-orb xz-orb-b"></div>
  <div class="xz-banner-grid absolute inset-0"></div>
  <div class="relative z-10 flex flex-col items-center justify-center py-14 md:py-18 px-6 text-center">
    <img class="w-20 h-20 rounded-2xl border border-black/10 shadow-2xl mb-5 xz-float logo-glow" src="assets/logo.png" alt="<?= e(SITE_NAME) ?>">
    <h1 class="text-3xl md:text-5xl font-bold tracking-[0.25em] text-[#191d27] xz-rise" style="animation-delay:.1s"><?= e(SITE_NAME) ?></h1>
    <p class="mt-4 text-sm md:text-base tracking-[0.4em] text-[#6b7280] xz-rise" style="animation-delay:.25s"><?= e(SITE_DESC) ?></p>
    <div class="mt-7 flex gap-3 xz-rise" style="animation-delay:.4s">
      <?php if ($__me): ?>
        <a href="write.php" class="px-6 py-2.5 rounded-full bg-gradient-to-r from-[#4f6ef7] to-[#8b5cf6] text-white text-sm font-semibold shadow-lg hover:-translate-y-0.5 transition-all duration-300"><i class="fa-solid fa-pen-to-square mr-1.5"></i>写文章</a>
      <?php else: ?>
        <a href="register.php" class="px-6 py-2.5 rounded-full bg-gradient-to-r from-[#4f6ef7] to-[#8b5cf6] text-white text-sm font-semibold shadow-lg hover:-translate-y-0.5 transition-all duration-300"><i class="fa-solid fa-bolt mr-1.5"></i>立即加入</a>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 三栏主体 -->
<?php $__isChatPage = in_array($pageTitle ?? '', ['私聊', '群聊'], true); ?>
<main class="mx-auto max-w-[1720px] px-4 lg:px-6 py-6<?= $__isChatPage ? ' xz-chat-page' : '' ?>">
  <div class="grid gap-6 grid-cols-1 lg:grid-cols-[230px_minmax(0,1fr)]<?= $__isChatPage ? '' : ' xl:grid-cols-[230px_minmax(0,1fr)_300px]' ?> items-start">

  <!-- 左侧：导航栏（纯 CSS 竖排） -->
  <aside class="xz-left">
    <nav class="xz-card xz-side-nav">
      <?php
        $__uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $__navItems = [
            ['index.php', 'fa-house', '文章', in_array($pageTitle ?? '', ['文章', '文章不存在', '无权查看'], true) || str_contains($__uri, 'post.php') || str_contains($__uri, 'write.php')],
            ['tasks.php', 'fa-list-check', '任务', ($pageTitle ?? '') === '任务'],
            ['chat.php', 'fa-envelope', '私聊', ($pageTitle ?? '') === '私聊'],
            ['groups.php', 'fa-users', '群聊', ($pageTitle ?? '') === '群聊' || str_contains($__uri, 'group.php')],
            ['links.php', 'fa-link', '友链', ($pageTitle ?? '') === '友链'],
            ['about.php', 'fa-circle-info', '关于', ($pageTitle ?? '') === '关于'],
        ];
      ?>
      <?php foreach ($__navItems as [$href, $icon, $label, $active]): ?>
        <a class="xz-nav-item<?= $active ? ' active' : '' ?>" href="<?= $href ?>">
          <i class="fa-solid <?= $icon ?> xz-nav-ico"></i><span><?= $label ?></span>
        </a>
      <?php endforeach; ?>
      <div class="xz-nav-divider"></div>
      <?php if ($__me): ?>
        <a class="xz-nav-item<?= str_contains($__uri, 'user.php') ? ' active' : '' ?>" href="user.php?id=<?= (int) $__me['id'] ?>"><i class="fa-solid fa-user xz-nav-ico"></i><span>我的主页</span></a>
        <a class="xz-nav-item" href="settings.php" data-modal-open="settings-modal"><i class="fa-solid fa-gear xz-nav-ico"></i><span>个人设置</span></a>
        <?php if (is_admin($__me)): ?>
          <a class="xz-nav-item" href="admin/index.php"><i class="fa-solid fa-screwdriver-wrench xz-nav-ico"></i><span>后台管理</span></a>
        <?php endif; ?>
        <a class="xz-nav-item" href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket xz-nav-ico"></i><span>退出登录</span></a>
      <?php else: ?>
        <a class="xz-nav-item" href="login.php"><i class="fa-solid fa-right-to-bracket xz-nav-ico"></i><span>登录</span></a>
        <a class="xz-nav-item" href="register.php"><i class="fa-solid fa-wand-magic-sparkles xz-nav-ico"></i><span>注册</span></a>
      <?php endif; ?>
    </nav>
  </aside>

  <!-- 中间：主内容 -->
  <div class="min-w-0">

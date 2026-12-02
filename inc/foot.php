<?php /** 页面骨架尾部：右栏个人信息 + 页脚 */ ?>
  </div>

  <!-- 右侧：个人信息 / 站点信息 -->
  <aside class="col-right hidden xl:block xz-sticky space-y-5">
    <?php $__me3 = current_user(); ?>
    <?php if ($__me3): ?>
      <section class="xz-card p-5">
        <div class="flex items-center gap-3.5">
          <?= avatar_html($__me3, 'avatar-lg') ?>
          <div class="min-w-0">
            <a class="font-bold text-[15px] hover:text-[#4f6ef7] transition-colors" href="user.php?id=<?= (int) $__me3['id'] ?>"><?= e((string) $__me3['username']) ?><?= verified_badge($__me3) ?></a>
            <div class="flex flex-wrap gap-1 mt-1.5"><?= level_badge((int) $__me3['credits']) ?><?= group_tag($__me3) ?><?= title_badge($__me3) ?></div>
          </div>
        </div>
        <?php if (!empty($__me3['bio'])): ?><p class="text-xs text-[#6b7280] mt-3 leading-relaxed"><?= e((string) $__me3['bio']) ?></p><?php endif; ?>
        <?php
          $__lv = user_level((int) $__me3['credits']);
          $__cur = (int) $__me3['credits'] - ($__lv - 1) * LEVEL_STEP;
        ?>
        <div class="level-bar mt-4" title="当前 <?= (int) $__me3['credits'] ?> 积分">
          <div class="level-bar-fill" style="width:<?= min(100, (int) ($__cur / LEVEL_STEP * 100)) ?>%"></div>
          <span class="level-bar-text">Lv.<?= $__lv ?> · <?= (int) $__me3['credits'] ?> 积分</span>
        </div>
        <div class="user-card-stats mt-4">
          <a href="user.php?id=<?= (int) $__me3['id'] ?>"><b><?= (int) db()->query('SELECT COUNT(*) c FROM `blog_posts` WHERE user_id = ' . (int) $__me3['id'] . ' AND status = 1')->fetch_assoc()['c'] ?></b><span>文章</span></a>
          <a href="user.php?id=<?= (int) $__me3['id'] ?>&tab=following"><b><?= (int) db()->query('SELECT COUNT(*) c FROM `follows` WHERE follower_id=' . (int) $__me3['id'])->fetch_assoc()['c'] ?></b><span>关注</span></a>
          <a href="user.php?id=<?= (int) $__me3['id'] ?>&tab=followers"><b><?= (int) db()->query('SELECT COUNT(*) c FROM `follows` WHERE follow_id=' . (int) $__me3['id'])->fetch_assoc()['c'] ?></b><span>粉丝</span></a>
        </div>
        <div class="flex gap-2 mt-4">
          <a class="btn btn-sm flex-1" href="settings.php" data-modal-open="settings-modal"><i class="fa-solid fa-gear mr-1"></i>设置</a>
          <?php if ((int) $__me3['allow_post'] === 1): ?><a class="btn btn-sm flex-1" href="write.php"><i class="fa-solid fa-pen mr-1"></i>发文章</a><?php endif; ?>
        </div>
      </section>
    <?php else: ?>
      <section class="xz-card p-5 text-center">
        <i class="fa-solid fa-user-astronaut text-3xl text-[#9ca3af] mb-3"></i>
        <h3 class="font-bold text-[15px]">加入 <?= e(SITE_NAME) ?></h3>
        <p class="text-xs text-[#6b7280] mt-2 leading-relaxed">注册即可发布动态、关注好友、私聊群聊。</p>
        <div class="flex gap-2 mt-4">
          <a class="btn btn-primary btn-sm flex-1" href="register.php">注册</a>
          <a class="btn btn-sm flex-1" href="login.php">登录</a>
        </div>
      </section>
    <?php endif; ?>

    <section class="xz-card p-5">
      <h3 class="xz-card-title"><i class="fa-solid fa-chart-simple mr-1.5"></i>站点统计</h3>
      <div class="grid grid-cols-4 gap-2 text-center">
        <?php
          $__stats = [
              ['fa-users', '用户', (int) db()->query('SELECT COUNT(*) c FROM `users`')->fetch_assoc()['c']],
              ['fa-file-lines', '文章', (int) db()->query('SELECT COUNT(*) c FROM `blog_posts` WHERE status=1')->fetch_assoc()['c']],
              ['fa-comments', '群聊', (int) db()->query('SELECT COUNT(*) c FROM `chat_groups`')->fetch_assoc()['c']],
              ['fa-circle-check', '认证', (int) db()->query('SELECT COUNT(*) c FROM `users` WHERE verified=1')->fetch_assoc()['c']],
          ];
        ?>
        <?php foreach ($__stats as [$ico, $k, $v]): ?>
          <div class="rounded-xl bg-black/[0.03] border border-black/[0.05] py-2.5">
            <b class="block text-[15px]"><?= $v ?></b>
            <span class="text-[10.5px] text-[#9ca3af]"><i class="fa-solid <?= $ico ?> mr-0.5"></i><?= e($k) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="flex flex-wrap gap-x-4 gap-y-1.5 mt-4 pt-3.5 border-t border-black/[0.06] text-xs text-[#6b7280]">
        <a class="hover:text-[#4f6ef7] transition-colors" href="about.php"><i class="fa-solid fa-circle-info mr-1"></i>关于</a>
        <a class="hover:text-[#4f6ef7] transition-colors" href="links.php"><i class="fa-solid fa-link mr-1"></i>友链</a>
      </div>
    </section>

    <section class="xz-card p-5">
      <h3 class="xz-card-title"><i class="fa-solid fa-fire mr-1.5"></i>热门群聊</h3>
      <?php
        $__hot = db()->query(
            'SELECT g.id, g.name, (SELECT COUNT(*) FROM `chat_group_members` m WHERE m.group_id = g.id) AS members
             FROM `chat_groups` g ORDER BY members DESC, g.id DESC LIMIT 5'
        )->fetch_all(MYSQLI_ASSOC);
      ?>
      <?php if (!$__hot): ?>
        <p class="text-xs text-[#9ca3af]">还没有群聊</p>
      <?php else: ?>
        <ul class="space-y-0.5">
          <?php foreach ($__hot as $__g): ?>
            <li class="flex justify-between items-center gap-2 py-2 border-b border-black/[0.04] last:border-0 text-[13px]">
              <a class="hover:text-[#4f6ef7] transition-colors truncate" href="group.php?id=<?= (int) $__g['id'] ?>"><i class="fa-solid fa-hashtag text-[#9ca3af] mr-1"></i><?= e((string) $__g['name']) ?></a>
              <span class="mono text-[11px] shrink-0"><?= (int) $__g['members'] ?>人</span>
            </li>
          <?php endforeach; ?>
        </ul>
        <a class="inline-block mt-3 text-xs text-[#6b7280] hover:text-[#4f6ef7] transition-colors" href="groups.php">全部群聊 →</a>
      <?php endif; ?>
    </section>
  </aside>
  </div>
</main>

<?php $__me3 = current_user(); if ($__me3): ?>
<!-- 个人设置模态框 -->
<div class="xz-modal" id="settings-modal">
  <div class="xz-modal-backdrop"></div>
  <div class="xz-modal-panel">
    <div class="xz-modal-head">
      <h3><i class="fa-solid fa-gear mr-2 text-[#4f6ef7]"></i>个人设置</h3>
      <button class="xz-modal-close" type="button" aria-label="关闭"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-tabs">
      <button type="button" data-pane="profile" class="active"><i class="fa-solid fa-id-card mr-1"></i>资料</button>
      <button type="button" data-pane="title"><i class="fa-solid fa-medal mr-1"></i>称号</button>
      <button type="button" data-pane="password"><i class="fa-solid fa-key mr-1"></i>密码</button>
      <button type="button" data-pane="verify"><i class="fa-solid fa-circle-check mr-1"></i>认证</button>
    </div>

    <form class="modal-pane active" data-modal-form data-pane-content="profile" action="settings.php" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="profile">
      <input type="hidden" name="modal" value="1">
      <div class="avatar-edit">
        <?= avatar_html($__me3, 'avatar-lg') ?>
        <div>
          <div class="file-upload">
            <label class="file-btn" for="m-avatar"><i class="fa-solid fa-image mr-1"></i>选择图片</label>
            <input type="file" id="m-avatar" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" data-file-name="m-avatar-name" data-file-preview="m-avatar-preview">
            <span class="file-name" id="m-avatar-name">未选择文件</span>
            <img class="file-preview" id="m-avatar-preview" alt="预览">
          </div>
          <p class="form-tip" style="margin-top:6px">支持 jpg/png/gif/webp，不超过 1MB。</p>
        </div>
      </div>
      <label for="m-bio">个人简介</label>
      <textarea id="m-bio" name="bio" rows="3" maxlength="255" placeholder="介绍一下自己…"><?= e((string) $__me3['bio']) ?></textarea>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">保存资料</button>
      </div>
      <p class="modal-msg" style="display:none"></p>
    </form>

    <form class="modal-pane" data-modal-form data-pane-content="title" action="settings.php" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="title">
      <input type="hidden" name="modal" value="1">
      <p class="form-tip" style="margin-top:0">当前：<?= title_badge($__me3) ?: '无' ?> · <?= group_tag($__me3) ?> · <?= level_badge((int) $__me3['credits']) ?></p>
      <label for="m-title_id">选择称号</label>
      <select id="m-title_id" name="title_id">
        <?php foreach (db()->query('SELECT * FROM `titles` ORDER BY grant_type, auto_posts, id')->fetch_all(MYSQLI_ASSOC) as $t): ?>
          <?php $owned = (int) $t['grant_type'] === 0 || (int) $t['auto_posts'] <= (int) $__me3['posts'] || (int) $t['id'] === (int) $__me3['title_id']; ?>
          <option value="<?= (int) $t['id'] ?>"<?= (int) $t['id'] === (int) $__me3['title_id'] ? ' selected' : '' ?><?= $owned ? '' : ' disabled' ?>><?= e((string) $t['name']) ?><?= $owned ? '' : '（未达成）' ?></option>
        <?php endforeach; ?>
      </select>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">更换称号</button>
      </div>
      <p class="modal-msg" style="display:none"></p>
    </form>

    <form class="modal-pane" data-modal-form data-pane-content="password" action="settings.php" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="password">
      <input type="hidden" name="modal" value="1">
      <label for="m-old_password">原密码</label>
      <input type="password" id="m-old_password" name="old_password" required autocomplete="current-password">
      <label for="m-new_password">新密码（至少 8 位）</label>
      <input type="password" id="m-new_password" name="new_password" required minlength="8" autocomplete="new-password">
      <label for="m-confirm_password">确认新密码</label>
      <input type="password" id="m-confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">修改密码</button>
      </div>
      <p class="modal-msg" style="display:none"></p>
    </form>

    <form class="modal-pane" data-modal-form data-pane-content="verify" action="settings.php" method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="verify_apply">
      <input type="hidden" name="modal" value="1">
      <?php if ((int) $__me3['verified'] === 1): ?>
        <p class="form-tip" style="margin-top:0"><i class="fa-solid fa-circle-check text-[#2f6ff0] mr-1"></i>已通过认证<?= !empty($__me3['verify_name']) ? '：' . e((string) $__me3['verify_name']) : '' ?></p>
        <?php if (!empty($__me3['verify_bio'])): ?><p class="form-tip" style="margin-top:0"><?= e((string) $__me3['verify_bio']) ?></p><?php endif; ?>
      <?php else: ?>
        <p class="form-tip" style="margin-top:0">申请官方认证（蓝V），填写你的认证名称与简介，管理员审核通过后生效。</p>
        <label for="m-apply_name">认证名称</label>
        <input type="text" id="m-apply_name" name="apply_name" required maxlength="64" placeholder="如：XX游戏官方 / 知名博主">
        <label for="m-apply_bio">认证简介（可选）</label>
        <input type="text" id="m-apply_bio" name="apply_bio" maxlength="255" placeholder="一句话说明你的身份">
        <div class="form-actions">
          <button class="btn btn-primary" type="submit">提交申请</button>
        </div>
      <?php endif; ?>
      <p class="modal-msg" style="display:none"></p>
    </form>
  </div>
</div>
<?php endif; ?>

<footer class="border-t border-black/[0.06] mt-4">
  <div class="mx-auto max-w-[1720px] px-4 lg:px-6 py-7 flex flex-wrap justify-between items-center gap-3 text-xs text-[#9ca3af]">
    <p>© <?= date('Y') ?> <?= e(SITE_NAME) ?> · <a class="hover:text-[#4f6ef7] transition-colors" href="about.php">关于</a> · <a class="hover:text-[#4f6ef7] transition-colors" href="<?= e(QQ_LINK) ?>" target="_blank" rel="noopener">站长QQ <?= e(ADMIN_QQ) ?></a></p>
    <p class="flex items-center gap-1.5" id="site-uptime" data-start="<?= (int) site_uptime_seconds() ?>">
      <i class="fa-solid fa-heart-pulse text-[#e5484d]"></i>
      <span>本站已运行 <?= e(format_uptime(site_uptime_seconds())) ?></span>
    </p>
  </div>
</footer>

<button id="back-top" class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-white border border-black/10 shadow-xl text-[#6b7280] hover:text-[#4f6ef7] hover:-translate-y-1 transition-all duration-300 opacity-0 pointer-events-none" title="返回顶部"><i class="fa-solid fa-arrow-up"></i></button>

<script src="assets/app.js" defer></script>
<script>
(function () {
  var el = document.getElementById('site-uptime');
  if (!el) { return; }
  var seconds = parseInt(el.getAttribute('data-start') || '0', 10);
  var span = el.querySelector('span') || el;
  setInterval(function () {
    seconds++;
    var d = Math.floor(seconds / 86400);
    var h = Math.floor((seconds % 86400) / 3600);
    var m = Math.floor((seconds % 3600) / 60);
    var s = seconds % 60;
    span.textContent = '本站已运行 ' + d + ' 天 ' + h + ' 时 ' + m + ' 分 ' + s + ' 秒';
  }, 1000);
})();
</script>
</body>
</html>

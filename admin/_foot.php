<?php /** 后台页面尾部 */ ?>
</main>
<footer class="border-t border-black/[0.06] mt-4">
  <div class="mx-auto max-w-[1720px] px-4 lg:px-6 py-6 flex flex-wrap justify-between gap-3 text-xs text-[#9ca3af]">
    <p><?= e(SITE_NAME) ?> · 后台管理 · 仅站长可发布文章</p>
    <p class="flex items-center gap-1.5">
      <i class="fa-solid fa-heart-pulse text-[#e5484d]"></i>
      <span id="site-uptime" data-start="<?= (int) site_uptime_seconds() ?>">本站已运行 <?= e(format_uptime(site_uptime_seconds())) ?></span>
    </p>
  </div>
</footer>
<script src="../assets/app.js" defer></script>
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

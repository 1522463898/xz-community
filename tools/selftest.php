<?php
/**
 * 逻辑自检（不依赖数据库）：Markdown 渲染 / 摘要 / 分页 / URL 安全校验 / CSRF
 * 用法：
 *   php -d extension_dir=../php/ext -d extension=mbstring tools/selftest.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require __DIR__ . '/../inc/config.php';
require __DIR__ . '/../inc/functions.php'; // 注意：不加载 db.php，本脚本不碰数据库

$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $fail;
    if ($ok) {
        echo "PASS  {$name}\n";
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? "  -> {$detail}" : '') . "\n";
    }
}

// ---- 1. 标题 / 加粗 / 斜体 / 行内代码 ----
$out = md_render("# 标题一\n\n普通段落，**加粗** 与 *斜体* 和 `代码`。");
check('h1 渲染', str_contains($out, '<h1>标题一</h1>'), $out);
check('加粗渲染', str_contains($out, '<strong>加粗</strong>'), $out);
check('斜体渲染', str_contains($out, '<em>斜体</em>'), $out);
check('行内代码', str_contains($out, '<code>代码</code>'), $out);

// ---- 2. 代码块内的 # 不应被当成标题 ----
$out = md_render("```\n# 不是标题\n- 不是列表\n```");
check('代码块原样输出', str_contains($out, '<pre><code># 不是标题') && !str_contains($out, '<h1>'), $out);

// ---- 3. 列表 / 引用 / 分割线 / 链接 / 图片 ----
$out = md_render("- 甲\n- 乙\n\n1. 一\n2. 二\n\n> 引用一行\n> 引用二行\n\n---\n\n[站点](https://example.com)\n\n![图](https://example.com/a.png)");
check('无序列表', str_contains($out, '<ul><li>甲</li><li>乙</li></ul>'), $out);
check('有序列表', str_contains($out, '<ol><li>一</li><li>二</li></ol>'), $out);
check('引用合并', str_contains($out, '<blockquote>引用一行<br>引用二行</blockquote>'), $out);
check('分割线', str_contains($out, '<hr>'), $out);
check('链接', str_contains($out, '<a href="https://example.com"'), $out);
check('图片', str_contains($out, '<img src="https://example.com/a.png" alt="图"'), $out);

// ---- 4. XSS 防护 ----
$out = md_render('<script>alert(1)</script>\n\n[坏链](javascript:alert(1))');
check('脚本被转义', !str_contains($out, '<script>'), $out);
check('javascript: 链接被拦截', !preg_match('/<a[^>]+javascript:/i', $out) && str_contains($out, '坏链'), $out);

// ---- 5. 摘要 ----
$long = str_repeat("内容字符", 60); // 240 字
$sum = excerpt($long, 50);
check('摘要截断加省略号', mb_strlen($sum) === 51 && mb_substr($sum, -1) === '…', (string) mb_strlen($sum));
check('短文本不截断', excerpt('很短', 50) === '很短');

// ---- 6. 分页 ----
check('单页无分页', pagination(1, 1) === '');
$p = pagination(2, 3);
check('分页包含上一页/下一页', str_contains($p, '?page=1') && str_contains($p, '?page=3'), $p);
check('分页当前页标记', str_contains($p, '<span class="current">2</span>'), $p);

// ---- 7. CSRF ----
$token = csrf_token();
check('CSRF Token 生成', strlen($token) === 32 && csrf_verify($token), $token);
check('CSRF 错误 Token 拒绝', !csrf_verify('wrong'));

// ---- 8. 转义函数 ----
check('e() 转义引号', e('<a href="x">\'') === '&lt;a href=&quot;x&quot;&gt;&#039;');

// ---- 9. 用户名校验 ----
check('合法用户名', valid_username('小明') && valid_username('abc_123') && valid_username('玩家01'));
check('非法用户名', !valid_username('a') && !valid_username('a b') && !valid_username('测试@x'));

// ---- 10. 注册邮箱仅 QQ 邮箱 ----
check('QQ 邮箱通过', valid_register_email('123456@qq.com') && valid_register_email('12345@QQ.com'));
check('非 QQ 邮箱拦截', !valid_register_email('a@gmail.com') && !valid_register_email('a@qq.com.evil.com') && !valid_register_email('1522463898@vip.qq.com'));

// ---- 11. 等级换算 ----
check('等级换算', user_level(0) === 1 && user_level(49) === 1 && user_level(50) === 2 && user_level(120) === 3);

// ---- 12. 头像 HTML ----
$u1 = ['username' => '小明', 'avatar' => ''];
$u2 = ['username' => 'Bob', 'avatar' => 'assets/uploads/a.png'];
check('文字头像', str_contains(avatar_html($u1), 'avatar-text') && str_contains(avatar_html($u1), '>小<'));
check('上传头像', str_contains(avatar_html($u2), 'src="assets/uploads/a.png"'));

// ---- 13. 板块权限 ----
$boardOpen = ['view_groups' => '', 'post_groups' => ''];
$boardVip  = ['view_groups' => '1,104', 'post_groups' => '1'];
$guest = null;
$adminU = ['gid' => 1, 'group_is_admin' => 1, 'allow_post' => 1];
$member = ['gid' => 101, 'group_is_admin' => 0, 'allow_post' => 1];
$honor = ['gid' => 104, 'group_is_admin' => 0, 'allow_post' => 1];
check('开放板块游客可见', board_visible($boardOpen, $guest));
check('受限板块游客不可见', !board_visible($boardVip, $guest));
check('受限板块指定组可见', board_visible($boardVip, $honor));
check('受限板块其他组不可见', !board_visible($boardVip, $member));
check('管理员无视板块限制', board_visible($boardVip, $adminU) && board_postable($boardVip, $adminU));
check('开放板块组员可发', board_postable($boardOpen, $member));
check('受限板块仅指定组可发', board_postable($boardVip, $adminU) && !board_postable($boardVip, $honor));
check('gid_in_list', gid_in_list(104, '1,104') && !gid_in_list(104, '1,103') && !gid_in_list(104, ''));

echo $fail === 0 ? "\n全部通过\n" : "\n{$fail} 项失败\n";
exit($fail === 0 ? 0 : 1);

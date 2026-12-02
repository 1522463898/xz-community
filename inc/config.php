<?php
declare(strict_types=1);

/**
 * XZ OS - 社区站全局配置
 * 部署前请填写数据库与 SMTP 配置
 */

define('BLOG_BOOT', true);

// 数据库（库名、用户名、密码三个都是 blog）
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'blog');
define('DB_USER', 'blog');
define('DB_PASS', '');            // 填写你的数据库密码

// 站点信息
define('SITE_NAME', 'XZ OS');
define('SITE_DESC', '记录与分享');
define('ADMIN_QQ', '1522463898');
define('QQ_LINK', 'https://qm.qq.com/q/V7BV5YK764');   // 站长 QQ 跳转链接
define('SITE_START_AT', '2026-10-15 00:00:00');        // 本站开始运行时间（改这里即可）

// 邮件（注册验证码，仅服务端使用）
define('SMTP_HOST', 'ssl://smtp.qq.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'you@qq.com');      // 发信 QQ 邮箱
define('SMTP_PASS', '');                // QQ 邮箱授权码（不是登录密码）
define('SMTP_FROM_NAME', 'XZ OS');

// 注册验证码
define('CODE_EXPIRE_MINUTES', 10);   // 验证码有效期（分钟）
define('CODE_RESEND_SECONDS', 60);   // 重发间隔（秒）

// 积分规则
define('CREDITS_REGISTER', 10);      // 注册奖励
define('CREDITS_POST', 2);           // 发动态
define('CREDITS_COMMENT', 1);        // 评论
define('CREDITS_LIKED', 1);          // 被点赞
define('LEVEL_STEP', 50);            // 每多少积分升 1 级

// 用户组固定编号
define('GID_ADMIN', 1);              // 管理员组（手动）
define('GID_BANNED', 7);             // 禁止用户组（封禁）

// 初始管理员（首次自动安装后可用，登录后请立即修改密码）
define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'admin123');
define('DEFAULT_ADMIN_EMAIL', 'admin@example.com');

// 内容限制
define('POSTS_PER_PAGE', 8);         // 博客文章每页数
define('FEED_PER_PAGE', 20);         // 社区动态每页数
define('MAX_POST_LEN', 500);         // 动态字数
define('MAX_COMMENT_LEN', 200);      // 评论字数
define('MAX_IMAGE_BYTES', 2097152);  // 动态图片 2MB
define('MAX_AVATAR_BYTES', 1048576); // 头像 1MB

date_default_timezone_set('PRC');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

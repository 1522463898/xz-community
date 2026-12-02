<p align="center">
  <img src="assets/logo.png" width="88" alt="XZ OS">
</p>

<h1 align="center">XZ OS 社区站</h1>

<p align="center">一个基于 PHP 8 + MySQL 的个人社区小站：博客文章、社区动态、关注、点赞、评论、私信、群聊、积分等级与后台管理。</p>

## 功能

- **博客文章**：板块分类、富文本编辑器、草稿/发布、阅读量、RSS 输出
- **社区动态**：文字/图片动态、点赞、收藏、评论、关注、站内通知
- **聊天**：一对一私信、群聊
- **用户系统**：QQ 邮箱验证码注册、登录、个人主页、头像/资料/密码设置
- **积分与成长**：积分、等级、称号、每日任务与一次性任务
- **后台管理**：文章、板块、用户、用户组、称号、任务、友情链接、通知、群聊管理
- **本地化资源**：Tailwind CSS、Font Awesome、Noto Serif SC 均已放在 `assets/vendor`，不依赖外部 CDN

## 环境要求

- PHP 8.1+（推荐 8.2）
- PHP 扩展：`mysqli`、`mbstring`、`openssl`
- MySQL 5.7+ / MariaDB 10.3+
- Apache 或 Nginx（无需 URL 重写）
- `assets/uploads` 目录可写（不存在时程序会自动创建）

无需 Composer 或 npm，前端依赖已内置。

## 快速开始

### 1. 准备数据库

程序会尝试自动建库建表；也可以先手动创建：

```sql
CREATE DATABASE `blog` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'blog'@'localhost' IDENTIFIED BY '你的数据库密码';
GRANT ALL PRIVILEGES ON `blog`.* TO 'blog'@'localhost';
FLUSH PRIVILEGES;
```

### 2. 配置

编辑 `inc/config.php`：

- `DB_HOST` / `DB_PORT` / `DB_NAME` / `DB_USER` / `DB_PASS`：数据库连接
- `SMTP_USER` / `SMTP_PASS`：QQ 邮箱与 SMTP 授权码（不是 QQ 密码）
- `SITE_NAME` / `SITE_DESC` / `ADMIN_QQ` / `QQ_LINK`：站点信息
- `DEFAULT_ADMIN_*`：首次安装时创建的管理员账号

### 3. 部署

将项目根目录设为网站根目录，确保 PHP 能读写 `assets/uploads`，然后访问首页。首次访问会自动建表并创建管理员：

- 账号：`admin`
- 密码：`admin123`

**登录后请立即在后台修改密码。**

后台入口：`/admin/`

### 4. 注册邮件

注册使用 QQ 邮箱 SMTP 发送验证码。需要在 `inc/config.php` 填写 `SMTP_USER` 与 `SMTP_PASS`（QQ 邮箱设置中开启 SMTP 后生成的授权码）。未配置时，注册验证码无法发送。

## 目录结构

```text
.
├── admin/              # 后台管理
├── api/                # 点赞、收藏、聊天接口
├── assets/             # 样式、脚本、图片、第三方前端资源
│   └── uploads/        # 用户上传（运行时生成，已被 .gitignore 忽略）
├── inc/                # 配置、数据库、函数、SMTP、页头页脚
├── tools/              # 自测与图标/字体辅助脚本
├── index.php           # 文章首页
├── blog.php            # 文章列表跳转
├── post.php            # 文章详情与评论
├── write.php           # 写文章
├── chat.php            # 私信
├── group.php           # 群聊
├── groups.php          # 群组列表
├── login.php           # 登录
├── register.php        # 注册（QQ 邮箱验证码）
├── settings.php        # 个人设置
├── user.php            # 个人主页
├── notifications.php   # 通知
├── tasks.php           # 任务中心
├── links.php           # 友情链接
├── about.php           # 关于
└── rss.php             # RSS
```

## 安全提示

- 首次部署后立即修改默认管理员密码。
- 不要把填写了真实密码的 `inc/config.php` 提交到公开仓库。
- 生产环境建议关闭 PHP 错误显示，只记录日志。
- `assets/uploads` 仅允许图片上传，仍建议在 Web 服务器层限制该目录执行 PHP。

## 开源协议

本项目采用 **GNU General Public License v3.0（GPL-3.0）** 开源：

- 可以商用、修改、分发
- 分发修改后的版本时，必须继续以 GPL-3.0 开源，并提供对应源代码
- 必须保留版权声明与许可证声明
- 不提供任何担保

完整协议见 [LICENSE](LICENSE)。

Copyright (c) 2026 XZ·OS

## 第三方资源

项目内置的 Font Awesome、Noto Serif SC、Tailwind CSS 等第三方资源遵循各自许可证，详见 [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)。

# AeroCore Hotboard

[![Version](https://img.shields.io/badge/version-1.1.0-2563eb.svg)](#更新记录)
[![WordPress](https://img.shields.io/badge/WordPress-4.7%2B-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.0%2B-777bb4.svg)](https://www.php.net/)
[![AeroCore](https://img.shields.io/badge/AeroCore-1.3.5%2B-0f766e.svg)](https://www.lovestu.com/?p=1424)

适用于 WordPress AeroCore Child 子主题的全网热榜组件。支持微博、百度、抖音、地震速报和历史上的今天，通过 WordPress 服务端代理与缓存异步加载，不阻塞首页首屏。

数据来源：[UAPIS 热榜接口](https://uapis.cn/docs/hotlist)

## 功能特性

- 微博、百度、抖音、地震、历史五类标签
- 页面 `window.load` 完成后，在浏览器空闲阶段异步加载
- 默认只加载当前标签，其他标签点击后按需请求
- WordPress REST API 服务端代理，前端不直接访问第三方接口
- WordPress Transient 新鲜缓存，支持后台配置 5～60 分钟
- 旧数据保留 24 小时，上游异常时自动降级
- 缓存过期后先返回旧数据，再通过 WP-Cron 后台刷新
- 30 秒上游刷新锁，降低缓存击穿风险
- 普通访客刷新仍遵守服务端缓存
- 管理员可强制刷新当前标签
- 管理员强刷具备 REST Nonce、权限校验和频率限制
- AeroCore 深色、浅色主题变量适配
- 响应式布局、移动端五标签横向滚动
- 键盘方向键切换标签和基础无障碍属性

## 内容类型

| 类型 | 展示内容 | 跳转方式 |
| --- | --- | --- |
| 微博 | 排名、标题、热度 | 微博搜索页 |
| 百度 | 排名、标题、热度 | 百度搜索页 |
| 抖音 | 排名、标题、热度 | 抖音搜索页 |
| 地震速报 | 震级、地点、时间、深度、重大标记 | 中国地震台网 |
| 历史上的今天 | 年份、历史事件 | 纯文本，不生成空链接 |

## 运行要求

- WordPress 4.7+
- PHP 7.0+
- AeroCore 1.3.5+
- 已安装并启用 AeroCore Child 子主题
- WordPress 主机可以出站访问 `https://uapis.cn`
- WordPress REST API 与 WP-Cron 可正常工作

## 安装方法

### 1. 上传组件

下载并解压 `hotboard-v1.1.0.zip`，将其中的 `hotboard` 目录上传至：

```text
/wp-content/themes/AeroCore-Child/packages/hotboard/
```

最终目录结构：

```text
AeroCore-Child/
├─ functions.php
├─ fun.php
└─ packages/
   └─ hotboard/
      ├─ index.php
      ├─ render.php
      ├─ api.php
      ├─ main.js
      ├─ style.css
      ├─ package.json
      └─ INSTALL.txt
```

### 2. 加载服务端模块

在当前启用的 AeroCore Child 子主题 `functions.php` 或 `fun.php` 中加入：

```php
require_once get_stylesheet_directory() . '/packages/hotboard/api.php';
```

这一步用于确保 REST 路由、缓存和 WP-Cron 任务在所有请求中正常注册。

### 3. 添加到首页

1. 进入 WordPress 后台。
2. 打开 `AeroCore 主题设置 -> 页面布局`。
3. 在“第三方组件”中找到“全网热榜”。
4. 将组件拖到首页布局并保存。
5. 按需调整平台、数量、缓存时间和刷新设置。
6. 清理 WordPress 页面缓存及 CDN 缓存。

如果后台没有立即显示组件或新配置项，请重新保存一次页面布局。

## 从 v1.0.0 升级

1. 保留 `hotboard-v1.0.0.zip` 作为回退包。
2. 使用 v1.1.0 的 `hotboard` 目录覆盖旧目录。
3. 确认子主题入口仍然加载 `packages/hotboard/api.php`。
4. 清理 WordPress 页面缓存与 CDN 缓存。
5. 进入页面布局，启用地震、历史和刷新按钮。

v1.1.0 使用新的 v2 缓存键，不会读取 v1.0.0 的旧数据格式。

## 后台配置

| 配置项 | 默认值 | 说明 |
| --- | --- | --- |
| 组件标题 | 全网热榜 | 首页显示标题 |
| 默认标签 | 微博 | 首次加载的平台 |
| 启用微博 | 开启 | 是否显示微博标签 |
| 启用百度 | 开启 | 是否显示百度标签 |
| 启用抖音 | 开启 | 是否显示抖音标签 |
| 启用地震速报 | 开启 | 是否显示地震标签 |
| 启用历史上的今天 | 开启 | 是否显示历史标签 |
| 每榜显示数量 | 10 | 可配置 5～20 条 |
| 缓存时间 | 10 分钟 | 可配置 5～60 分钟 |
| 显示普通榜单热度 | 开启 | 适用于微博、百度和抖音 |
| 显示榜单更新时间 | 开启 | 按北京时间显示 |
| 显示刷新按钮 | 开启 | 访客刷新或管理员强刷 |
| 允许管理员强制刷新 | 开启 | 仅拥有管理权限的登录用户生效 |
| 地震显示发生时间 | 开启 | 显示地震发生时间 |
| 地震显示震源深度 | 开启 | 显示震源深度 |
| 链接新窗口打开 | 开启 | 外部链接打开方式 |

如果所有平台都被关闭，组件会自动回退启用微博，避免输出空标签栏。

## 加载与缓存流程

```text
首页 HTML 和静态资源加载完成
            |
            v
window.load + requestIdleCallback
            |
            v
请求本站 WordPress REST API
            |
            v
     是否存在新鲜缓存？
       /              \
     是                否
     |                 |
直接返回          是否存在旧缓存？
                  /            \
                是              否
                |               |
          返回旧数据       请求 UAPIS
          后台刷新         写入两级缓存
```

默认缓存策略：

- 新鲜缓存：10 分钟，可配置
- 旧数据兜底：24 小时
- 上游请求超时：3 秒
- 上游刷新锁：30 秒
- 浏览器 REST 响应缓存：60 秒
- WP-Cron：每小时预热五类数据

## 刷新机制

### 普通访客

普通访客看到“刷新”按钮。点击后会重新读取当前标签，但不会删除 WordPress 服务端缓存，也不会绕过缓存直接请求 UAPIS。

前端设置 5 秒点击冷却，避免连续操作。

### WordPress 管理员

拥有 `manage_options` 权限的登录管理员会看到“强刷”按钮。点击后：

1. 通过 POST 请求管理员刷新接口。
2. 校验 `X-WP-Nonce`。
3. 校验登录状态和 `manage_options` 权限。
4. 检查单用户、单平台 20 秒冷却。
5. 删除当前平台新鲜缓存。
6. 立即获取上游最新数据。
7. 更新新鲜缓存和旧数据缓存。

强刷只作用于当前标签，不会一次请求全部五个平台。

## REST API

### 公开读取

```http
GET /wp-json/aerocore-hotboard/v1/list
```

查询参数：

| 参数 | 必填 | 说明 |
| --- | --- | --- |
| `type` | 是 | `weibo`、`baidu`、`douyin`、`earthquake` 或 `history` |
| `count` | 否 | 返回数量，5～20，默认 10 |
| `cache_minutes` | 否 | 新鲜缓存分钟数，5～60，默认 10 |

示例：

```text
/wp-json/aerocore-hotboard/v1/list?type=earthquake&count=10&cache_minutes=10
```

### 管理员强制刷新

```http
POST /wp-json/aerocore-hotboard/v1/refresh
X-WP-Nonce: <WordPress REST Nonce>
```

该接口只允许拥有 `manage_options` 权限的登录用户调用，并设置 20 秒冷却。

可能的状态码：

| 状态码 | 含义 |
| --- | --- |
| 200 | 获取或刷新成功 |
| 400 | 不支持的平台参数 |
| 403 | Nonce 无效或没有管理员权限 |
| 429 | 强制刷新过于频繁 |
| 503 | UAPIS 或其上游暂时不可用 |

## 安全设计

- UAPIS 请求固定为服务端 HTTPS 请求
- 平台参数使用固定白名单
- 微博、百度、抖音及中国地震台网链接使用域名白名单
- 历史条目的空 URL 不会生成链接
- 接口返回标题使用 WordPress 文本清理函数处理
- PHP 模板输出使用 `esc_html`、`esc_url` 和 `esc_attr` 转义
- 管理员强刷使用 POST、REST Nonce 和能力校验
- 管理员强刷包含前端和服务端双重冷却
- 刷新锁降低并发请求导致的缓存击穿风险

## 文件说明

| 文件 | 作用 |
| --- | --- |
| `index.php` | AeroCore 组件信息、默认值和后台表单配置 |
| `render.php` | 输出组件容器、标签栏、骨架屏和安全配置 |
| `api.php` | REST 路由、UAPIS 请求、数据清理、缓存和 WP-Cron |
| `main.js` | 延迟加载、标签切换、专用列表渲染和刷新交互 |
| `style.css` | AeroCore 主题变量、响应式布局和内容样式 |
| `package.json` | 组件版本真值 |
| `INSTALL.txt` | 简明安装及故障排查说明 |

## 故障排查

### REST 地址返回 404

确认当前启用的子主题 `functions.php` 或 `fun.php` 中已经加入：

```php
require_once get_stylesheet_directory() . '/packages/hotboard/api.php';
```

保存后重新访问 WordPress 固定链接设置页面，直接点击“保存更改”刷新路由规则。

### 组件一直显示加载失败

1. 直接访问公开 REST 地址检查响应。
2. 确认服务器可以访问 `https://uapis.cn`。
3. 检查主机防火墙、DNS 和 PHP 出站请求限制。
4. 确认 REST API 没有被安全插件完全禁用。

### 管理员强刷返回 403

- 重新登录 WordPress
- 确认账号拥有 `manage_options` 权限
- 清理整页缓存
- 不要对登录管理员页面进行 CDN 公共缓存，否则页面中的 Nonce 可能过期

### 管理员强刷返回 429

同一个管理员对同一标签 20 秒内只能强制刷新一次，请等待后重试。

### 数据更新不及时

确认 WordPress 没有禁用 WP-Cron。低流量站点可配置服务器 Cron 定时访问 `wp-cron.php`。

### 使用整页缓存或 CDN

组件数据通过 REST 异步加载，通常可以与整页缓存共存。建议：

- 不缓存登录管理员页面
- 不缓存 `/wp-json/aerocore-hotboard/v1/refresh`
- 不缓存 REST 5xx 响应
- 更新组件后清理 CSS、JS 和页面缓存

## 更新记录

### v1.1.0

- 新增地震速报
- 新增历史上的今天
- 新增访客刷新按钮
- 新增管理员安全强制刷新
- 新增管理员强刷权限、Nonce、冷却和锁机制
- 新增地震和历史专用列表样式
- 新增五标签移动端横向滚动
- 缓存键升级为 v2

### v1.0.0

- 首次发布
- 支持微博、百度和抖音
- 支持首页加载完成后异步请求
- 支持 Transient 新鲜缓存和旧数据兜底
- 支持 WP-Cron 后台预热
- 支持 AeroCore 深色和浅色主题

## 数据与第三方服务

本组件使用 UAPIS 提供的聚合热榜接口。数据内容、更新频率和可用性取决于 UAPIS 及其上游平台。

使用前请自行确认：

- UAPIS 的最新服务条款和调用规则
- AeroCore 主题及子主题的使用授权
- 目标网站所在地适用的内容展示、隐私和合规要求

本组件不会将 WordPress 用户密码或私人数据发送到 UAPIS，请求仅包含所选榜单类型。

## 许可证

当前发布包未附带开源许可证。准备公开 GitHub 仓库时，请根据你的授权意愿添加合适的 `LICENSE` 文件；在添加许可证之前，默认保留所有权利。

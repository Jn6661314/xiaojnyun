# 小Jn 葫芦侠工具箱（融合版）

葫芦侠三楼（floor.huluxia.com）的个人工具站：**云端版全量页面 + 三版社区前端**合并成一个站点，既能当网页跑，也能打包成安卓 App（内置 PHP 服务器 + WebView）。

> 仅用于个人账号的浏览与自动化，不含广告、诱导关注、拉新或任何盈利手段。请遵守平台规则，风险自负。

## 版本

- 站点 / App：**v2.4.3**（2026-12-27）
- 底座：小Jn云端版（171 个 PHP 页，一页未删）+ 葫芦侠3楼网页版二版前端
- App 包名 `com.jn.hlxtool`，minSdk 21 / targetSdk 28，内置 PHP 8 服务，端口 8080
- 页面实测：96 个导航内页面逐个用真实浏览器（安卓 UA、412×860、带登录态）跑过，见「验收」

## 下载

| 成品 | 说明 | 地址 |
| --- | --- | --- |
| Android APK | 覆盖安装即可，离线可用 | https://aka.doubaocdn.com/s/lTtUwJunK5 |
| 网页部署包 | 整站源码 zip（13MB，含资源） | https://aka.doubaocdn.com/s/Dta9v7XDLj |
| 页面验收清单 | 96 页逐页结果 CSV | https://aka.doubaocdn.com/s/qmYZT49tmj |

## 功能

| 模块 | 说明 |
| --- | --- |
| 登录 | 账号密码登录、手机验证码登录（腾讯滑块需人工划一次拿 ticket） |
| 签到 | 全板块一键签到，点击立即反馈、可中途停止、断点续签、逐板块日志 |
| 社区 | 板块列表、帖子列表、帖子详情（正文图文 + 楼层 + 分页）、回复 |
| 消息 | 回复我的 / 系统通知 / 赞与关注分开，点哪条进哪个帖子 |
| 收藏 / 关注 | 收藏分组、关注列表、粉丝列表，支持下拉加载更多 |
| 账号管理 | 多账号批量登录与管理、退出登录二次确认 |
| 旧工具 | 云端版 76 个可用入口（纯接口页已从导航剔除） |

## 目录结构

```
site/                整站源码（放到任意 PHP 7.4+ 站点根目录即可运行）
  jn_core.php        统一内核：登录态归一、导航条、首次引导、图片兜底、接口封装
  tool.php           面板首页
  community.php      社区（帖子列表）
  post.php           帖子详情（重写版，兼容 post_id/pid/id）
  plate.php          板块
  message2.php       消息中心
  accounts.php       账号管理
  signin.php         一键签到
  oldtools.php       旧工具导航（76 个入口）
  hqpl.php hqid.php  消息 / 关注（云端版原页面，已修裂图）
  themes/ static/    前端资源
docs/
  接口逆向笔记.md     签名算法、盐、各接口可用版本
```

完整资源（图片/字体/第三方库）在「网页部署包」zip 里。

## 部署

**网页版**：把站点内容上传到支持 PHP 7.4+（curl / openssl / json 扩展）的空间根目录，访问 `tool.php` 登录即可。

**安卓版**：安装 APK（覆盖安装即可，不用卸载旧版），启动后 App 会在本地 8080 端口拉起 PHP 服务，WebView 直接加载，离线可用。

## 接口逆向要点

葫芦侠 4.2.4 起关闭了老版本通道并加密返回内容。本项目的签名算法：

```
sign = md5( 按 key 字典序拼接的 key+value 串 + salt )
salt = dc9ae0b1c8bae7ccf421cd1607bc3b14
```

salt 提取自 4.3.0.7.1 版 `lib/x86_64/libcompressor.so` 字符串常量。value 只做 trim，不做 URL 编码。

各接口实测可用版本：

| 用途 | 路径版本 | 备注 |
| --- | --- | --- |
| 登录 | `account/login/ANDROID/4.2.6` | 4.2.4 可回退 |
| 签到 | `user/signin/ANDROID/4.2.4` | time 必须毫秒，签名只覆盖 cat_id + time |
| 板块列表 | `category/list/ANDROID/4.2.3` | 明文 |
| 帖子列表 | `post/list/ANDROID/4.1.8` | 明文 |
| 帖子详情 / 楼层 | `post/detail/ANDROID/4.2.2` | 4.2.4 返回加密乱码 |
| 用户 / 消息 | `user/info` `message/new/list` `4.1.8` | 唯一可用版本 |

## v2.4.3 修复记录

- 签到页点击「开始签到」无反应：`CATS` 用字符串映射当数组取 `id` 导致 PHP Fatal，已改为键值遍历，并补齐即时反馈（点击即改文案/进度/日志）、慢请求提示、停止后续签
- 社区/收藏/关注页「未登录 / 缺少 user_id 参数」：新增 `jn_auth_bridge()` 把 cookie 的 `_key`、`uid` 回填到 `$_GET/$_POST`，并对 community/mpost/reply 加 uid 兜底
- 帖子详情打不开：老 `post.php` 只认 `pid`，全站链接是 `post_id`，已重写详情页（兼容多种参数名、楼层分页、空帖提示）
- 关注/粉丝列表空白：`$src` 在 `$data_*` 之前赋值导致恒为 null，已调整顺序
- 下拉加载更多失效：7 个页面把接口写成 `/api/hlx2.php`（不存在），已改回 `hlx2.php`
- 顶栏横向滑动无人知晓：新增首次引导（遮罩 + 手势动画 + 自动演示两轮，localStorage 只弹一次）
- 导航里的纯接口页：69 个 + 本轮再剔 4 个（qqdlapi/plstzapi/scjqr2/旧 ID 列表页），剩 76 个可独立打开的页面
- 裂图：头像/封面空值兜底、img 失败自动隐藏（`jn_img_fallback()` 注入 head 并补扫）、友链页 22 张外链图本地化、404 页外链图替换
- 缺失资源：补 `swiper-bundle.min.css/js`、`WebViewJsBridge.js`，消除全站 404
- 图标：原黑底方图抠成圆形透明图标，替换 5 档 mipmap

## 验收

96 个导航内页面用 Chromium（安卓 UA 412×860、注入登录 cookie）逐页打开，检查 HTTP 状态、可见文字、坏图、控制台错误、错误文案（未登录/缺参数/Fatal）。

结果：**全站无空白页、无「未登录/缺参数」错误页、无坏图**（`huluxia.php` 旧 ID 列表页仍引用 21 张失效外链图，已从导航剔除但文件保留）。少数页面可见文字很短（如 `sc.php` 的「删除成功」、`createPost.php` 的发帖表单），是功能页而非错误。

## 已知限制

- 腾讯滑块（appId 2054854677）无法纯脚本通过，需人工划一次。
- 发帖 / 评论 / 送葫芦 / 转移积分等写接口的原生签名未还原，相关页面会失败。
- 部分老工具页把 cookie 里的 `key` 当密码用（语义冲突），这类写操作永远失败，属历史遗留。

## 致谢

- 接口修复思路来自社区对 `libcompressor.so` 的分析与多版本探测
- 二版前端原作者 @奇妙な美術館

## License

见 LICENSE（GPLv2）。

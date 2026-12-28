# 小Jn 葫芦侠工具箱（融合版）

葫芦侠三楼（floor.huluxia.com）的个人工具站：**云端版全量页面 + 三版社区前端**合并成一个站点，既能当网页跑，也能打包成安卓 App（内置 PHP 服务器 + WebView）。

> 仅用于个人账号的浏览与自动化，不含广告、诱导关注、拉新或任何盈利手段。请遵守平台规则，风险自负。

## 版本

- 站点 / App：**v2.6.4**（2026-12-28）
- 底座：小Jn云端版（171 个 PHP 页，一页未删）+ 葫芦侠3楼网页版二版前端；站点共 197 个 PHP 页
- App 包名 `com.jn.hlxtool`，minSdk 21 / targetSdk 28，内置 PHP 8 服务，端口 8080
- 页面实测：197 个 PHP 页在 MuMu 模拟器（Android 15 / x86_64）里带登录态逐页真实请求，**0 报错、0 空白、0 致命错误**
- 发帖实测：设备内 `newpost.php` 走原生签名直发 `post/create` 成功进审核（postID 56218471）

## 下载

| 成品 | 说明 | 地址 |
| --- | --- | --- |
| Android APK | v2.6.4，签到改官方新接口 + 原生签名（APK 内可签） | https://aka.doubaocdn.com/s/NtbHSnVuyO |
| 网页部署包 | 整站源码 zip（12.9MB，含资源） | https://aka.doubaocdn.com/s/VzPaN7OXvh |
| 上一版 APK | v2.6.3（短信/语音验证码登录修复） | https://aka.doubaocdn.com/s/dhTsSOcUfZ |

## v2.6.4 更新（签到按官方新接口重造）

- **现象**：点「开始签到」，进度只闪一下「已签到 1 个」就回滚成 0，等于什么都没签
- **根因（今天实测出来的）**：官方 `/user/signin` 换了调用形状。旧的 `cid` 参数已作废，现在是 `cat_id` + `time`（毫秒时间戳）+ `sign` 三个必需参数，服务端严格校验：
  - 缺 `cat_id` → `101 参数不能为空`；缺 `time` → `101`；缺 `sign` → `101`
  - `sign` 不对 → `104 签到失败,参数异常`（旧代码就是卡在这里，所以本地先加 1 再回滚）
  - `4.0` 版本 → `104 老版本签到通道已关闭，请到葫芦侠官网下载最新版本`
  - `WEB/`、`IOS/` 路径全 404，只有 `ANDROID` 存在
- **`sign` 是什么**：反编译官方 APK 得到——`sign = HlxRequestSign.ffb(把 {cat_id, time} 按 key 字典序拼成 "cat_id<id>time<ms>", seed)`，这个函数在官方原生库 `libhuluxia-lib.so` 里（`ffa/ffb/ffc/ffd` 全是 native，内部是一段自定义虚拟机，纯 PHP/JS 复刻不了）。所以纯网页端算不出合法签名
- **修复**：`jn_signin()` 改成官方新形状 + 原生签名桥（APK 里的 `SignBridge`，`127.0.0.1:8130` → `HlxRequestSign.c().b(str)`），签名串和官方的 `Arrays.sort` + `key+value` 拼法逐字对齐；返回结果还加了十六进制校验，桥异常回 `ERR ...` 时不会被当成签名发出去
- **网页版怎么处理**：浏览器里没有官方原生库，算不出来就等于必然失败，所以不再让它「闪一下 1 然后回滚」——签到页顶部直接给出说明、开始按钮收起、`signin.php?one=` 第一下就收掉整轮，`autosign.php` 也加了同样的闸门。网页版仍能正常读「今日已签到 / 连续 N 天」（`user/signin/detail` 不校验签名）。要签到就用 APK 打开这套页面点一次，秒签
- **验收**：本版 APK 内含 `assets_build.txt = 2.6.4`；网页端 tool / signin / water / autosign / accounts / message / community / user 逐页真实请求 0 报错 0 空白

## v2.6.3 更新（验证码登录“已失效”修复）

- **根因**：以前每个请求都随机生成一个 `device_code`。发短信是一台“设备”，登录又是另一台，官方按设备绑定验证码，刚收到的码就被判“已失效”。现在设备码落盘固定（`data/device.txt`），和官方 App 一样一台设备一个值
- **登录请求不再带当前账号令牌**：已经登录着别的号再去做短信登录时，旧实现会把 `_key` 一起发过去，官方按“切换/换绑设备”处理，验证码直接作废。现在发码保留令牌、登录清空令牌
- **版本顺序按官方来**：登录改走 `account/login/ANDROID/4.2.6`（官方 4.4.x 用的就是它），4.2.4 只作兜底；再兜一次带 `bussiness_type`、以及 `vcode/verify` 先核验再登录
- **新增语音验证码**：短信一直收不到时，验证码框下面有「收不到短信？改用语音验证码（电话播报）」——走官方 语音验证码登录（`send_type=2`），电话里播 6 位数字，登录仍用同一个 `login_type=1`
- **失败会给明细**：登录失败时页面多一个可展开的「失败原因（官方逐条返回）」，把 4.2.6 / 4.2.4 / 带 bussiness_type / verify 各自的官方原话都列出来，方便定位是码过期还是被风控

## v2.6.2 更新（短信验证码登录 / 签到状态同步 / 水帖一键发布）

- **真正的短信验证码登录**：登录页「短信验证码」tab = 手机号 + 官方短信码。链路照着客户端 4.4.x 反编译结果复原：腾讯行为验证码（`AppID 2054854677`）划一次拿 `ticket/randstr` → `vcode/send/ANDROID/4.0`（`phone/bussiness_type/send_type/ticket/rand`）发短信 → `account/login`（`login_type=1`，`voice_code`=短信码、`password` 留空）。上一版那个「图片验证码」tab 已下线，不再混淆
- **不划滑块也能用**：滑块只服务于发码那一次；票据过期会明确提示「滑块票据过期了，再划一次」，不会静默失败。短信登录拿不到密码，账号池里存的是当时令牌，切号时直接用令牌换登录态
- **签到状态改成问官方**：原来 `user/info` 根本没有 `isSign` 字段，本地 sign.json 又容易丢，所以「签过了仍显示未签」。现在统一读 `user/signin/detail` 的 `thisDay[今天-1]`（1=已签），2 分钟缓存 + 签完立刻回问一次；面板直接显示「今日已签到 · 连续 N 天」
- **签到不再重复打 45 次接口**：葫芦侠的签到是**每天一次**（不分板块），官方签过就一律跳过。`signin.php` 首屏直接显示「今日已签到」并把开始按钮收起；`signin.php?one=cid` 命中已签返回 50ms；旧批量页 `autosign.php` / `autoqd.php` / `autoqdapi.php` 全部加了「这个账号今天签过就停」的闸门
- **水帖一键生成标题+正文 → 一键发布**：`jn_gen_posts()` 一次产出成对内容（接了自己的 AI 就用 AI 给标题，没接就从正文首句提炼，截断到 20 字内，不像模板拼的）；每条结果都有「一键发布」按钮，直接 `post/create` 发到泳池（板块 id 自动按名称匹配），APK 内走原生签名，纯网页版会明确回「签名桥未启动」

## v2.5.2 更新（原生签名打通发帖）

- **发帖真的能发了**：把官方 `libhuluxia-lib.so`（arm64-v8a / armeabi-v7a / x86_64 三份）整包迁进 APK，dex 里加了 `com.huluxia.compressor.HlxRequestSign` 壳 + `SignBridge`（本地 8130 端口签名服务）。PHP 侧 `jn_post_create()` 把待签串发给本地桥，拿回官方算法的 sign 再去 `post/create`，**设备内实测发帖成功进审核**（返回 `code 201` + postID）
- **接口版本踩坑记录**：`post/create/ANDROID/4.2.6` 无论怎么签都回 `104 参数异常`；换成 `4.1.8`（`4.2.2` 亦可）并补齐 `voice/patcha/user_ids/remindTopics/is_app_link=3/type=0/is_app_post=0` 才通。缺 `voice` 报「没有权限使用图文混编功能」，`is_app_post=1` 报「没有权限发表资源帖子」
- **新增「发帖」页（newpost.php）** 与 **「签名诊断」（signsvc.php）**：面板里直接进；纯网页版会明确提示没有原生库、只生成文案
- **老页面 500 清零**：`login2.php`/`stjlsc.php` 的 `setrawcookie` 到期时间超过 99xx 年，PHP 8 直接抛 ValueError → 收成 30 天；`scjqr2.php` 的 `fopen/fread/fclose` 在数据文件缺失或为空时会拿 false 去当资源 → 全部加保护；`xiaojnjk.php` 等 5 个机器人管理页在数据文件为空时会跑进业务逻辑 → 数据守卫要求文件非空，缺数据给提示页
- **验证码不再 500**：`verifycode.php` 原来依赖 GD 扩展，APK 内置的 PHP 没编 GD → 改成直接输出 SVG 验证码，浏览器 `<img>` 照常显示
- **全站逐页实跑**：197 个 PHP 页在 MuMu（Android 15，x86_64）里用真实 HTTP + 完整登录态逐页请求，**无 4xx/5xx、无 PHP 致命错误、无空白页**；只有 6 个纯 include/API 文件（`cfg2/ui/jn_compat/hlx2/lz/upl`）本来就不输出页面，且都不在导航里

## v2.4.6 更新

- **全站脚本报错清零**：老页面 `mdui is not defined` 的根因是引用 `./js/mdui.min.js`（真实路径在 `themes/js/`）以及把 mdui 脚本写在 `</body>` 之后，已补文件并统一提到 `<head>`
- **老页面空引用垫片**：模板里 `getElementById('switch-theme'/'example-4').addEventListener` 常在元素还没进 DOM 时执行，直接抛 TypeError 会打断整页脚本。新增独立 `jn_shim()`，返回占位元素记录监听、DOM 就绪后转绑真实元素，报错消失且深色切换真的生效；`indeterminate-demo2` 同类空引用一并覆盖
- **jQuery 旧用法**：`jQuery(window).load(fn)` 在 jQuery 3 已移除，4 个批量管理页改为 `.on('load', fn)`
- **裂图兜底修复**：`jn_img_fallback()` 修正被误改的结构；收藏页 `img` 无 `src` 时的 `indexOf` 报错加空值保护
- **失效组件清理**：`box2.php` 指向不存在容器的 `mdui.Tab` / `mdui-drawer` 加保护，社区页失效的第三方统计脚本移除
- **图片全部本地化**：`cz.php`、`tool_old.php` 的失效外链图换成站内图

## v2.4.5 更新

- **签到状态不再错报**：官方 `user/info` 没有可靠的今日签到字段，签到成功即写本机记录（`data/sign.json` + `jn_sign` cookie 双份），主页优先读接口字段、缺失时读本地记录
- **签到节奏可自定义**：签到页新增「固定间隔秒 + 随机追加 0~N 秒」，localStorage 记忆，等待期显示「下一个：N/32 · x.x 秒后开始」，停止按钮在等待期同样有效
- **面板不再缺斤少两**：一言、批量水帖、AI 写内容、送葫芦、旧工具目录、旧控制面板、源码提到首页卡片（16 张）
- **顶栏去重**：顶栏只留「面板」，与面板重复的入口移除
- **AI 写内容（ai.php）**：可填写任何 OpenAI 兼容接口（OpenAI / DeepSeek / 通义 / Kimi / one-api），Key 只存本机 `data/ai.json`；没配 Key 时走 60 条内置日常语料
- **批量水帖（water.php）**：重写为「条数 + 风格 → 生成 → 逐条复制」，附图文帖编辑（标题 / 正文 / 多图预览 / 一键复制）与 st1-st4 四种老格式入口
- **一言（yy.php）**：接 `v1.hitokoto.cn` 五分类，可换一句、可复制，接口挂了回退内置语料
- **源码页（src.php）**：不再 302 跳出站外，改为站内落地页

## 功能

| 模块 | 说明 |
| --- | --- |
| 登录 | 账号密码登录；验证码登录依赖官方客户端滑块票据，网页端已如实标注不可用 |
| 签到 | 32 个可签板块（活动类板块已排除），点击即时反馈、可中途停止、断点续签、逐板块日志、间隔可自定义，签到结果回写主页状态 |
| 社区 | 板块列表、帖子列表、帖子详情（正文图文 + 楼层 + 分页）、回复 |
| 消息 | 回复我的 / 系统通知 / 赞与关注三个独立入口，点哪条进哪个帖子或用户 |
| 收藏 / 关注 | 收藏分组、关注列表、粉丝列表，支持下拉加载更多 |
| 账号管理 | 单账号保存、批量登录、一键切换、退出二次确认 |
| AI 写内容 | 接自己的 OpenAI 兼容模型，按风格批量生成「像真人随手发」的帖子文案 |
| 批量水帖 | 生成文案 + 逐条复制，配套 st1-st4 四种老格式 |
| 一言 | 公共一言接口 + 内置语料兜底 |
| 旧工具 | 68 个可独立打开的入口 |
| 首次引导 | 顶栏可左右滑的一次性教学（遮罩 + 手势动画 + 自动演示两轮，无可滑内容时自动不显示） |

## 目录结构

```
site/                整站源码（放到任意 PHP 7.4+ 站点根目录即可运行）
  jn_core.php        统一内核：登录态归一、导航条、首次引导、脚本垫片、图片兜底、接口封装、签到记录、文案生成
  ui.php             统一设计系统（深色 + 手绘线性 SVG 图标 + 卡片组件）
  tool.php           面板首页（16 张功能卡片）
  community.php      社区（帖子列表）
  post.php           帖子详情（重写版，兼容 post_id/pid/id）
  plate.php          板块
  signin.php         一键签到（即时反馈 + 逐板块日志 + 自定义间隔 + 状态回写）
  message2.php       消息中心
  accounts.php       账号管理（单个 / 批量登录 / 切换）
  water.php          批量水帖（生成 + 复制 + 图文编辑）
  ai.php             AI 写内容（OpenAI 兼容配置 + 生成器）
  yy.php             一言
  src.php            源码落地页（指向本仓库）
  oldtools.php       旧工具导航（68 个入口）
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

## 修复记录

**v2.4.6**
- 全站 `mdui is not defined`：补 `js/mdui.min.js` 并统一在 `<head>` 加载
- 老页面 `addEventListener` / `indeterminate` 空引用：独立 `jn_shim()` 全站注入，占位元素 + DOM 就绪转绑
- jQuery 3 已移除的 `$(window).load(fn)`：4 个批量管理页改为 `.on('load', fn)`
- 收藏页 `img` 无 src 的 `indexOf` 崩溃、`box2` 失效 `mdui.Tab`/`mdui-drawer`、社区页失效统计脚本
- `cz.php` / `tool_old.php` 失效外链图换站内图，全站裂图归零
- 验收：85 页全量重跑，HTTP 全 200、无 JS 报错、无坏图、无「未登录/缺参数/Fatal」

**v2.4.5**
- 签到成功但主页仍显示未签到：新增本机签到记录（`data/sign.json` + `jn_sign` cookie）
- 签到节奏自定义：固定间隔 + 随机追加，localStorage 记忆，等待期可停止
- 面板补全入口（一言 / 批量水帖 / AI 写内容 / 送葫芦 / 旧工具目录 / 旧控制面板 / 源码），顶栏去重
- 新增 `ai.php`、重写 `water.php`（原破页点了恒跳登录）、重写 `yy.php`（原空壳）、`src.php` 改站内落地页
- 移除「唤起官方 App」跳板（用户确认网页端打不开，全部按钮删除）

**v2.4.4**
- 签到排除活动类板块：`三楼活动`（id 94）与 `3楼活动`（id 33）不是可签板块，已剔除，计数 34 → 32

**v2.4.3**
- 签到页点击无反应：`CATS` 用字符串映射当数组取 `id` 导致 PHP Fatal，改为键值遍历
- 社区/收藏/关注「未登录 / 缺少 user_id」：`jn_auth_bridge()` 把 cookie 的 `_key`、`uid` 回填到 `$_GET/$_POST`
- 帖子详情打不开：老页只认 `pid`，重写为兼容 `post_id/pid/postid/id`
- 关注/粉丝列表空白：`$src` 顺序问题
- 下拉加载更多失效：7 个页面写成不存在的 `/api/hlx2.php`，改回 `hlx2.php`
- 顶栏首次引导、纯接口页清理、裂图兜底、缺失资源补齐、图标黑底抠成圆形透明

## 验收

85 个导航内页面用 Chromium（安卓 UA 412×860、注入登录 cookie）逐页打开，检查 HTTP 状态、可见文字、坏图、控制台错误、错误文案（未登录/缺参数/Fatal）。

结果：**0 异常** —— 全 200、无空白页、无「未登录/缺参数」错误页、无坏图、无 JS 报错。

关键流程实测：签到 32/32 成功 → 回主页显示「今日已签到」；签到间隔 0.8s + 随机 0.4s 生效且重载保留；面板 16 张卡片逐个打开均有内容；AI 未配 Key 时本地语料生成 3 条正常；水帖生成 5 条正常；一言接口返回内容。

## 已知限制

- 腾讯滑块（appId 2054854677）无法纯脚本通过，验证码登录需人工划一次，网页端已标注。
- 发帖 / 评论 / 送葫芦 / 转移积分等写接口的原生签名未还原（`post/create` 参数齐备、sign 通过但恒返回 104「参数异常」，卡在 `detail`/`patcha` 原生加密对），相关页面会失败；「批量水帖」因此只做生成 + 复制。
- 部分老工具页把 cookie 里的 `key` 当密码用（语义冲突），这类写操作永远失败，属历史遗留。

## 致谢

- 接口修复思路来自社区对 `libcompressor.so` 的分析与多版本探测
- 二版前端原作者 @奇妙な美術館

## License

见 LICENSE（GPLv2）。

# 小Jn 葫芦侠工具箱（融合版）

葫芦侠三楼（floor.huluxia.com）的个人工具站：**云端版全量页面 + 三版社区前端**合并成一个站点，既能当网页跑，也能打包成安卓 App（内置 PHP 服务器 + WebView）。

> 仅用于个人账号的浏览与自动化，不含广告、诱导关注、拉新或任何盈利手段。请遵守平台规则，风险自负。

## v2.9.1 · 一言位置换成葫芦乞讨

- 面板九宫格里「一言 · 随机一句话」那个位置，换成 **葫芦乞讨 / 发帖讨 + 捞热帖**，进面板两步开讨。
- 社区页那格保留，两处进的是同一页；`yy.php` 没删，走「旧工具目录」照样翻得到。

## v2.9.0 · 评论 / 点赞 / 指定评论回复

- **帖子评论能真发了**：v2.8.0 说「评论只认官方客户端签名」是错的。正确配方是纯 md5：`md5("_key{key}comment_id{cid}device_code{dev}images{imgs}post_id{pid}text{text}" + fa1c28a5b62e79c3e63d9030b6142e4b)`，字段按字典序、值原样拼、不带分隔符。帖子页底部评论框，发完自动刷新。
- **指定评论回复**：每条评论右边一个「回复」，点了输入框上方出现「回 @某某 的评论」，`comment_id` 换成目标评论 ID，挂在那条评论下面，列表里带引用。
- **点赞**：`post/praise/ANDROID/2.1`，`sign = md5("post_id{pid}" + cPqz…盐)`；点过显示「已赞」，重复点官方回「喝口茶，休息一会~」。取消点赞没端点（`praise/destroy` 2.0/2.1 全 404）。
- **接口备忘**：帖子评论列表就在 `post/detail` 的 `comments` 里（带 `refComment`/`praise`/`seq`），翻页 `page_no`；`/comment/create/list` 是「某人发过的评论」，不是评论区。

## v2.8.0 · 葫芦乞讨回来

- 新 UI 里丢掉的「葫芦乞讨」入口补回来，做成两件事：**发一条乞讨帖**（走原生签名 `post/create`，实测能发出去，发完给帖子链接）+ **挑热帖去讨**（按板块捞最新帖，看回复/浏览，一键复制话术、一键开帖）。
- 自动评论改成半自动：`comment/create` 只认官方客户端算的签名串，三枚盐、多组字段、多版本、以及壳里原生库现算签名都被回「评论发送失败,参数异常」，网页/壳里发不出去。
- 记一笔接口事实：`post/destroy` 要 `ANDROID/2.0`（4.1.8 返回异常）。

## v2.7.7 · 瘦身 47%（42.9MB → 22.8MB）

- 砍掉 `libicudata.so.79`（32MB，压缩后 12.2MB）：ICU 的国际化数据，只有 `intl` 才读，197 个页面一行没用过。换成 16KB 替身 .so，只导出 `icudt79_dat` 让 ICU 库能加载，数据块不装。
- 站点资源 21MB → 11MB：`images/logo.png`（2896×2896、2.1MB，只当导航小图标）缩到 640 宽转 webp 33KB；`hm.jpg`→39KB、`xiaogz .png`→72KB、`about-us.png`→92KB、`ouh.jpg`→69KB；删 `*.map`、`.eot`/SVG 字体、重复 Roboto woff、无人引用的图。
- 去卡顿：卡片上 6 处 `backdrop-filter` 毛玻璃全去掉，背景 `background-attachment:fixed` 去掉（滚动整页重绘）。首次解压从 ~87MB 降到 ~55MB。

## v2.7.6 · 修热更新点击无反应 / APK 下不了 / AI 写内容也能一键发布

- 热更新点了没反应：`confirm()` 在 WebView 里恒 false，`if (!confirm()) return` 等于自己取消。新增 `window.jnAsk()` 回调式确认。
- APK 下不了：壳里补 `HlxDownloadListener`，走系统下载管理器；「下载新 APK」直连 CDN。
- AI 写内容页每条结果都能「一键发布」，走新的 `pubpost.php`（APK 内原生签名），可选板块、就地显示结果和重试。
- 一键水帖按钮加了「发布中…」锁定、就地状态行、`_post_id` 认领、板块下拉；生成文案前把编辑器内容存 sessionStorage，刷新不丢。

## v2.7.6 · 修热更新点击无反应 / APK 下不了

- 热更新点了没反应：`confirm()` 在 WebView 里恒为 false（壳没实现 onJsConfirm，页面垫片也返回 false），`if (!confirm()) return` 等于点了就自己取消。新增 `window.jnAsk(msg, onOk, okText)` 回调式确认，热更新改用它。
- APK 下不了：壳里补了 `HlxDownloadListener`，`onDownloadStart` 走系统下载管理器存到「下载」目录（失败退浏览器）；「下载新 APK」改直连 CDN。
- 这版动了 APK 壳，得装新包；装完热更新才会弹确认框并出进度。

## v2.7.4 · 开屏只在第一次打开时显示

- 开屏页「与谁同行 / 立即开始」以前每次启动都拦一道，现在只在第一次打开时出现，之后直接进面板。
- PHP 端写 `jn_intro=1` cookie（10 年），见过就 302 到 /tool.php；cookie 被清掉时页面里的 JS 再用 localStorage 兜一层。
- 想再看开屏：`/index.php?again=1`。

## v2.7.3 · 修「检查更新」总是报旧版 + 热更新进度条

- 原来读 main 分支的 version.json，被 CDN 缓存卡在 v2.7.0；现在改成「先按 302 取最新 tag → 再按 tag 路径取 version.json」，tag 路径不可变，绕开缓存。
- 取 tag 的两个坑也修了：请求自带 cert.pem 会报 self-signed 证书（改成先用系统证书、失败再不验）；匹配 tag 的正则把 `#` 同时当分隔符和字符类内容，PCRE 报 Unknown modifier（换 `~`）。
- `releases/latest` 的 302 会被多节点缓存来回跳（同一秒里 v2.7.3 / v2.7.2 交替），改成读 `releases.atom` 取最大版本号，连测三次都稳定返回 v2.7.3。
- jsDelivr 镜像链接拼接修正为 `gh/<user>/<repo>@<ref>/<path>`。
- 实测 `update.php?json=1` 返回 `cur 2.7.3 / tag v2.7.3 / has_new 0`。
- 热更新加了进度条：NDJSON 边干边吐，显示百分比 / 已下大小 / 速度 / 剩余秒数，解压与替换阶段也有文案；再配 `?hotprog=1` 轮询兜底。沙盒实测 12.8MB 包 2.6 秒走完全阶段。

## 界面出处（先说清楚）

- 本工具的界面（配色、图标、卡片结构、页面排版）沿用 **滑稽MC** 的「小Jn云端版」，是它的融合版延续；`index.php` 的版权行、`fz.php` 的开发者页都还是滑稽MC 的署名。
- 与《击钹大作战》原作者 **奇妙な美術館** 没有任何关系：没照抄那边的界面，也没用那边的素材。两边唯一的关系是我在隔壁做了个葫芦侠工具，别混一起看。
- 葫芦侠社区的数据和接口归葫芦侠官方所有，这里只做本机查看与自动化。

## 版本

- 站点 / App：**v2.7.7**（2027-01-01）· 瘦身 47%（42.9MB → 22.8MB）+ 去毛玻璃卡顿
- 底座：小Jn云端版（171 个 PHP 页，一页未删）+ 葫芦侠3楼网页版二版前端；站点共 197 个 PHP 页
- App 包名 `com.jn.hlxtool`，minSdk 21 / targetSdk 28，内置 PHP 8 服务，端口 8080
- 页面实测：197 个 PHP 页在 MuMu 模拟器（Android 15 / x86_64）里带登录态逐页真实请求，**0 报错、0 空白、0 致命错误**
- 发帖实测：设备内 `newpost.php` 走原生签名直发 `post/create` 成功进审核（postID 56218471）

## 下载

| 成品 | 说明 | 地址 |
| --- | --- | --- |
| Android APK | v2.7.7，22.8MB（比上版小 20MB），必须装新包 | https://aka.doubaocdn.com/s/nQJIAheMH4 |
| 网页部署包 | 整站源码 zip（5.6MB，含资源；也是热更新用的包） | https://aka.doubaocdn.com/s/4yv9aCbUSs |
| 版本信息 | App 内「检查更新」读的就是这个文件 | [version.json](version.json) |
| 上一版 APK | v2.6.6（强制再签） | https://aka.doubaocdn.com/s/XG12vGVR94 |

## v2.7.0 更新（2027-01-01）

- **多账号一键签**：账号池里每个账号单独登录拿新令牌 → 32 个板块逐个签，串行跑、可停止，底部汇总「成功板块 / 失败 / 经验」。单账号实测 32/32、+160 经验。
- **检查更新**：面板「版本与更新」卡 + `update.php`；读仓库根目录 `version.json`（raw 走 CDN，不吃 API 限流），拿不到退 release API，6 小时缓存 + 旧缓存兜底。
- **免安装热更新**：`update.php` 一点就下载网页包 → 解压到 `files/www_new` → 旧 www 改名备份 → 新目录顶上，失败自动还原。账号数据在 `jn_data`（www 外面），替换不会丢。
- **社区页重做**：老页面里「批量送葫芦 / 评论助手 / 发帖助手」没绑动作、点「活动」会自动弹去别的页面，现在全换成能打开的入口，数据是真的。
- **不再自动跳页**：首页不再 0.3 秒闪一下跳面板；社区页点「空间」不再甩去老详情页。
- **「葫芦侠(APP内)打开」按钮全删。**
- **老页面不再乱跳登录页**：一批页面用 4.1.8 探活接口判登录态，接口报错就 302 去 login.php；统一改 `jn_logged()`，12 个原本 302 的页面全部恢复 200。登录补写 `phone` / `key` 老 cookie。
- **发帖后一键跳转**：拿到 postID 后给「一键打开刚发的帖子」并自动跳 `post.php?post_id=`；水帖面板一键发布也改成跳 App 内帖子页。

## v2.6.9 更新（签到彻底修好：纯 PHP 签名，已实测 32/32）

- **真正的签名算法拿到手**：`sign = md5("cat_id" + 板块id + "time" + 时间 + "cPqzc91RXPJlNiWSPrDpzJjo2YuiImtx").upper()`，POST 请求体送 `sign`、query 送 `cat_id`/`time`（秒或毫秒都受理）
- 之前走「把待签串丢给官方 so 算」的桥是死路：so 返回的不是服务端要的那个 md5，所以 32 个板块一路 104
- 现在纯 PHP 就能算，**不再依赖 APK 里的签名库，网页部署版同样能签**
- 签名方式做成候选 + 自动锁定：盐 1 / 盐 2 / 盐 3 × 秒 / 毫秒 × 原生桥，第一个被受理的写进 `data/signmode.json`，以后所有板块直接用
- 电脑端实测（账号 13800000000）：32 个板块 32 成功、0 失败，共 +160 经验，锁定的方式是 `md51_ms`

## v2.6.8 更新（签到请求形状对齐官方：sign 进 POST 表单体）

- **找到 104「参数异常」的真因**：官方 `module/topic/c.j0(J)` 建请求时，`cat_id`/`time` 走 `a$a.l()`（query），**`sign` 走 `a$a.g()`**——而 `g()` 的实现是 `Method=POST` + 把参数塞进 `request/d` 列表，`http/i` 组装时这个列表进的是 **FormBody**。也就是说官方是 `POST ?cat_id&time`，sign 在请求体里；我们之前把 sign 拼进 query 发 GET，服务端在表单体里找不到 sign，全部回 104
- `jn_signin()` 改成官方形状：`POST https://floor.huluxia.com/user/signin/ANDROID/4.2.6?<公共参数+cat_id+time>`，body `sign=<签名>`；失败再补一发「sign 在 query」的老形状兜底
- `signalg.php` 从「猜算法」改成「猜位置」：同一个签名只改 sign 放哪（体里 / 体+query / 全放体内 / query / 不带 `_key` / 走 4.2.7），6 行结果直接看出官方认哪种
- 顺带复核：官方 UA 就是 `okhttp/3.12.0`，公共参数 `platform/gkey/app_version/versioncode/market_id/device_code/phone_brand_type` 与我们发的一致

## v2.6.7 更新（逐板块签到 / 覆盖安装不丢账号 / 算法探测）

- **逐板块签到回来了**：每个板块单独发一次 `resign=1` 的请求，结果按板块逐条记（成功 / 今日已签过 / 失败原因），不再「签一个就收尾」也不在第一次失败后停住
- **覆盖安装不再丢登录态和账号池**：根因是壳每次升级都 `deleteTree(www)` 再解压，账号和登录态原本存在 `www/data` 里，一起被删。现在 Java 侧解压前先把 `www/data` 整体 `renameTo(files/jn_data)`（在 www 外面），PHP 侧 `jn_data_dir()` 在壳里自动改用 `../jn_data`，网页部署仍是 `./data`
- **新增 `signalg.php`（签到算法探测）**：把 8 种可能的签名串各真发一次给官方（cat_id+time 毫秒/秒、带 `_key`、带 `device_code`、带 `user_id`、带公共参数、POST、4.5.0 路径），逐条打印官方返回，用来定位服务端到底还认哪一种
- 官方 APK 复查：`down.huluxia.net/hlx/huluxia.apk` 仍是 54,947,080 B 的同一版，`/user/signin/ANDROID/4.2.6`、`o.a(Map)` 排序拼 `key+value` → `HlxRequestSign.b()` 都没变；wap.huluxia.com 那套 Nuxt H5 里没有任何签到接口

## v2.6.6 更新（签到可强制再签）

- 签到页显示「今日已签到」时，多了一个 **强制再签一次** 按钮：不管本地状态判断成什么样，都直接带 `resign=1` 向官方再发一次签到请求
- 结果按官方原话呈现，三种区分清楚：**官方受理了**（真签上了，1.2 秒后自动刷新状态）、**官方：今天已经签过了，不能重复签**（官方拒绝，不是我们签上了）、**参数异常 / 其它**（签名或接口层面失败，原话照搬）
- 这个按钮就是为了对付「页面说已签、实际没签」这类状态读错：不用等本地缓存过期，一键就能让官方重新裁决
- 网页版点它只会得到「这个环境没有官方签名库，签不了」，因为原生签名只有 APK 里有

## v2.6.5 更新（签到「网络异常」修复 + 单次签 + 自检）

- **现象**：2.6.4 里点开始，32 个板块全部「失败 · 网络异常」，一个也没签上
- **根因**：签到接口那条分支的响应必须是**纯 JSON**，但 APK 内 `php.ini` 是 `display_errors = On`，签到分支里任何一条 notice / warning / 致命错误都会被打进响应体前面，网页拿到的就不是 JSON → 前端 JSON.parse 失败 → 一律显示「网络异常」（页面本身却能正常打开，因为整页渲染不产生这些输出）
- **修复**：`signin.php?one=` 分支改成「先 `@ini_set('display_errors','0')` + `ob_end_clean()` 清缓冲 → 全程 try/catch(Throwable) → 输出前再清一次缓冲 → `json_encode(..., JSON_INVALID_UTF8_SUBSTITUTE)` 兜底」。任何异常都会变成一条能读的「签到出错：xxx」，不会再退化成「网络异常」
- **签到改成单次**：葫芦侠签到本来每天只算一次，以前却按板块刷 32 次。现在一次成功就收尾（「今天已经签完了 · 连续 N 天」），一次失败也立刻停下并把官方原话留在屏幕上，不再刷出 32 条失败记录
- **新增自检**：签到页底部「自检」＝ `signin.php?probe=1`，一次列出 PHP 版本 / 登录态 / 签名桥可用性 / 签名样本 / 今日是否已签 / 连续天数。再出问题截图这一页就能定位到具体哪一步
- **前端容错**：`fetch` 改成先读文本再 `JSON.parse`，解析失败时把服务端真实返回的前 120 字直接显示出来（以前只会说「网络异常」）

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

## v2.7.8 · 点更新下载 APK 没反应 → 改走外部浏览器
- 壳里 `HlxDownloadListener.onDownloadStart` 改为**先丢给系统浏览器**（`ACTION_VIEW` + `NEW_TASK`），由浏览器下载 APK；只有没有浏览器时才退回 DownloadManager 兜底。
- 之前的实现是 DownloadManager 优先、异常才跳浏览器，安卓上这条下载常被系统拦掉，表现就是「点了没反应」。
- 动的是壳，必须装新 APK；网页包换不掉。

## v2.7.9 · 别人头像进自己主页 / 关注不了
- 登录态桥接不再把链接里的 `uid` 顶掉：带 `uid`、`userID` 时一律以链接为准，只有都没带才补当前账号。
- `user.php` 整个重做（新设计系统）：谁的主页就显示谁，关注/粉丝/帖子/回复/收藏可点，关注按钮改成原生 fetch，失败会显示服务端原话。
- 关注/取关签名：`md5("time<ms>user_id<目标ID>" + fa1c28…234b)`；登录那枚盐不通用。
- 帖子页作者头像、回复头像都可点进对应主页。
- 顺手修了 `reply.php` 里一处写坏的 `href=""` 引号。


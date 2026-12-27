# 小Jn 葫芦侠云端版

葫芦侠三楼工具站的云端版 PHP 实现：账号密码 / 手机验证码登录、全板块自动签到、板块与帖子相关接口封装。

> 本项目只做接口封装与个人账号自动化，不含任何广告、诱导关注、拉新或盈利手段。请仅用于自己的账号，遵守平台规则。

## 接口现状（2026-12）

葫芦侠客户端从 4.2.4 起对接口做了两处改动，导致老项目整体失效：

1. **老版本通道关闭**：4.0 / 2.x 的大部分业务路径直接返回 `{"code":104,"msg":"老版本通道已关闭"}`。
2. **返回内容加密**：4.2.4+ 的 `post/*`、`comment/*`、`friendship/*` 等接口返回 AES 密文。

本次修复解决了登录与签到链路，核心是还原了请求签名（sign）：

```
sign = md5( 按 key 字典序拼接的 key+value 串 + salt )
salt = dc9ae0b1c8bae7ccf421cd1607bc3b14
```

salt 提取自 4.3.0.7.1 版 `lib/x86_64/libcompressor.so` 的字符串常量。value 只做 trim()，不做 URL 编码。

## 目录

```
src/
  hlx.php          核心请求层：公共参数、签名、登录、签到、板块、订阅、验证码
  autoqd.php       一键全板块签到（纯文本输出，适合计划任务）
  signin.php       网页版签到入口
  vcode.php        手机号 + 验证码登录页（内置腾讯滑块）
  vcode_send.php   发码代理
  vcode_login.php  验证码登录落地，写入 ekey/uid cookie
docs/
  接口逆向笔记.md   参数表、签名算法、错误码语义、各路径可用版本
```

`src/` 里的文件覆盖到站点根目录即可直接运行（依赖 PHP 7.4+ 的 curl / openssl / json 扩展）。

## 用法

一键签到（密码方式）：

```
https://你的站点/autoqd.php?phone=手机号&key=密码
```

复用登录态：

```
https://你的站点/autoqd.php?ekey=登录key&uid=用户ID
```

可选参数：`follow=1` 额外尝试把未关注板块关注上（葫芦侠只对部分板块生效，默认关闭）。

签到覆盖的是全量板块表（接口列表 + `HLX_FALLBACK_CATS` 内置表），所以没关注的板块同样会签到；万一某个板块因"未关注"被拦，会自动关注后重试一次。

## 各接口可用版本

| 用途 | 路径 | 备注 |
| --- | --- | --- |
| 登录 | `/account/login/ANDROID/4.2.6` | 4.2.4 同样可用，代码里自动回退 |
| 签到 | `/user/signin/ANDROID/4.2.4` | 4.2.6 会返回"参数异常" |
| 板块列表 | `/category/list/ANDROID/4.2.3` | 明文，含 isSubscribe |
| 关注板块 | `/category/subscibe/ANDROID/2.0` | 老通道仍可用，cat_ids 支持逗号分隔 |
| 验证码发码 | `/vcode/send/ANDROID/4.0` | 必须带腾讯滑块 ticket |
| 明文数据通道 | 4.1.8 | `post/list`、`post/detail`、`comment/*` 等 |

## 已知限制

- 短信验证码与请求的 device_code 绑定，且同一号码有当日发送次数上限。
- 腾讯滑块（appId 2054854677）无法纯脚本通过，需人工划一次拿 ticket。
- 抢楼 / 送葫芦 / 互粉 / 发帖 / 评论等 4.2.4 加密接口尚未迁移。

## 发布

- Android 版：WebView 壳 APK，内置服务器地址设置页，需填写自己部署的站点地址
- Web 版：整站 PHP 源码压缩包，解压后覆盖到站点根目录

两个成品均以 Release 附件形式发布。

## License

见 LICENSE。

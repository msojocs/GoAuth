# GoAuth
这是一个通过小程序实现微信登录功能的东西

前有`weauth`，不过因为最近的疫情在家闲得慌，就高仿了一下

> [!WARNING]
> 旧版 `domain@sk` / `userinfo` 回调协议已停用。个人小程序无法获取小程序码；实际部署需使用有该权限的小程序。

# 接入 GoAuth v2

所有接口使用 HTTPS、表单格式的 POST 和 JSON 响应。GoAuth 不再回调接入站点。

1. 站点后端向 `/v2/qrcode` 提交站点域名 `site`，收到二维码图片 `qrcode`、扫码标识 `scene` 和独立的领取凭据 `poll`。只将二维码图片发给浏览器；将 `scene`、`poll` 绑定到发起扫码的浏览器会话并保存在站点后端。
2. 小程序扫描后通过 `/v2/site` 查询 `scene` 对应的站点。用户确认时，小程序向 `/v2/authorize` 提交 `scene` 和 `wx.login` 得到的临时 `code`。GoAuth 调用微信 `jscode2session` 获取可信 `openid`，不接收小程序提供的用户资料作为身份。
3. 站点后端向 `/v2/result` 提交 `scene` 和 `poll`。`code: 202` 表示尚未确认，`code: 200` 表示已确认。相同请求加 `claim=1` 可领取 `app_id` 和 `openid`，领取仅成功一次；`code: 410` 表示不可用、过期或已消费。站点应先确认仍是发起扫码时的同一浏览器与账号会话，再领取结果。

扫码请求只保留两分钟。不要把领取凭据放进 URL、浏览器、小程序或日志。`site` 用于在小程序上展示，用户仍应只扫描自己浏览器上显示的二维码。

# 部署

- `phpApp`：使用支持 cURL 和 APCu 的 PHP，配置 `config/config.php` 的 `APP_ID`、`APP_SECRET`。将 `phpApp` 作为站点根目录，未命中实际文件的请求须路由至 `index.php`。同一扫码流程的请求必须共享同一个 APCu 池，不能跨独立 PHP 池或副本使用。建议对公开二维码接口限流。
- `WxApp`：将 `project.config.json` 的 `appid` 和 `pages/index/index.js` 的 `apiBase` 改为对应小程序和 HTTPS 服务，并在微信后台配置请求域名。须重新发布小程序。
- `Demo`：仅保留历史文件，旧演示接口已停用。不要部署到生产。

# 打赏支持~
厚颜无耻 ╮(╯▽╰)╭

| 支付宝 | 微信 |
| ------- | ----- |
|![支付宝打赏](https://raw.githubusercontent.com/msojocs/GoAuth/master/pic/AliPay.jpg)|![微信打赏](https://raw.githubusercontent.com/msojocs/GoAuth/master/pic/WeChat.png)|

----
结束

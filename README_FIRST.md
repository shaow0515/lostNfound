# TULFMS — Lost Item Reporting Management

可运行的 PHP 学习／演示项目。运行环境：Laragon、PHP 8.3+、MySQL。

## 最快运行方法（Windows / Laragon）

1. 如果 `C:\laragon\www\tulfms` 目前只是你刚才安装 ORM 的空项目，可以先把它改名为 `tulfms_old`，再把 ZIP 里的整个 `tulfms` 文件夹解压到 `C:\laragon\www\`。如果里面已有你或队友的代码，请保留该代码，先用独立目录测试此项目。
2. 打开 Laragon，点击 **Start All**，确认 MySQL 正在运行。
3. 在 Laragon 的 **Terminal** 输入：

   ```bat
   cd C:\laragon\www\tulfms
   SETUP.bat
   ```

4. 看到 `Setup complete` 后，按任意键结束设置，然后输入：

   ```bat
   START.bat
   ```

5. 保持 Terminal 开着，在浏览器打开 **http://127.0.0.1:8000**。
6. 选择 **Demo Student A** 或 **Demo Student B**，点击 **Enter demo**。

项目包已包含 `vendor` 依赖，不需要重新安装 ORM。ZIP 内的 Composer 锁定文件按 PHP 8.3.37 解析。若自行删除 vendor，才需要执行 `composer install`。

**数据库默认设置：** `127.0.0.1:3306`、数据库 `tulfms`、用户 `root`、密码空白。如果你的 Laragon 资料不同，首次执行设置后编辑 `config/local.php` 内的 `database` 部分，再执行 `SETUP.bat`。没有预设创建成功，也不会绕过数据库密码。

首次设置会创建数据库、三个本模块的数据表和六条样本报告；再次执行会保留已有记录。模块表名使用 `lost_` 前缀。设置脚本不会删除或清空现有表，也不会自动迁移不兼容的旧表。

## 已实现的功能

- 提交失物报告：名称、类别、描述、遗失地点、日期。
- 上传、替换、移除一张 JPG / PNG / WebP 照片（最大 2 MB）。
- 搜索校园公开报告，按类别筛选，分页。
- 查看个人报告和历史，按 Open / Withdrawn 筛选。
- 编辑自己的 Open 报告。
- 撤回自己的报告，填写原因，保留历史。
- 状态只有 **Open** 和 **Withdrawn**。自动匹配、找回确认和领取结果不在本模块中。
- 提供有 Bearer 密钥保护的 Lost Reports REST API。
- 提供真实 HTTP User API 客户端，并在演示模式使用明确标示的样本资料。

**模块边界：** 此包不实现队友的正式注册登录、Found Item、Matching、Ownership Claim、Notification 或 Handover。演示账户是本机测试夹具，不是真实登录。演示模式拒绝非本机来源。

## 文件入口

| 位置 | 用途 |
| --- | --- |
| `public/index.php` | 前端控制器和路由 |
| `app/Controllers/ReportController.php` | 页面请求、持有者权限、事务 |
| `app/Controllers/LostApiController.php` | Lost Reports API |
| `app/Models/` | Eloquent ORM 实体和对象关系 |
| `app/States/` | Open / Withdrawn 状态行为 |
| `app/Services/ReportValidator.php` | 服务器端字段验证 |
| `app/Services/PhotoService.php` | 照片存储和受控读取 |
| `app/Services/UserApiClient.php` | 调用队友的 User API |
| `app/Views/` | 页面模板 |
| `config/local.php` | 首次运行后生成的本机配置及 API 密钥 |
| `database/tulfms.sql` | 全部建库、建表、样本资料 SQL（手动导入用） |
| `docs/TEAM_INTEGRATION.md` | 与队友对接约定 |
| `docs/MANUAL_CHECKS.md` | 手动验证步骤 |

照片保存在 `storage/photos/`，通过控制器读取。不要把 storage 目录开放为静态资源。推荐使用 START.bat，只把 public/ 作为网站根目录。Apache 方案需要启用 mod_rewrite 和 AllowOverride，项目根目录已提供保护规则。不要用 Nginx 直接公开整个项目根目录。

## 与队友对接

请先读 `docs/TEAM_INTEGRATION.md`。需要队友提供实际 User API 地址和响应格式，并统一 PHP session。默认提供的是拟议接口，尚未验证过你队友的服务。不要把演示登录当作已完成的团队集成。

## 常见问题

- **Unknown database / Access denied / Connection refused**：确认 MySQL 已启动，并检查 config/local.php 的端口、账号和密码。
- **Port 8000 already in use**：关闭旧的 START.bat Terminal，或把 START.bat 的端口改成 8001，然后访问对应地址。
- **could not find driver**：在 Laragon 中启用 PHP 的 pdo_mysql。
- **缺少扩展**：启用设置脚本指出的 curl、fileinfo 或 mbstring，再重开 Terminal。
- **Cannot edit / Withdrawn**：撤回后的报告不可编辑。需要时提交新的报告。
- **接口 401**：检查 Authorization: Bearer 密钥。
- **接口 422**：检查是否传入 requestID 或格式正确的 timeStamp。
- **User service unavailable**：真实模式不会悄悄使用假用户，须修复实际服务再重试。

## 来源与课程要求

此项目由 ChatGPT 生成，用于学习、运行和理解，不能标记为你独立编写。你上传的 Assignment Report 模板第 2 页将本作业列为 Yellow / Limited AI，明确限制 AI 生成被评分的 PHP、设计模式实现和 web-service 代码。请按老师允许的用途使用，并完成 AI Usage Disclosure；此包不代表可原样提交的个人作业。

State 模式只是此演示的实现选择；你的团队需要自行确认个人设计模式不重复。本包不附代写的个人报告、核心分析或提交声明。

技术参考：
- https://github.com/illuminate/database
- https://www.php.net/manual/en/features.file-upload.php
- https://www.php.net/manual/en/function.session-set-cookie-params.php
- https://laragon.org/docs/directory-structure

各依赖许可证保留在 vendor 相应目录。

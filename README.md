# Wow~ - 综合 Web 安全漏洞靶场

![GitHub](https://img.shields.io/badge/Web-安全靶场-blue)
![PHP](https://img.shields.io/badge/PHP-7.3.4-purple)
![MySQL](https://img.shields.io/badge/MySQL-5.7.26-green)
![License](https://img.shields.io/badge/License-MIT-yellow)

一个基于PHP和MySQL的Web安全漏洞训练平台，涵盖各种Web安全漏洞类型，专为安全研究人员、开发者和学习者设计。

## 🚀 项目特色

- **🔐 全面覆盖** - 包含10种主流Web安全漏洞类型
- **🛡️ 安全合规** - 内置合规声明，仅供授权测试使用

## 📋 漏洞类型清单

- **SQL注入**
- **XSS跨站脚本**
- **文件上传**
- **CSRF跨站请求伪造**
- **SSRF服务端请求伪造**
- **RCE远程代码执行**
- **文件包含**
- **反序列化**
- **XXE外部实体注入**
- **越权漏洞**

## 🛠️ 环境要求

- **PHP**: 7.3.4 (已在7.3.4 NTS版本测试)
- **MySQL**: 5.7.26 (已在5.7.26版本测试)
- **Web服务器**: Apache/Nginx
- **操作系统**: Windows

## ⚡ 快速开始

### 1. 环境准备

确保你的环境满足以下要求：
- PHP已安装并启用mysqli扩展
- MySQL数据库服务正常运行
- Web服务器配置正确
- 请把网站文件名改为Wow~

### 2. 数据库配置

编辑 `config.php` 文件，配置数据库连接信息：

```php
define("DBHOST", "localhost");    // 数据库地址
define("DBUSER", "root");         // 数据库用户名
define("DBPW", "root");           // 数据库密码
define("DBNAME", "wow_vuln_lab"); // 靶场数据库名
```

### 3. 一键安装

1. 将项目文件放置在Web服务器根目录
2. 访问 `http://your-domain/setup.php`
3. 点击"一键安装"按钮，系统将自动：
   - 创建数据库和所有数据表
   - 初始化测试数据
   - 配置必要的环境

### 4. 开始使用

安装完成后，访问主页即可开始漏洞学习：
- 选择感兴趣的漏洞类型

## 📁 项目结构

```
Wow~/
├── assets/                 # 静态资源
│   └── github.png         # GitHub图标
├── csrf/                  # CSRF漏洞
│   ├── get/               # GET型CSRF
│   ├── post/              # POST型CSRF
│   ├── token/             # Token验证CSRF
│   └── csrf_nav.php       # 导航文件
├── file-include/          # 文件包含漏洞
│   ├── basic/             # 基础文件包含
│   ├── filter-bypass/     # 过滤器绕过
│   ├── log-poisoning/     # 日志投毒
│   ├── remote-include/    # 远程文件包含
│   └── file-include_nav.php
├── privilege/             # 越权漏洞
│   ├── horizontal/        # 水平越权
│   ├── vertical/          # 垂直越权
│   └── privilege_nav.php
├── rce/                   # 远程代码执行
│   ├── basic/             # 基础RCE
│   ├── blacklist/         # 黑名单绕过
│   ├── dynamic-call/      # 动态调用
│   ├── no-params/         # 无参数RCE
│   ├── php-functions/     # PHP函数利用
│   ├── shell-operators/   # 命令执行操作符
│   ├── wildcard/          # 通配符利用
│   └── rce_nav.php
├── sqli/                  # SQL注入
│   ├── less-01/ ~ less-12/ # 12个难度等级
│   ├── waf-bypass/        # WAF绕过
│   └── nav.php
├── ssrf/                  # SSRF漏洞
│   ├── basic/             # 基础SSRF
│   ├── dns-rebind/        # DNS重绑定
│   ├── domain-filter/     # 域名过滤绕过
│   ├── file-read/         # 文件读取
│   ├── gopher/            # Gopher协议利用
│   ├── port-filter/       # 端口过滤绕过
│   ├── protocol-filter/   # 协议过滤绕过
│   ├── redirect/          # 重定向利用
│   └── ssrf_nav.php
├── unserialize/           # 反序列化漏洞
│   ├── basic-unserialize/ # 基础反序列化
│   ├── native-class/      # 原生类利用
│   ├── phar-unserialize/  # PHAR反序列化
│   ├── private-protected/ # 私有属性利用
│   ├── session-unserialize/# Session反序列化
│   ├── string-escape/     # 字符串逃逸
│   ├── wakeup-bypass/     # __wakeup绕过
│   └── unserialize_nav.php
├── upload/                # 文件上传漏洞
│   ├── basic/             # 基础上传
│   ├── double-write/      # 双写绕过
│   ├── image-webshell/    # 图片马
│   ├── mime/              # MIME类型绕过
│   └── upload_nav.php
├── xss/                   # XSS漏洞
│   ├── bypass/            # 绕过技巧
│   ├── cors/              # CORS相关
│   ├── dom/               # DOM型XSS
│   ├── http-header/       # HTTP头注入
│   ├── mxss/              # Mutation XSS
│   ├── reflected/         # 反射型XSS
│   ├── self/              # 自包含XSS
│   ├── stored/            # 存储型XSS
│   ├── svg/               # SVG XSS
│   ├── template/          # 模板注入
│   └── xss_nav.php
├── xxe/                   # XXE漏洞
│   ├── basic/             # 基础XXE
│   ├── blind/             # 盲注XXE
│   └── xxe_nav.php
├── config.php             # 配置文件
├── index.php              # 主页
├── setup.php              # 安装脚本
└── README.md              # 项目说明
```


## ⚠️ 合规声明

**重要提示**：本靶场仅用于合法的安全研究和学习目的。

- ✅ **允许使用**：个人学习、企业内部培训、授权渗透测试
- ❌ **禁止使用**：未经授权的入侵测试、非法攻击活动
- 📜 **遵守法规**：请严格遵守《网络安全法》《数据安全法》等相关法律法规

## 🤝 贡献

我们欢迎任何形式的贡献！

### 贡献内容
- 新的漏洞场景
- 漏洞修复方案
- 文档改进
- Bug修复
- 功能优化

## 📄 许可证

本项目采用 MIT 许可证 - 查看 [LICENSE](LICENSE) 文件了解详情。

## 🙏 致谢

感谢所有为Web安全研究做出贡献的安全研究人员和开发者。

## 📞 联系我

- **邮箱**: 2227056495@qq.com

---

⭐ **如果这个项目对你有帮助，请给个Star支持一下！** ⭐

*最后更新: 2026年4月*

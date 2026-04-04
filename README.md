
**<p align="center">augustdai/hyperf3-captcha</p>**

**<p align="center">Verification code generator based on hyperf3.1 high-performance coroutine framework</p>**

# hyperf3-captcha 
专为 [**hyperf3.1**] (https://hyperf.wiki/3.1/#/) 协程框架设计的灵活可定制验证码组件，用于生成和展示验证码图片。它支持多种验证码类型，包括字符验证码和数学公式验证码。您可以根据需要轻松配置验证码的外观、大小和文字内容。本组件不提供存储机制（如 session、redis、文件等），完全由您自行实现存储和验证机制，使其适应性和灵活性更强。

# 功能特点
- 多种验证码类型：支持字符验证码和数学公式验证码，满足不同的使用场景。

- 灵活配置：提供丰富的配置选项，方便定制验证码的样式、大小和文字内容。

- 高适应性：专为 Hyperf3.1 协程框架打造，可轻松集成到您的项目中。

- 无存储机制：本组件不涉及验证码的存储和验证，完全由您根据实际情况实现，灵活自由。


## 安装
使用 Composer 进行安装：
```bash
composer require augustdai/hyperf3-captcha
```
## 生成config文件
```bash
php bin/hyperf.php vendor:publish augustdai/hyperf3-captcha
```

## 开始
```php

$config = 'default';
$result = $this->captcha->create($config);

// 将验证码的 key 存储到缓存中，设置过期时间
$cacheKey = 'captcha_' . $result['key'];
$this->setCache($cacheKey, $result['key'], $this->captcha->expire);

var_dump($result);

```
var_dump：
```shell
{
    "key": "abc...",
    "img": "data:imageabcd"
}
```

## Preview
![Preview](/image.png)

## 贡献与支持
欢迎贡献代码、提交问题和建议，共同改进本验证码组件，使其更加强大和灵活。如果您在使用过程中遇到任何问题或者需要帮助，请随时联系我们或者提交 Issue。

## 许可证
本项目基于 MIT 许可证 发布，可以自由使用、修改和分发。

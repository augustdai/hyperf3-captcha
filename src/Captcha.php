<?php

namespace Augustdai\HyperfCaptcha;

use Exception;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Typography\FontFactory;
use Intervention\Image\Geometry\Line;
use Intervention\Image\Geometry\Point;
use Hyperf\Filesystem\FilesystemFactory;
use League\Flysystem\FilesystemOperator;
use Hyperf\Context\ApplicationContext;
use Hyperf\Contract\ConfigInterface;

/**
 * @Time 2026/4/3 17:03
 * @author Augustdai
 */
class Captcha
{
    /**
     * @var ImageManager
     */
    protected $imageManager;

    /**
     * @var Image
     */
    protected $canvas;

    protected $image;

    protected FilesystemOperator $files;

    /**
     * @var array
     */
    protected $backgrounds = [];

    /**
     * @var array
     */
    protected $fonts = [];

    /**
     * @var array
     */
    protected $fontColors = [];

    /**
     * @var int
     */
    protected $length = 5;

    /**
     * @var int
     */
    protected $width = 120;

    /**
     * @var int
     */
    protected $height = 36;

    /**
     * @var int
     */
    protected $angle = 15;

    /**
     * @var int
     */
    protected $lines = 3;

    /**
     * 字符組
     * @var string
     */
    protected $characters;

    /**
     * @var array
     */
    protected $text;

    /**
     * @var int
     */
    protected $contrast = 0;

    /**
     * @var int
     */
    protected $quality = 90;

    /**
     * @var int
     */
    protected $sharpen = 0;

    /**
     * @var int
     */
    protected $blur = 0;

    /**
     * @var bool
     */
    protected $bgImage = true;

    /**
     * @var bool
     */
    protected $invert = false;

    /**
     * @var string
     */
    protected $bgColor = '#ffffff';

    /**
     * @var bool
     */
    protected $sensitive = false;

    /**
     * @var bool
     */
    protected $math = false;

    /**
     * @var int
     */
    protected $textLeftPadding = 4;

    /**
     * @var string
     */
    protected $fontsDirectory;

    /**
     * @var int
     */
    public $expire = 60;

    /**
     * @var bool
     */
    protected $encrypt = true;

    /**
     * @var int
     */
    protected $marginTop = 0;

    /**
     * @var array
     */
    protected $config = [];

    /**
     * @var ConfigInterface
     */
    protected ConfigInterface $configHandler;

    /**
     * @param FilesystemFactory $filesystemFactory
     * @param ConfigInterface $configHandler
     */
    public function __construct(FilesystemFactory $filesystemFactory, ConfigInterface $configHandler)
    {
        /** @var FilesystemOperator * 文件管理器 */
        $this->files = $filesystemFactory->get('local');

        /** @var ImageManager * image管理器 */
        $this->imageManager = new ImageManager(new Driver());

        $this->configHandler = $configHandler;
        $this->fontsDirectory = __DIR__ . '/assets/fonts';
    }

    /**
     * 获取配置
     */
    protected function getConfig(): array
    {
        if (empty($this->config)) {
            $this->config = $this->configHandler->get('captcha', []);
        }
        return $this->config;
    }

    /**
     * @param string $config
     * @return void
     */
    protected function configure($config = 'default')
    {
        $captchaConfig = $this->getConfig();
        $config = $captchaConfig[$config] ?? [
            'length'  => 9,
            'width'   => 120,
            'height'  => 36,
            'quality' => 90,
            'math'    => true,
        ];

        if ($config) {
            foreach ($config as $key => $val) {
                $this->{$key} = $val;
            }
        }

        // 设置 characters（从 default 或根级别）
        $this->characters = $this->getConfig()['characters'] ?? ['2', '3', '4', '6', '7', '8', '9', 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'j', 'm', 'n', 'p', 'q', 'r', 't', 'u', 'x', 'y', 'z', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'M', 'N', 'P', 'Q', 'R', 'T', 'U', 'X', 'Y', 'Z'];
    }

    /**
     * 获取目录下所有文件路径（不递归）
     * 替代旧的 files() 方法
     */
    protected function getFilesFromDirectory(string $directory): array
    {
        // 使用原生 PHP 函数获取文件列表，绕过 Flysystem 路径问题
        $files = [];
        $items = scandir($directory);
        if ($items === false) {
            return $files;
        }
        foreach ($items as $item) {
            if ($item !== '.' && $item !== '..') {
                $path = $directory . DIRECTORY_SEPARATOR . $item;
                if (is_file($path)) {
                    $files[] = $path;
                }
            }
        }
        return $files;
    }


    /**
     * Create captcha image
     *
     * @param string $config
     * @param bool $api
     * @return array|mixed
     * @throws Exception
     */
    public function create(string $config = 'default', bool $api = false): mixed
    {
        $this->backgrounds = $this->getFilesFromDirectory(__DIR__ . '/assets/backgrounds');
        $this->fonts = $this->getFilesFromDirectory($this->fontsDirectory);

        $this->fonts = array_values($this->fonts); //reset fonts array index

        // 设置默认 characters（如果尚未设置）
        if (empty($this->characters)) {
            $this->characters = $this->getConfig()['characters'] ?? ['2', '3', '4', '6', '7', '8', '9', 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'j', 'm', 'n', 'p', 'q', 'r', 't', 'u', 'x', 'y', 'z', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'J', 'M', 'N', 'P', 'Q', 'R', 'T', 'U', 'X', 'Y', 'Z'];
        }

        $this->configure($config);

        $generator  = $this->generate();
        $this->text = $generator['value'];


        $this->canvas = $this->imageManager->create($this->width, $this->height);

        if ($this->bgImage) {
            $this->image = $this->imageManager->read($this->background())->resize(
                $this->width,
                $this->height
            );
            $this->canvas->place($this->image, 'top-left');
        } else {
            $this->image = $this->canvas;
            // 填充背景颜色
            $this->image->fill($this->bgColor);
        }

        if ($this->contrast != 0) {
            $this->image->contrast($this->contrast);
        }

        $this->text();
        $this->lines();

        if ($this->sharpen) {
            $this->image->sharpen($this->sharpen);
        }
        if ($this->invert) {
            $this->image->invert();
        }
        if ($this->blur) {
            $this->image->blur($this->blur);
        }

        // Intervention Image 3.x 使用 toString() 获取编码后的数据
        $encodedImage = $this->image->encode();

        return [
            'sensitive' => $generator['sensitive'],
            'key'       => $generator['key'],
            'img'       => 'data:' . $encodedImage->mediaType() . ';base64,' . base64_encode($encodedImage->toString())
        ];
    }

    /**
     * Image backgrounds
     *
     * @return string
     */
    protected function background(): string
    {
        return $this->backgrounds[rand(0, count($this->backgrounds) - 1)];
    }

    /**
     * Generate captcha text
     *
     * @return array
     * @throws Exception
     */
    protected function generate(): array
    {
        $characters = is_string($this->characters) ? str_split($this->characters) : $this->characters;

        $bag = [];

        if ($this->math) {
            $x   = random_int(10, 30);
            $y   = random_int(1, 9);
            $bag = "$x + $y = ";
            $key = $x + $y;
            $key .= '';
        } else {
            for ($i = 0; $i < $this->length; $i++) {
                $char  = $characters[rand(0, count($characters) - 1)];
                $bag[] = $this->sensitive ? $char : mb_strtolower($char, 'UTF-8');
            }
            $key = implode('', $bag);
        }

        return [
            'value'     => $bag,
            'sensitive' => $this->sensitive,
            'key'       => $key
        ];
    }

    /**
     * Writing captcha text
     *
     * @return void
     */
    protected function text(): void
    {
        $marginTop = $this->image->height() / $this->length;
        if ($this->marginTop !== 0) {
            $marginTop = $this->marginTop;
        }

        $text = $this->text;
        if (is_string($text)) {
            $text = str_split($text);
        }

        foreach ($text as $key => $char) {
            $marginLeft = $this->textLeftPadding + ($key * ($this->image->width() - $this->textLeftPadding) / $this->length);

            // Intervention Image 3.x 使用 FontFactory
            $fontFactory = new FontFactory(function ($font) {
                $font->file($this->font());
                $font->size((float) $this->fontSize());
                $font->color($this->fontColor());
                $font->align('left');
                $font->valign('top');
                $font->angle((float) $this->angle());
            });

            $this->image->text($char, (int) $marginLeft, (int) $marginTop, $fontFactory());
        }
    }

    /**
     * Image fonts
     *
     * @return string
     */
    protected function font(): string
    {
        return $this->fonts[rand(0, count($this->fonts) - 1)];
    }

    /**
     * Random font size
     *
     * @return int
     */
    protected function fontSize(): int
    {
        return rand($this->image->height() - 10, $this->image->height());
    }

    /**
     * Random font color
     *
     * @return string
     */
    protected function fontColor(): string
    {
        if (!empty($this->fontColors)) {
            $color = $this->fontColors[rand(0, count($this->fontColors) - 1)];
        } else {
            $color = '#' . str_pad(dechex(mt_rand(0, 0xFFFFFF)), 6, '0', STR_PAD_LEFT);
        }

        return $color;
    }

    /**
     * Angle
     *
     * @return int
     */
    protected function angle(): int
    {
        return rand((-1 * $this->angle), $this->angle);
    }

    /**
     * Random image lines
     *
     * @return Image|ImageManager
     */
    protected function lines()
    {
        for ($i = 0; $i <= $this->lines; $i++) {
            // Intervention Image 3.x 使用 drawLine() 和 Line 对象
            $line = new Line(
                new Point(rand(0, $this->image->width()), rand(0, $this->image->height())),
                new Point(rand(0, $this->image->width()), rand(0, $this->image->height()))
            );
            $line->setBackgroundColor($this->fontColor());
            $this->image->drawLine($line);
        }

        return $this->image;
    }


    /**
     * Returns the md5 short version of the key for cache
     *
     * @param string $key
     * @return string
     */
    protected function get_cache_key(string $key): string
    {
        return 'captcha_' . md5($key);
    }


    /**
     * Generate captcha image source
     *
     * @param string $config
     * @return string
     */
    public function src(string $config = 'default'): string
    {
        return ('captcha/' . $config) . '?' . $this->random(8);
    }

    public function random($length = 16): string
    {
        return (function ($length) {
            $string = '';

            while (($len = strlen($string)) < $length) {
                $size = $length - $len;

                $bytes = random_bytes($size);

                $string .= substr(str_replace(['/', '+', '='], '', base64_encode($bytes)), 0, $size);
            }

            return $string;
        })($length);
    }

    /**
     * 检查是否区分大小写
     */
    public function isSensitive(): bool
    {
        return $this->sensitive;
    }
}

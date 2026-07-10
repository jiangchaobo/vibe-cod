<?php

namespace App\Enums;

/**
 * 审核场景枚举（PHP 8.0 兼容 — 类常量实现）
 */
class AuditScene
{
    public const PORN      = 'porn';
    public const TERRORISM = 'terrorism';
    public const AD        = 'ad';
    public const LIVE      = 'live';
    public const ANTISPAM  = 'antispam';

    /**
     * 获取所有场景值
     */
    public static function all(): array
    {
        return [self::PORN, self::TERRORISM, self::AD, self::LIVE, self::ANTISPAM];
    }

    /**
     * 获取场景中文标签
     */
    public static function label(string $value): string
    {
        $labels = [
            self::PORN      => '色情内容',
            self::TERRORISM => '暴恐涉政',
            self::AD        => '广告检测',
            self::LIVE      => '不良场景',
            self::ANTISPAM  => '文本反垃圾',
        ];

        return $labels[$value] ?? '未知场景';
    }
}

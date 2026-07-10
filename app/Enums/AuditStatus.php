<?php

namespace App\Enums;

/**
 * 审核状态枚举（PHP 8.0 兼容 — 类常量实现）
 */
class AuditStatus
{
    public const PENDING = 'pending';   // 待审核
    public const PASS    = 'pass';      // 审核通过
    public const BLOCK   = 'block';     // 审核不通过/违规
    public const REVIEW  = 'review';    // 人工复核
    public const ERROR   = 'error';     // 审核异常

    /**
     * 获取所有状态值
     */
    public static function all(): array
    {
        return [self::PENDING, self::PASS, self::BLOCK, self::REVIEW, self::ERROR];
    }

    /**
     * 获取状态中文标签
     */
    public static function label(string $value): string
    {
        $labels = [
            self::PENDING => '待审核',
            self::PASS    => '审核通过',
            self::BLOCK   => '违规拦截',
            self::REVIEW  => '人工复核',
            self::ERROR   => '审核异常',
        ];

        return $labels[$value] ?? '未知状态';
    }

    /**
     * 获取状态对应的 CSS Badge 类名
     */
    public static function badgeClass(string $value): string
    {
        $classes = [
            self::PENDING => 'badge-warning',
            self::PASS    => 'badge-success',
            self::BLOCK   => 'badge-danger',
            self::REVIEW  => 'badge-info',
            self::ERROR   => 'badge-secondary',
        ];

        return $classes[$value] ?? 'badge-light';
    }

    /**
     * 获取状态图标
     */
    public static function icon(string $value): string
    {
        $icons = [
            self::PENDING => '⏳',
            self::PASS    => '✅',
            self::BLOCK   => '🚫',
            self::REVIEW  => '🔍',
            self::ERROR   => '❌',
        ];

        return $icons[$value] ?? '❓';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\AuditStatus;

class AuditTask extends Model
{
    protected $fillable = [
        'user_id', 'task_id', 'data_id', 'status', 'suggestion',
        'scenes', 'request_params', 'callback_url', 'seed',
        'requested_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scenes'         => 'array',
            'request_params' => 'array',
            'requested_at'   => 'datetime',
            'completed_at'   => 'datetime',
        ];
    }

    // ==================== 关联 ====================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(AuditImage::class);
    }

    // ==================== Scope ====================

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }

    // ==================== 计算属性 ====================

    public function getStatusEnumAttribute(): string
    {
        $all = AuditStatus::all();
        return in_array($this->status, $all) ? $this->status : AuditStatus::PENDING;
    }

    public function getPassCountAttribute(): int
    {
        return $this->images()->where('status', 'pass')->count();
    }

    public function getBlockCountAttribute(): int
    {
        return $this->images()->where('status', 'block')->count();
    }

    public function getReviewCountAttribute(): int
    {
        return $this->images()->where('status', 'review')->count();
    }

    // ==================== 方法 ====================

    public function markCompleted(): void
    {
        $images = $this->images;

        // 汇总所有图片的审核结果确定任务状态
        if ($images->contains('status', 'block')) {
            $this->status = AuditStatus::BLOCK;
            $this->suggestion = 'block';
        } elseif ($images->contains('status', 'review')) {
            $this->status = AuditStatus::REVIEW;
            $this->suggestion = 'review';
        } elseif ($images->every('status', 'pass')) {
            $this->status = AuditStatus::PASS;
            $this->suggestion = 'pass';
        }

        $this->completed_at = now();
        $this->save();
    }

    public function markError(string $reason = ''): void
    {
        $this->status = AuditStatus::ERROR;
        $this->completed_at = now();
        $this->save();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use App\Enums\AuditStatus;

class AuditImage extends Model
{
    protected $fillable = [
        'audit_task_id', 'image_id', 'original_name', 'file_path',
        'file_url', 'mime_type', 'file_size', 'width', 'height',
        'md5', 'status', 'suggestion', 'label', 'rate',
        'scene_results', 'frames', 'extra',
    ];

    protected function casts(): array
    {
        return [
            'scene_results' => 'array',
            'frames'        => 'array',
            'extra'         => 'array',
            'rate'          => 'decimal:2',
        ];
    }

    // ==================== 关联 ====================

    public function task(): BelongsTo
    {
        return $this->belongsTo(AuditTask::class, 'audit_task_id');
    }

    // ==================== 计算属性 ====================

    public function getStatusEnumAttribute(): string
    {
        $all = AuditStatus::all();
        return in_array($this->status, $all) ? $this->status : AuditStatus::PENDING;
    }

    public function getUrlAttribute(): string
    {
        if ($this->file_url) {
            return $this->file_url;
        }
        return Storage::disk(config('image-audit.upload.disk'))
            ->url($this->file_path);
    }

    public function getThumbUrlAttribute(): string
    {
        return $this->url;
    }

    public function getLabelDisplayAttribute(): string
    {
        $labels = config('image-audit.labels');
        return $labels[$this->label]['label'] ?? ($this->label ?: '—');
    }

    public function getLabelClassAttribute(): string
    {
        $labels = config('image-audit.labels');
        return $labels[$this->label]['class'] ?? 'secondary';
    }

    public function getIsBlockedAttribute(): bool
    {
        return $this->status === AuditStatus::BLOCK;
    }

    public function getIsPassedAttribute(): bool
    {
        return $this->status === AuditStatus::PASS;
    }

    public function getSizeForHumanAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    // ==================== 方法 ====================

    /**
     * 标记审核结果
     */
    public function markResult(string $suggestion, string $label, float $rate, ?array $sceneResults = null): void
    {
        $status = match ($suggestion) {
            'pass'   => AuditStatus::PASS,
            'block'  => AuditStatus::BLOCK,
            'review' => AuditStatus::REVIEW,
            default  => AuditStatus::ERROR,
        };

        $this->update([
            'status'        => $status,
            'suggestion'    => $suggestion,
            'label'         => $label,
            'rate'          => $rate,
            'scene_results' => $sceneResults,
        ]);
    }
}

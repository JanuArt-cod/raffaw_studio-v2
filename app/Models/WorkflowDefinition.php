<?php

namespace App\Models;

use App\Models\WorkflowStage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowDefinition extends Model
{
    protected $fillable = [
        'service_id',
        'name',
        'version',
        'version_label',
        'change_summary',
        'is_active',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(WorkflowStage::class, 'workflow_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function nextMinorVersionLabel(): string
    {
        if (preg_match('/^v(\d+)\.(\d+)$/i', trim((string) $this->version_label), $matches) === 1) {
            $major = (int) $matches[1];
            $minor = (int) $matches[2] + 1;

            return "v{$major}.{$minor}";
        }

        return 'v' . ($this->version + 1) . '.0';
    }
}
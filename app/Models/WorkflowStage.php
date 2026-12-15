<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowStage extends Model
{
    protected $fillable = [
        'workflow_id',
        'name',
        'description',
        'estimated_days',
        'sort_order',
        'is_start',
        'is_final',
    ];

    protected function casts(): array
    {
        return [
            'estimated_days' => 'integer',
            'sort_order' => 'integer',
            'is_start' => 'boolean',
            'is_final' => 'boolean',
        ];
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_id');
    }
}
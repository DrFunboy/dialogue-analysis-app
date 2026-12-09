<?php

namespace App\Models;

use App\Analysis\RuleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

final class RuleOccurrence extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'rule_type' => RuleType::class,
            'criteria' => 'array',
            'evidence' => 'array',
            'severity' => 'integer',
            'occurred_at' => 'immutable_datetime',
            'detected_at' => 'immutable_datetime',
        ];
    }
}

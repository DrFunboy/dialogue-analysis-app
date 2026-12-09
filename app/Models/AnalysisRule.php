<?php

namespace App\Models;

use App\Analysis\RuleType;
use Illuminate\Database\Eloquent\Model;

final class AnalysisRule extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => RuleType::class, 'criteria' => 'array', 'severity' => 'integer', 'enabled' => 'boolean'];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Dialogue extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['result_at' => 'immutable_datetime', 'severity' => 'integer'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(RuleOccurrence::class);
    }

    public function refreshSeverity(): void
    {
        $this->update(['severity' => $this->occurrences()->max('severity')]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ContingencyHistory extends Model
{
    public $timestamps = false;

    protected $table = 'contingency_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['event_at' => 'datetime'];
    }

    public function displayNote(): ?string
    {
        $note = trim((string) $this->note);
        if ($note === '') {
            return null;
        }

        if ($this->source === 'import' && in_array(rtrim(strtolower(Str::ascii($note)), '.'), [
            'contingencia sintetica incorporada mediante importacion controlada',
            'contingencia incorporada mediante importacion controlada',
            'contingencia sintetica registrada por importacion',
            'contingencia registrada por importacion',
        ], true)) {
            return null;
        }

        return $note;
    }

    public function contingency(): BelongsTo
    {
        return $this->belongsTo(Contingency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

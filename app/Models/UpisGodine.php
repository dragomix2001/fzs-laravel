<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpisGodine extends Model
{
    use Auditable, HasFactory;

    protected $table = 'upis_godine';

    protected $fillable = [
        'kandidat_id',
        'godina',
        'pokusaj',
        'tipStudija_id',
        'statusGodine_id',
        'studijskiProgram_id',
        'skolskaGodina_id',
        'datumUpisa',
        'datumPromene',
    ];

    protected $casts = [
        'datumUpisa' => 'datetime',
        'datumPromene' => 'datetime',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusGodine::class, 'statusGodine_id');
    }

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(Kandidat::class, 'kandidat_id');
    }

    public static function uplatiGodinu(int $kandidatId, int $statusGodineId): void
    {
        static::query()
            ->where('kandidat_id', $kandidatId)
            ->where('statusGodine_id', '!=', $statusGodineId)
            ->update([
                'statusGodine_id' => $statusGodineId,
                'datumPromene' => now(),
            ]);
    }
}

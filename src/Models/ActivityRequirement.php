<?php

namespace Platform\Customer\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Symfony\Component\Uid\UuidV7;

/**
 * ActivityRequirement — eine Soll-Zeile einer Tätigkeit: Vorsorgeanlass (arbmedvv) + Art.
 * Temporal: `valid_until` NULL = aktuell; Entfernen setzt valid_until (weichschließen) → Historie bleibt.
 * `source` = Provenienz (manuell / aus Vorlage / aus GBU übernommen = „GBU-belegt").
 */
class ActivityRequirement extends Model
{
    protected $table = 'customer_activity_requirements';

    /** ArbMedVV-Vorsorgearten (Label). */
    public const CARE_TYPE_LABELS = [
        'mandatory' => 'Pflichtvorsorge',
        'offered'   => 'Angebotsvorsorge',
        'request'   => 'Wunschvorsorge',
        'follow_up' => 'Nachgehende Vorsorge',
    ];

    protected $fillable = [
        'uuid',
        'team_id',
        'activity_id',
        'occasion_type',
        'occasion_id',
        'care_type',
        'source',
        'valid_from',
        'valid_until',
        'position',
        'created_by_user_id',
    ];

    protected $casts = [
        'valid_from'  => 'date',
        'valid_until' => 'date',
        'position'    => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                do {
                    $uuid = (string) UuidV7::generate();
                } while (self::where('uuid', $uuid)->exists());
                $model->uuid = $uuid;
            }
            if (empty($model->team_id) && auth()->check()) {
                $model->team_id = auth()->user()->currentTeam?->id;
            }
            if (empty($model->valid_from)) {
                $model->valid_from = Carbon::now()->toDateString();
            }
        });
    }

    public function scopeForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where($this->getTable() . '.team_id', $teamId);
    }

    /** Aktuell gültige Anforderungen (nicht weichgeschlossen). */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('valid_until');
    }

    public function careTypeLabel(): string
    {
        return self::CARE_TYPE_LABELS[$this->care_type] ?? $this->care_type;
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    /** Anlass aus dem Katalog (arbmedvv_occasion) per morphMap. */
    public function occasion(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'occasion_type', 'occasion_id');
    }
}

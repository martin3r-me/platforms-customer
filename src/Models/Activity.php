<?php

namespace Platform\Customer\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Symfony\Component\Uid\UuidV7;

/**
 * Activity (Tätigkeit) — die ZEILE der betrieblichen Soll-Vorsorge-Matrix, je Betrieb.
 * Strukturierte Nachfolge des GBU-Freitexts `work_area`. Gefährdungsbeurteilungen hängen
 * an einer Tätigkeit; deren Gefährdungen (→ arbmedvv-Anlass + Art) ergeben das Vorsorge-Soll.
 * Personen (Employment, occupational) referenzieren die Tätigkeit lose und erben ihr Soll.
 *
 * @ai.description Tätigkeit/Jobprofil eines Betriebs (Zeile der Soll-Vorsorge-Matrix).
 */
class Activity extends Model
{
    protected $table = 'customer_activities';

    protected $fillable = [
        'uuid',
        'team_id',
        'organization_entity_id',
        'name',
        'kldb_code',
        'notes',
        'position',
        'created_by_user_id',
    ];

    protected $casts = [
        'position' => 'integer',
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
        });
    }

    public function scopeForTeam(Builder $query, int $teamId): Builder
    {
        return $query->where($this->getTable() . '.team_id', $teamId);
    }

    /** Gefährdungsbeurteilungen dieser Tätigkeit — deren Gefährdungen ergeben das Soll. */
    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class, 'activity_id');
    }

    /** Vorsorge-Soll (kuratierte Anforderungen, inkl. historisch geschlossene). */
    public function requirements(): HasMany
    {
        return $this->hasMany(ActivityRequirement::class, 'activity_id');
    }

    /** Betrieb = Org-Entity (lose, kein DB-FK). */
    public function organizationEntity(): BelongsTo
    {
        return $this->belongsTo(\Platform\Organization\Models\OrganizationEntity::class, 'organization_entity_id');
    }
}

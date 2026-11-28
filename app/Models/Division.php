<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use App\Models\RoundRobinMatch;
use App\Models\User;

class Division extends Model
{
    use LogsActivity;

    protected $fillable = [
        'competition_event_id',
        'competition_day_id',
        'code',
        'age_band_id',
        'rank_band_id',
        'weight_class_id',
        'sex',
        'label',
        'target_score',
        'running_order',
        'location_label',
        'status',
        'placement_override_mode',
        'combined_into_id',
        'completed_at',
        'completed_by',
        'awarded_places',
        'tournament_format',
        'scoring_method',
        'max_competitors',
        'scoring_locked_by',
        'scoring_locked_at',
        'category_config',
        'planned_start_at',
        'actual_start_at',
        'actual_end_at',
    ];

    protected $casts = [
        'placement_override_mode' => 'boolean',
        'completed_at'            => 'datetime',
        'scoring_locked_at'       => 'datetime',
        'awarded_places'          => 'integer',
        'category_config'         => 'array',
        'planned_start_at'        => 'datetime',
        'actual_start_at'         => 'datetime',
        'actual_end_at'           => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    protected static function booted(): void
    {
        static::saving(function (self $division) {
            // Auto-generate label from bands/sex whenever they change
            if ($division->isDirty(['age_band_id', 'rank_band_id', 'weight_class_id', 'sex'])) {
                // Static caches avoid repeated DB hits when bulk-creating divisions in one request
                static $ageBands = [], $rankBands = [], $weightClasses = [];

                if ($division->age_band_id && ! isset($ageBands[$division->age_band_id])) {
                    $ageBands[$division->age_band_id] = AgeBand::find($division->age_band_id);
                }
                if ($division->rank_band_id && ! isset($rankBands[$division->rank_band_id])) {
                    $rankBands[$division->rank_band_id] = RankBand::find($division->rank_band_id);
                }
                if ($division->weight_class_id && ! isset($weightClasses[$division->weight_class_id])) {
                    $weightClasses[$division->weight_class_id] = WeightClass::find($division->weight_class_id);
                }

                $parts = array_filter([
                    $division->age_band_id     ? $ageBands[$division->age_band_id]?->label           : null,
                    $division->rank_band_id    ? $rankBands[$division->rank_band_id]?->label          : null,
                    $division->weight_class_id ? $weightClasses[$division->weight_class_id]?->full_label : null,
                    match ($division->sex) { 'M' => 'Male', 'F' => 'Female', 'mixed' => 'Mixed', default => null },
                ]);
                if (! empty($parts)) {
                    $division->label = implode(' / ', $parts);
                }
            }

            // Status transitions driven by location assignment
            if ($division->isDirty('location_label')) {
                if ($division->location_label) {
                    if ($division->status === 'pending') {
                        $division->status = 'assigned';
                    }
                } else {
                    if ($division->status === 'assigned') {
                        $division->status = 'pending';
                    }
                }
            }
        });
    }

    /** Loads the signals read by the in_progress attribute. */
    public function scopeWithProgressSignals(Builder $query): void
    {
        $query
            ->withCount([
                'enrolmentEvents as absent_count'  => fn ($q) => $q->where('removed', true),
                'enrolmentEvents as scoring_count' => fn ($q) => $q->where('removed', false)->whereHas('result', fn ($q2) =>
                    $q2->where(fn ($q3) => $q3
                        ->whereNotNull('total_score')
                        ->orWhereNotNull('win_loss')
                        ->orWhere('disqualified', true)
                        ->orWhere('forfeited', true)
                    )
                ),
            ])
            // A bracket counts once a real match is recorded: not just generated, and not a bye
            ->withExists(['roundRobinMatches as has_played_match' => fn ($q) =>
                $q->whereNotNull('home_result')->whereNotNull('away_enrolment_event_id')
            ]);
    }

    // Same signals as the scoring screen, so both agree on what is under way.
    // Query with withProgressSignals() first.
    public function getInProgressAttribute(): bool
    {
        return ! in_array($this->status, ['complete', 'cancelled'])
            && ($this->status === 'running'
                || $this->absent_count > 0
                || $this->scoring_count > 0
                || $this->has_played_match
                || ($this->actual_start_at && ! $this->actual_end_at));
    }

    public function getFullLabelAttribute(): string
    {
        return $this->code ? "{$this->code} — {$this->label}" : $this->label;
    }

    public function competitionEvent(): BelongsTo
    {
        return $this->belongsTo(CompetitionEvent::class);
    }

    public function competitionDay(): BelongsTo
    {
        return $this->belongsTo(CompetitionDay::class);
    }

    public function ageBand(): BelongsTo
    {
        return $this->belongsTo(AgeBand::class);
    }

    public function rankBand(): BelongsTo
    {
        return $this->belongsTo(RankBand::class);
    }

    public function weightClass(): BelongsTo
    {
        return $this->belongsTo(WeightClass::class);
    }

    public function combinedInto(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'combined_into_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function scoringLockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scoring_locked_by');
    }

    public function enrolmentEvents(): HasMany
    {
        return $this->hasMany(EnrolmentEvent::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function activeEnrolmentEvents(): HasMany
    {
        return $this->hasMany(EnrolmentEvent::class)->where('removed', false);
    }

    public function roundRobinMatches(): HasMany
    {
        return $this->hasMany(RoundRobinMatch::class);
    }
}

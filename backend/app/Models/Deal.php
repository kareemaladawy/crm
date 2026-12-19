<?php

namespace App\Models;

use App\Observers\DealObserver;
use App\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(DealObserver::class)]
class Deal extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'value',
        'currency',
        'expected_close_date',
        'pipeline_id',
        'stage_id',
        'outcome',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'expected_close_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new OrganizationScope);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'deal_contact');
    }

    public function stageTransitions(): HasMany
    {
        return $this->hasMany(StageTransition::class)->orderBy('transitioned_at');
    }
}

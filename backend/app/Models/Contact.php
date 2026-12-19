<?php

namespace App\Models;

use App\Observers\ContactObserver;
use App\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

#[ObservedBy(ContactObserver::class)]
class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'full_name',
        'email',
        'phone',
        'company_name',
        'job_title',
        'notes',
        'owner_id',
    ];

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

    public function deals(): BelongsToMany
    {
        return $this->belongsToMany(Deal::class, 'deal_contact');
    }

    public function openDealsCount(): int
    {
        if (! Schema::hasTable('deal_contact')) {
            return 0;
        }

        return $this->deals()->where('outcome', 'open')->count();
    }
}

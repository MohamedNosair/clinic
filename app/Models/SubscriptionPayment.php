<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $recorded_by
 * @property int $amount
 * @property int $months
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property CarbonImmutable $paid_at
 * @property string|null $note
 * @property-read Clinic $clinic
 * @property-read User|null $recorder
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['clinic_id', 'recorded_by', 'amount', 'months', 'starts_on', 'ends_on', 'paid_at', 'note'])]
class SubscriptionPayment extends Model
{
    /** Suggested monthly price, in EGP. */
    public const PRICE_PER_MONTH = 1500;

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'months' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'paid_at' => 'datetime',
        ];
    }
}

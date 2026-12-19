<?php

namespace App\Domain\Chambers\Models;

use App\Domain\Tenancy\BelongsToTenant;
use Database\Factories\ChamberHolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A date the chamber is closed. The date is a local (Asia/Dhaka) calendar date.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $chamber_id
 * @property Carbon $date
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Chamber $chamber
 */
#[Fillable(['chamber_id', 'date', 'reason'])]
#[UseFactory(ChamberHolidayFactory::class)]
class ChamberHoliday extends Model
{
    /** @use HasFactory<ChamberHolidayFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Chamber, $this> */
    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }
}

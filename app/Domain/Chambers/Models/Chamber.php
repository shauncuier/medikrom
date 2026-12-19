<?php

namespace App\Domain\Chambers\Models;

use App\Domain\Chambers\ChamberType;
use App\Domain\Tenancy\BelongsToTenant;
use Database\Factories\ChamberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A place where a doctor sees patients. Archived rather than deleted, because bookings will reference it.
 *
 * @property string $id
 * @property string|null $organization_id
 * @property string|null $practice_doctor_id
 * @property string $name
 * @property ChamberType $type
 * @property string $address
 * @property string $district
 * @property string|null $area
 * @property string|null $serial_phone
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'type', 'address', 'district', 'area', 'serial_phone'])]
#[UseFactory(ChamberFactory::class)]
class Chamber extends Model
{
    /** @use HasFactory<ChamberFactory> */
    use BelongsToTenant, HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => ChamberType::class,
            'archived_at' => 'datetime',
        ];
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** @return HasMany<DoctorChamber, $this> */
    public function doctorChambers(): HasMany
    {
        return $this->hasMany(DoctorChamber::class);
    }

    /** @return HasMany<ChamberHoliday, $this> */
    public function holidays(): HasMany
    {
        return $this->hasMany(ChamberHoliday::class)->orderBy('date');
    }

    /** @param  Builder<self>  $query */
    protected function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }
}

<?php

namespace Tests\Fixtures;

use App\Domain\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property ?string $organization_id
 * @property ?string $practice_doctor_id
 * @property string $name
 * @property int $amount
 */
class TenantProbe extends Model
{
    use BelongsToTenant, HasUuids;

    protected $guarded = [];

    public static function migrate(): void
    {
        (require __DIR__.'/migrations/create_tenant_probes_table.php')->up();
    }
}

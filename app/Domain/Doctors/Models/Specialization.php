<?php

namespace App\Domain\Doctors\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of the fixed specialty list (SpecializationSeeder). Platform reference data.
 *
 * @property string $id
 * @property string $slug
 * @property string $name_en
 * @property string $name_bn
 * @property int $sort_order
 */
#[Fillable(['slug', 'name_en', 'name_bn', 'sort_order'])]
class Specialization extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function name(string $locale): string
    {
        return $locale === 'bn' ? $this->name_bn : $this->name_en;
    }
}

<?php

namespace App\Domain\Tenancy;

use Illuminate\Database\Eloquent\Model;

/**
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($context->inSystemMode()) {
                if (blank($model->getAttribute('organization_id')) && blank($model->getAttribute('practice_doctor_id'))) {
                    throw MissingTenantContext::unownedRow($model::class);
                }

                return;
            }

            $workspace = $context->requireWorkspace($model::class);
            $column = $workspace->type->column();
            $other = $workspace->type === WorkspaceType::Organization ? 'practice_doctor_id' : 'organization_id';
            $current = $model->getAttribute($column);

            if (filled($model->getAttribute($other)) || (filled($current) && $current !== $workspace->id)) {
                throw TenantMismatch::onCreate($model::class, $workspace);
            }

            $model->setAttribute($column, $workspace->id);
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty(['organization_id', 'practice_doctor_id'])) {
                throw TenantMismatch::onUpdate($model::class);
            }
        });
    }
}

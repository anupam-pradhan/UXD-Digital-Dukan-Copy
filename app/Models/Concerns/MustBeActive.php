<?php
// app/Models/Concerns/MustBeActive.php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Apply a default "is_active = true" filter to the model.
 * Includes helper scopes to include or target inactive rows when needed.
 */
class ActiveScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->getTable().'.is_active', true);
    }
}

trait MustBeActive
{
    /**
     * Set to false on a model to opt out globally and use ->active() where needed.
     */
    protected static bool $useActiveGlobalScope = true;

    protected static function bootMustBeActive(): void
    {
        if (static::$useActiveGlobalScope) {
            static::addGlobalScope(new ActiveScope);
        }
    }

    /** Explicitly filter active rows (useful if you opt out of the global scope). */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where($this->getTable().'.is_active', true);
    }

    /** Query only inactive rows (admin/reporting flows). */
    public function scopeInactive(Builder $q): Builder
    {
        return $q->withoutGlobalScope(ActiveScope::class)
                 ->where($this->getTable().'.is_active', false);
    }

    /** Include both active and inactive rows (temporarily disable the global scope). */
    public function scopeWithInactive(Builder $q): Builder
    {
        return $q->withoutGlobalScope(ActiveScope::class);
    }
}

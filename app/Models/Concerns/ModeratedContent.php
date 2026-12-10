<?php

namespace App\Models\Concerns;

use App\Support\SchemaReadiness;
use Illuminate\Database\Eloquent\Builder;

trait ModeratedContent
{
    public function initializeModeratedContent(): void
    {
        if (app(SchemaReadiness::class)->column($this->getTable(), 'moderated_at') && ! array_key_exists('moderated_at', $this->getAttributes())) {
            $this->setAttribute('moderated_at', null);
        }
    }

    protected static function bootModeratedContent(): void
    {
        static::addGlobalScope('moderation', function (Builder $query) {
            if (app(SchemaReadiness::class)->column($query->getModel()->getTable(), 'moderated_at')) {
                $query->whereNull($query->getModel()->qualifyColumn('moderated_at'));
            }
        });
    }
}

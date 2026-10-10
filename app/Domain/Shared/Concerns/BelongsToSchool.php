<?php

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Shared\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function (Model $model) {
            if (empty($model->getAttribute('school_id'))) {
                /** @var CurrentSchool $currentSchool */
                $currentSchool = app(CurrentSchool::class);
                $schoolId = $currentSchool->get();
                if ($schoolId !== null) {
                    $model->setAttribute('school_id', $schoolId);
                }
            }
        });
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function scopeWithoutSchoolScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(SchoolScope::class);
    }
}

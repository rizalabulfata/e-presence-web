<?php

namespace App\Domain\Shared\Scopes;

use App\Domain\Shared\Contracts\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        /** @var CurrentSchool $currentSchool */
        $currentSchool = app(CurrentSchool::class);
        $schoolId = $currentSchool->get();

        if ($schoolId !== null) {
            $builder->where($model->qualifyColumn('school_id'), $schoolId);
        }
    }
}

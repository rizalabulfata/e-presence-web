<?php

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Concerns\BelongsToSchool;
use App\Domain\Shared\Contracts\CurrentSchool;
use App\Domain\Tenancy\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rules\Unique;

/**
 * @property int $id
 * @property int $school_id
 * @property-read School $school
 */
abstract class TenantModel extends Model
{
    use BelongsToSchool, HasFactory;

    protected $guarded = [];

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Build a school-scoped unique validation rule.
     */
    public static function schoolUnique(string $table, string $column, mixed $ignoreId = null): Unique
    {
        $currentSchoolId = app(CurrentSchool::class)->get();

        $rule = (new Unique($table, $column))
            ->where('school_id', $currentSchoolId)
            ->whereNull('deleted_at');

        if ($ignoreId !== null) {
            $rule->ignore($ignoreId);
        }

        return $rule;
    }

    /**
     * Explicit scope to query for a specific school.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForSchool(Builder $query, int $schoolId): Builder
    {
        return $query->withoutSchoolScope()->where('school_id', $schoolId);
    }
}

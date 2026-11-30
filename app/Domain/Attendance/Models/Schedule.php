<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Academic\Models\ClassGroup;
use App\Domain\Academic\Models\Grade;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $school_id
 * @property int|null $grade_id
 * @property int|null $class_group_id
 * @property string $name
 * @property int $day_of_week
 * @property string $checkin_start
 * @property string $checkin_cutoff
 * @property string $checkin_end
 * @property string $checkout_start
 * @property string $checkout_end
 * @property bool $is_active
 * @property-read Grade|null $grade
 * @property-read ClassGroup|null $classGroup
 */
class Schedule extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'day_of_week' => 'integer',
        ];
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function checkinStart(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeTimeString($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function checkinCutoff(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeTimeString($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function checkinEnd(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeTimeString($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function checkoutStart(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeTimeString($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function checkoutEnd(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => self::normalizeTimeString($value),
        );
    }

    public static function normalizeTimeString(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $parts = explode(':', trim($value));
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $s = (int) ($parts[2] ?? 0);

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    /**
     * @return BelongsTo<Grade, $this>
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * @return BelongsTo<ClassGroup, $this>
     */
    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForDay(Builder $query, int $dayOfWeek): Builder
    {
        return $query->where('day_of_week', $dayOfWeek);
    }
}

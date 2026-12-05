<?php

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\Exceptions\CannotDeleteRecordException;

trait PreventsDeletionWithRelations
{
    /**
     * Map of relation method names to human-readable error descriptions.
     * e.g. ['semesters' => 'semester', 'classGroups' => 'rombongan belajar']
     *
     * @return array<string, string>
     */
    abstract public function preventDeleteRelations(): array;

    protected static function bootPreventsDeletionWithRelations(): void
    {
        static::deleting(function ($model) {
            foreach ($model->preventDeleteRelations() as $relation => $label) {
                if (method_exists($model, $relation) && $model->{$relation}()->exists()) {
                    $count = $model->{$relation}()->count();
                    $labelPlural = is_numeric($label) ? $relation : $label;
                    $modelName = method_exists($model, 'getModelLabel') ? $model->getModelLabel() : class_basename($model);

                    throw new CannotDeleteRecordException(
                        $model,
                        $relation,
                        $count,
                        __('admin.errors.cannot_delete_record', [
                            'model' => $modelName,
                            'count' => $count,
                            'relation' => $labelPlural,
                        ])
                    );
                }
            }
        });
    }

    /**
     * Check if the model can be deleted without throwing an exception.
     *
     * @return array{canDelete: bool, reason: ?string}
     */
    public function canBeDeleted(): array
    {
        foreach ($this->preventDeleteRelations() as $relation => $label) {
            if (method_exists($this, $relation) && $this->{$relation}()->exists()) {
                $count = $this->{$relation}()->count();
                $labelPlural = is_numeric($label) ? $relation : $label;
                $modelName = method_exists($this, 'getModelLabel') ? $this->getModelLabel() : class_basename($this);

                return [
                    'canDelete' => false,
                    'reason' => __('admin.errors.cannot_delete_record', [
                        'model' => $modelName,
                        'count' => $count,
                        'relation' => $labelPlural,
                    ]),
                ];
            }
        }

        return [
            'canDelete' => true,
            'reason' => null,
        ];
    }
}

<?php

namespace App\Domain\Communication\Models;

use App\Domain\Roster\Models\Guardian;
use App\Domain\Shared\Concerns\PreventsDeletionWithRelations;
use App\Domain\Shared\Models\TenantModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends TenantModel
{
    use PreventsDeletionWithRelations, SoftDeletes;

    public function preventDeleteRelations(): array
    {
        return [
            'reads' => 'data riwayat pembacaan pengumuman',
        ];
    }

    protected $fillable = [
        'school_id',
        'created_by_user_id',
        'title',
        'content',
        'target_type',
        'target_id',
        'scheduled_at',
        'published_at',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'total_recipients' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
        ];
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function readByGuardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'announcement_reads')
            ->withPivot('read_at');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part2Group extends Model
{
    use HasFactory;

    protected $table = 'part2_groups';

    protected $fillable = [
        'created_by_participant_id',
        'leader_staff_member_id',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'finished_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'created_by_participant_id');
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'leader_staff_member_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            StaffMember::class,
            'part2_group_members',
            'part2_group_id',
            'staff_member_id',
        )->withTimestamps()->orderBy('staff_members.sort')->orderBy('staff_members.id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Part2Response::class);
    }
}

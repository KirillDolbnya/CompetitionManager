<?php

namespace App\Models;

use App\Observers\CompetitionObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([CompetitionObserver::class])]
class Competition extends Model
{
    protected $fillable = [
        'name',
        'description',
        'image_path',
        'file_path',
        'team_file_path',
        'start_at',
        'end_at',
        'cleanup_at'
    ];

    public function coaches(): HasMany
    {
        return $this->hasMany(Coach::class);
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    public function disciplines(): hasMany
    {
        return $this->hasMany(Discipline::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function competitionNotifications(): HasMany
    {
        return $this->hasMany(CompetitionNotification::class, 'competition_id');
    }

    public function vkUser(): HasMany
    {
        return $this->hasMany(VkUser::class, 'competition_id');
    }
}

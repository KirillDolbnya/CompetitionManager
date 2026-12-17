<?php

namespace App\Models;

use App\Enums\VkBotState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VkUser extends Model
{
    protected $fillable = [
        'vk_id',
        'state',
    ];

    protected $casts = [
        'state' => VkBotState::class,
    ];

    public function competitionNotifications(): HasMany
    {
        return $this->hasMany(CompetitionNotification::class, 'vk_user_id');
    }
}

<?php

namespace App\Jobs;

use App\Enums\CompetitionNotificationStatus;
use App\Models\Competition;
use App\Models\CompetitionNotification;
use App\Vk\Builders\KeyboardBuilder;
use App\Vk\VkApiClient;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendCompetitionNotifications implements ShouldQueue, ShouldBeUnique
{
    use Queueable, Dispatchable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private readonly Competition $competition,
    )
    {
    }

    public function uniqueId(): string
    {
        return 'vk-notification-' . $this->competition->id;
    }

    /**
     * Execute the job.
     * @throws \Throwable
     */
    public function handle(
        VkApiClient $vkApiClient,
        KeyboardBuilder $keyboardBuilder,
    ): void
    {
        $competitionId = $this->competition->id;
        $competitionName = $this->competition->name;

        $keyboard = $keyboardBuilder
            ->textButton('Начать', 'start', 'primary')
            ->build();

        CompetitionNotification::query()
            ->where('competition_id', $competitionId)
            ->where('status',CompetitionNotificationStatus::PENDING)
            ->where('sent_at', null)
            ->with('vkUser')
            ->chunkById(100, function ($notifications) use ($competitionName, $keyboard, $vkApiClient) {
                foreach ($notifications as $notification) {
                    $user = $notification->vkUser;

                    try {
                        $vkApiClient->sendMessage(
                            "🏆 Спасибо за участие в «{$competitionName}»! До встречи на следующих стартах.",
                            $user->vk_id,
                            $keyboard
                        );

                        $notification->update([
                            'status' => CompetitionNotificationStatus::SENT,
                            'sent_at' => now(),
                        ]);
                    }catch (\Throwable $exception){
                        $notification->update([
                            'status' => CompetitionNotificationStatus::FAILED,
                        ]);

                        Log::error($exception->getMessage(),[
                            'competition_id' => $notification->competition_id,
                            'vk_user_id' => $user->vk_id,
                        ]);
                    }
                }
            });
    }
}

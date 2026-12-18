<?php

namespace App\Services;

use App\DTO\VkEventDTO;
use App\Exceptions\VkApiException;
use App\Repositories\VkUserRepository;
use App\Vk\Bot;
use App\Vk\Context\DialogContext;
use App\Vk\Middleware\EnsureCompetitionExists;
use App\Vk\StateManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\Log;
use Random\RandomException;

class VkService
{
    public function __construct(
        private readonly VkUserRepository $vkUserRepository,
        private readonly Bot $bot,
    )
    {
    }

    public function handle(VkEventDTO $vkEventDTO): void
    {
        try {
            $vkUser = $this->vkUserRepository->firstOrCreate($vkEventDTO->fromId);

            $context = new DialogContext(
                vkEventDTO: $vkEventDTO,
                user: $vkUser,
            );

            app(Pipeline::class)
                ->send($context)
                ->through([EnsureCompetitionExists::class])
                ->then(function () use ($context) {
                    $stateManager = new StateManager($context);
                    $stateManager->handle();
                });

        }catch (VKApiException $e){
            Log::error('VK API error', [
                'user_id' => $vkEventDTO->fromId,
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'exception' => $e,
            ]);

            try {
                $this->bot->sendMessage('Не удалось обработать запрос. Попробуйте позже', $vkUser->vk_id);
            }catch (VKApiException $e){
                Log::error('Send message', [
                    'user_id' => $vkEventDTO->fromId,
                    'message' => $e->getMessage(),
                    'code' => $e->getCode(),
                    'exception' => $e,
                ]);
            }
        }
    }
}

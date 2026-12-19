<?php

namespace App\Vk\States;

use App\Enums\VkBotState;
use App\Repositories\CoachRepository;
use App\Repositories\VkUserRepository;
use App\Vk\Bot;
use App\Vk\Builders\KeyboardBuilder;
use App\Vk\Builders\OutputBuilder;
use App\Vk\Context\DialogContext;
use App\Vk\StateManager;
use App\Vk\States\Interface\StateInterface;
use App\Vk\States\Traits\HasChunkedSending;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SearchCoachState implements StateInterface
{
    use HasChunkedSending;

    public function __construct(
        private readonly Bot $bot,
        private readonly KeyboardBuilder $keyboardBuilder,
        private readonly OutputBuilder $outputBuilder,
        private readonly CoachRepository $coachRepository,
        private readonly VkUserRepository $vkUserRepository
    )
    {
    }

    /**
     * @throws \Throwable
     */
    public function enter(DialogContext $context, StateManager $stateManager): void
    {
        DB::transaction(function () use ($context, $stateManager) {
            $message = "📝 Введите фио тренера";

            $this->bot->sendMessage(
                $message,
                $context->getUserId(),
                $this->keyboardBuilder
                    ->textButton('◀️ Назад', 'start', 'secondary')
                    ->build(),
            );

            $user = $context->getUser();
            $this->vkUserRepository->editState($user, VkBotState::SEARCH_COACH);
        });
    }

    /**
     * @throws \Throwable
     */
    public function execute(DialogContext $context, StateManager $stateManager): void
    {
        $competition = $context->getCompetition();
        $message = trim($context->getMessage());

        $wordPattern = '[А-ЯЁа-яё]+(?:-[А-ЯЁа-яё]+)*';
        $words = preg_split('/\s+/', trim($message));
        if(count($words) < 2){
            $this->bot->sendMessage('⚠️ Пожалуйста, введите имя и фамилию тренера', $context->getUserId());
            return;
        } elseif (!preg_match("/^{$wordPattern}(?:\s+{$wordPattern})*$/u", trim($message))) {
            $this->bot->sendMessage('⚠️ Не удалось распознать запрос. Пожалуйста, напишите имя и фамилию тренера буквами', $context->getUserId());
            return;
        }

        $coaches = $this->coachRepository->getLikeName($message, $competition->id);
        if ($coaches->isEmpty()){
            $this->bot->sendMessage('⚠️ Тренер не найден, введите имя и фамилию еще раз', $context->getUserId());
            return;
        }

        if ($coaches->count() > 6) {
            $this->bot->sendMessage('⚠️ Введите полное ФИО тренера', $context->getUserId());
            return;
        } elseif($coaches->count() === 1){
            $coach = $coaches->first();
            $players = $this->coachRepository->getPlayersAndRelation($coach->id, $competition->id);
            $callback = $this->getChunkCallback($coach->full_name);

            $this->sendInChunks(
                $this->bot,
                $this->outputBuilder,
                $context->getUserId(),
                $players,
                10,
                $callback,
                $this->keyboardBuilder
                    ->textButton('🔍 Искать тренера', 'search_coach', 'secondary')
                    ->textButton('◀️ Назад', 'start', 'secondary')
                    ->build(),
            );

            $stateManager->changeState(VkBotState::MENU);
        }else{
            $message = '👥 Выберите тренера';
            $keyboard = $this->buildMultipleCoachesKeyboard($coaches);

            $this->bot->sendMessage(
                $message,
                $context->getUserId(),
                $keyboard,
            );

            $stateManager->changeState(vkBotState::SELECT_COACH);
            return;
        }
    }

    private function getChunkCallback(string $coachName): \Closure
    {
        return function (OutputBuilder $output, $chunkOfPlayers, $index) use ($coachName) {
            if ($index === 0) {
                $output->addHead("💼 Тренер: {$coachName}")->addIdent();
            }

            foreach ($chunkOfPlayers as $player) {
                $output->addHead("🏃‍♂️ Спортсмен: {$player->full_name}");
                $output->addList('🏋️‍♂ Категории:', $player->categories, fn($cat) => "{$cat->name}: 📍 доянг {$cat->number}");
                $output->addIdent();
            }
        };
    }

    private function buildMultipleCoachesKeyboard(Collection $coaches): array
    {
        foreach ($coaches as $coach){
            $this->keyboardBuilder
                ->textButton("👤 {$coach->full_name}", "select_coach", 'secondary', ["coach_id" => $coach->id])
                ->row();
        }

        return $this->keyboardBuilder->build(true);
    }
}

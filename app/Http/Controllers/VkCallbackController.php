<?php

namespace App\Http\Controllers;

use App\DTO\VkEventDTO;
use App\Services\VkService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VkCallbackController extends Controller
{
    public function __construct(
        private readonly string $confirmation
    )
    {
    }

    public function handle(Request $request, VkService $vkService): Response
    {
        if (isset($request->all()['type']) && $request->all()['type'] === 'confirmation') {
            return response($this->confirmation,200)->header('Content-Type', 'text/plain');
        }

        $vkRequest = $request->all();

        if (isset($vkRequest['type']) && $vkRequest['type'] === 'message_new') {
            $vkObjectMessage = !empty($vkRequest['object']['message']) ? $vkRequest['object']['message'] : null;

            if ($vkObjectMessage !== null) {
                $fromId = $vkObjectMessage['from_id'] ?? null;
                $peerId = $vkObjectMessage['peer_id'] ?? null;
                $text = $vkObjectMessage['text'] ?? null;
                $payload = isset($vkObjectMessage['payload']) ? json_decode($vkObjectMessage['payload'], true) : null;

                if ($fromId !== null && $peerId !== null) {
                    $eventDto = new VkEventDto($fromId, $peerId, $text, $payload);

                    $vkService->handle($eventDto);
                }
            }
        }

        return response('ok', 200);
    }
}

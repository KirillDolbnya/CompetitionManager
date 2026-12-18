<?php

namespace App\DTO;

readonly class VkEventDTO
{
    public function __construct(
        public int $fromId,
        public int $peerId,
        public ?string $text,
        public ?array $payload,
    )
    {
    }
}

<?php

namespace App\DTO;

readonly class CoachCreateDTO
{
    public function __construct(
        public string $fullName,
        public int $competitionId,
    )
    {
    }
}

<?php

namespace App\DTO;

readonly class CategoryCreateDTO
{
    public function __construct(
        public string $name,
        public int $number,
        public bool $isTeam,
        public int $competitionId,
        public int $disciplineId,
    )
    {
    }
}

<?php

namespace App\DTO;

readonly class DisciplineCreateDTO
{
   public function __construct(
       public string $name,
       public int $competitionId,
   )
   {
   }
}

<?php

namespace App\Enums;

enum TeamDisciplineType: string
{
    case TEAM_SPARRING = 'Спарринг - командные соревнования';
    case TEAM_TUL = 'Туль - группа';
    case TEAM_POWER = 'Разбивание досок - группа';
    case TEAM_SPARRING_STAGED = 'Спарринг постановочный';
    case TEAM_TECH = 'Специальная техника - группа';
}

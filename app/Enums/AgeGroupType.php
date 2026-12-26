<?php

namespace App\Enums;

enum AgeGroupType: string
{
    case Men = 'мужчины';
    case Women = 'женщины';
    case JuniorsMale = 'юниоры';
    case JuniorsFemale = 'юниорки';
    case Boys = 'юноши';
    case Girls = 'девушки';
}

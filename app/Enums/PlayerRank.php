<?php

namespace App\Enums;

enum PlayerRank: string
{
    case Gup11 = '11 гуп';
    case Gup10 = '10 гуп';
    case Gup9 = '9 гуп';
    case Gup8 = '8 гуп';
    case Gup7 = '7 гуп';
    case Gup6 = '6 гуп';
    case Gup5 = '5 гуп';
    case Gup4 = '4 гуп';
    case Gup3 = '3 гуп';
    case Gup2 = '2 гуп';
    case Gup1 = '1 гуп';
    case Dan1 = '1 дан';
    case Dan2 = '2 дан';
    case Dan3 = '3 дан';
    case Dan4 = '4 дан';
    case Dan5 = '5 дан';
    case Dan6 = '6 дан';
    case Dan7 = '7 дан';
    case Dan8 = '8 дан';
    case Dan9 = '9 дан';

    public function rank(): int
    {
        return match ($this) {
            self::Gup11 => 1,
            self::Gup10 => 2,
            self::Gup9 => 3,
            self::Gup8 => 4,
            self::Gup7 => 5,
            self::Gup6 => 6,
            self::Gup5 => 7,
            self::Gup4 => 8,
            self::Gup3 => 9,
            self::Gup2 => 10,
            self::Gup1 => 11,
            self::Dan1 => 12,
            self::Dan2 => 13,
            self::Dan3 => 14,
            self::Dan4 => 15,
            self::Dan5 => 16,
            self::Dan6 => 17,
            self::Dan7 => 18,
            self::Dan8 => 19,
            self::Dan9 => 20,
        };
    }

    public static function getValue(array $values): ?string
    {
        $minRank = null;
        $minValue = null;

        foreach ($values as $value) {
            $case = self::tryFrom($value);

            if ($case === null) {
                continue;
            }

            $caseMinRank = $case->rank();

            if ($minRank === null || $minRank > $caseMinRank) {
                $minRank = $caseMinRank;
                $minValue = $case->value;
            }
        }

        return $minValue;
    }
}

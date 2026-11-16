<?php

namespace App\Enums;

enum InspectionCondition: string
{
    case Good = 'good';
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';
}

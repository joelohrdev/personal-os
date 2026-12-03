<?php

namespace App\Domains\Calendar\Enums;

enum EventCategory: string
{
    case General = 'general';
    case School = 'school';
    case Work = 'work';
    case Activity = 'activity';
    case Appointment = 'appointment';
    case Pickup = 'pickup';
    case Outing = 'outing';
}

<?php

namespace App\Enums;

enum GoalStatus
{
    case Upcoming;
    case Starting;
    case Ahead;
    case OnTrack;
    case Behind;
    case Done;
    case Ended;
}

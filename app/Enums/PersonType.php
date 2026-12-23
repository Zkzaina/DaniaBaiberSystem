<?php

namespace App\Enums;

/** Who an assignment is for: a freelancer or an internal user (FSD §10 booking_assignments.person_type). */
enum PersonType: string
{
    case Freelancer = 'freelancer';
    case User = 'user';
}

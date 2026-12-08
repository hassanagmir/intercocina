<?php

namespace App\Enums;

enum CareerApplicationStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case Shortlisted = 'shortlisted';
    case Rejected = 'rejected';
}

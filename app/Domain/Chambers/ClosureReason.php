<?php

namespace App\Domain\Chambers;

/** Why a doctor does not sit at a chamber on a date. */
enum ClosureReason: string
{
    case Archived = 'archived';
    case Holiday = 'holiday';
    case Leave = 'leave';
}

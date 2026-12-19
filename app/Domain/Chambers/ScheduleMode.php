<?php

namespace App\Domain\Chambers;

/** Serial mode is a numbered queue; slot mode (fixed-length appointments) is not offered yet. */
enum ScheduleMode: string
{
    case Serial = 'serial';
    case Slot = 'slot';
}

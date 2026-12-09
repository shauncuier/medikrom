<?php

namespace App\Domain\Workspaces\Invitations;

enum InvitationChannel: string
{
    case Phone = 'phone';
    case Email = 'email';
}

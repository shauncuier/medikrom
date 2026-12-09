<?php

namespace App\Domain\Workspaces\Invitations;

/** What the invitation page tells the holder of a link. */
enum InvitationState: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case Invalid = 'invalid';
}

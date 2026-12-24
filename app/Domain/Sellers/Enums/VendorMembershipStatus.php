<?php

namespace App\Domain\Sellers\Enums;

enum VendorMembershipStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';
}

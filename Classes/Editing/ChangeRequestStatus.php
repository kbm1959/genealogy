<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

enum ChangeRequestStatus: int
{
    case Open = 0;
    case Accepted = 1;
    case Rejected = 2;
    /** Taken back by the editor */
    case Withdrawn = 3;
    /** The editor submitted a newer proposal for the same person */
    case Replaced = 4;
}

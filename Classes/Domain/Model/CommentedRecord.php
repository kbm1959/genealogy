<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

/**
 * Records whose comment is not part of the page, but can be shown as title of their name, for example places and surnames
 */
interface CommentedRecord
{
    public function getCommentText(): string;
}

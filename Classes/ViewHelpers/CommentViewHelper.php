<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use KBM\Genealogy\Domain\Model\CommentedRecord;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Adds the comment of a record as title attribute, so browsers show it when the mouse is over the text.
 *
 * Without a comment, or without the setting showCommentsAsTitleTag, only the content is returned.
 *
 * Example: <gy:comment record="{person.birthLocation}" part="{person.birthCity}">{person.birthLocationDetails}</gy:comment>
 * Result: <span class="gy-has-comment" title="Part of Wadgassen">Hostenbach</span>, Saarland
 */
final class CommentViewHelper extends AbstractViewHelper
{
    use FindsRecord;

    /** Browsers cut long titles without a sign */
    private const MAX_LENGTH = 1000;

    protected $escapeOutput = false;

    protected $escapeChildren = true;

    public function initializeArguments(): void
    {
        $this->registerArgument('record', 'mixed', 'Record with a comment, or a list whose first record is used');
        $this->registerArgument('part', 'string', 'Only this part of the content belongs to the comment', false, '');
        $this->registerArgument('comment', 'string', 'The comment itself, if there is no record', false, '');
    }

    public function render(): string
    {
        $content = (string)$this->renderChildren();
        if (trim($content) === '' || (int)$this->renderingContext->getVariableProvider()->getByPath('settings.showCommentsAsTitleTag') !== 1) {
            return $content;
        }
        $comment = $this->findComment();
        if ($comment === '') {
            return $content;
        }
        // The content is already escaped.
        $part = htmlspecialchars(trim((string)$this->arguments['part']));
        $position = $part === '' ? false : strpos($content, $part);
        [$start, $length] = $position === false ? [0, strlen($content)] : [$position, strlen($part)];

        return substr($content, 0, $start)
            . '<span class="gy-has-comment" title="' . htmlspecialchars($comment) . '">' . substr($content, $start, $length) . '</span>'
            . substr($content, $start + $length);
    }

    private function findComment(): string
    {
        $record = $this->findRecord($this->arguments['record']);
        $comment = $record instanceof CommentedRecord ? $record->getCommentText() : (string)$this->arguments['comment'];
        $comment = trim(str_replace("\r\n", "\n", $comment));

        return mb_strlen($comment) > self::MAX_LENGTH ? rtrim(mb_substr($comment, 0, self::MAX_LENGTH - 1)) . '…' : $comment;
    }
}

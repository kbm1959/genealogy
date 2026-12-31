<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use KBM\Genealogy\Domain\Model\CommentedRecord;
use KBM\Genealogy\Domain\Model\Location;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Adds the comment of a record as title attribute, so browsers show it when the mouse is over the text.
 *
 * Without a comment, or without the setting showCommentsAsTitleTag, only the content is returned.
 *
 * With isMapLinked, the same part becomes a link to the map if the record is a place with coordinates.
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
        $this->registerArgument('isMapLinked', 'bool', 'Whether the place is linked to the map', false, false);
        $this->registerArgument('withComment', 'bool', 'Whether the comment is shown', false, true);
    }

    public function render(): string
    {
        $content = (string)$this->renderChildren();
        if (trim($content) === '') {
            return $content;
        }
        $withComment = $this->arguments['withComment'] && (int)$this->renderingContext->getVariableProvider()->getByPath('settings.showCommentsAsTitleTag') === 1;
        $comment = $withComment ? $this->findComment() : '';
        $mapUrl = $this->findMapUrl();
        if ($comment === '' && $mapUrl === '') {
            return $content;
        }
        // The content is already escaped.
        $part = htmlspecialchars(trim((string)$this->arguments['part']));
        $position = $part === '' ? false : strpos($content, $part);
        [$start, $length] = $position === false ? [0, strlen($content)] : [$position, strlen($part)];

        $text = substr($content, $start, $length);
        $mapTitle = $mapUrl === '' ? '' : (string)LocalizationUtility::translate('tx_genealogy.person.map', 'Genealogy');
        if ($comment !== '') {
            // Browsers show only the inner title, so it also tells what the link does.
            $text = '<span class="gy-has-comment" title="' . htmlspecialchars($comment . ($mapTitle === '' ? '' : "\n\n" . $mapTitle)) . '">' . $text . '</span>';
        }
        if ($mapUrl !== '') {
            $text = '<a href="' . htmlspecialchars($mapUrl) . '" target="_blank" rel="noopener noreferrer" title="' . htmlspecialchars($mapTitle) . '">' . $text . '</a>';
        }

        return substr($content, 0, $start) . $text . substr($content, $start + $length);
    }

    private function findMapUrl(): string
    {
        $place = $this->arguments['isMapLinked'] ? $this->findRecord($this->arguments['record']) : null;

        return $place instanceof Location ? $place->getMapUrl() : '';
    }

    private function findComment(): string
    {
        $record = $this->findRecord($this->arguments['record']);
        $comment = $record instanceof CommentedRecord ? $record->getCommentText() : (string)$this->arguments['comment'];
        $comment = trim(str_replace("\r\n", "\n", $comment));

        return mb_strlen($comment) > self::MAX_LENGTH ? rtrim(mb_substr($comment, 0, self::MAX_LENGTH - 1)) . '…' : $comment;
    }
}

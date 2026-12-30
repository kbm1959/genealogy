<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use KBM\Genealogy\Domain\Model\ReferencedRecord;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Mvc\Web\Routing\UriBuilder;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Returns the link [ref] to the further explanation of a surname, given name or place, which opens in a new tab.
 *
 * Without a source, or without the setting showReferenceLink, nothing is returned. For lists, which have no records, the
 * type, uid and name are given instead. Then the caller has to check the source.
 *
 * Example: Hostenbach, Saarland<gy:reference record="{person.birthLocation}" pageUid="{destinationPage}" />
 */
final class ReferenceViewHelper extends AbstractViewHelper
{
    use FindsRecord;

    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('record', 'mixed', 'Record with a source, or a list whose first record is used');
        $this->registerArgument('type', 'string', 'Type of the record, if there is no record', false, '');
        $this->registerArgument('item', 'int', 'Uid of the record, if there is no record', false, 0);
        $this->registerArgument('name', 'string', 'Name of the record, if there is no record', false, '');
        $this->registerArgument('pageUid', 'int', 'Page with the plugin', true);
    }

    public function render(): string
    {
        if ((int)$this->renderingContext->getVariableProvider()->getByPath('settings.showReferenceLink') !== 1) {
            return '';
        }
        ['type' => $type, 'item' => $item, 'name' => $name] = $this->arguments;
        $record = $this->findRecord($this->arguments['record']);
        if ($record instanceof ReferencedRecord && $record->getReferenceSource() !== null) {
            [$type, $item, $name] = [$record->getReferenceType(), $record->getUid(), $record->getReferenceName()];
        }
        if ((string)$type === '' || (int)$item <= 0) {
            return '';
        }

        $request = $this->renderingContext->getAttribute(ServerRequestInterface::class);
        if (!$request instanceof RequestInterface) {
            return '';
        }
        $url = GeneralUtility::makeInstance(UriBuilder::class)
            ->reset()
            ->setRequest($request)
            ->setTargetPageUid((int)$this->arguments['pageUid'])
            ->uriFor('show', ['type' => $type, 'item' => (int)$item], 'Reference', 'Genealogy', 'TopicIndex');
        $title = LocalizationUtility::translate('tx_genealogy.reference.' . $type, 'Genealogy', [$name]) ?? $name;

        return ' <a class="gy-ref" href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener" title="' . htmlspecialchars($title)
            . '" aria-label="' . htmlspecialchars($title) . '">[ref]</a>';
    }
}

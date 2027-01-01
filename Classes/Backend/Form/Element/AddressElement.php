<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form\Element;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\AddressService;
use KBM\Genealogy\Service\EventTypeService;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Buttons to take over the address of a partner or parent, and the check box to keep the old address as an event
 *
 * The buttons only fill in the fields of the form. The check box is processed by {@see \KBM\Genealogy\Backend\AddressHook}.
 */
final class AddressElement extends AbstractFormElement
{
    private const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_db.xlf:address.';
    private const LOCATION_TABLE = RelatedRecords::TABLE_PREFIX . 'location';

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@kbm/genealogy/address.js');

        $uid = $this->data['command'] === 'edit' ? (int)$this->data['vanillaUid'] : 0;
        $html = $this->renderButtons($uid);
        if ($uid > 0 && $this->hasResidenceType()) {
            $html .= $this->renderCheckbox();
        }
        $resultArray['html'] = '<div class="formengine-field-item t3js-formengine-field-item">'
            . ($html !== '' ? $html : '<p>' . $this->translate('saveFirst') . '</p>') . '</div>';

        return $resultArray;
    }

    private function renderButtons(int $uid): string
    {
        $addressService = GeneralUtility::makeInstance(AddressService::class);
        $user = $this->getBackendUser();
        $fields = array_filter(Address::FIELDS, fn (string $field): bool => $user->check('non_exclude_fields', $this->data['tableName'] . ':' . $field));
        $buttons = [];
        foreach ($uid > 0 ? $addressService->findAddresses($addressService->findRelatives($uid)) : [] as $address) {
            // A partner or parent can belong to a family tree the user has no access to.
            if (
                !in_array('address', $fields, true)
                || BackendUtility::readPageAccess($address['pid'], $user->getPagePermsClause(Permission::PAGE_SHOW)) === false
            ) {
                continue;
            }
            $location = $address['city'] > 0 ? BackendUtility::getRecord(self::LOCATION_TABLE, $address['city']) : null;
            $values = [
                ...array_intersect_key($address, array_flip($fields)),
                ...(in_array('city', $fields, true) ? [
                    'city' => $location === null ? '' : self::LOCATION_TABLE . '_' . $address['city'],
                    'cityLabel' => $location === null ? '' : BackendUtility::getRecordTitle(self::LOCATION_TABLE, $location),
                ] : []),
            ];
            $buttons[] = sprintf(
                '<button type="button" class="btn btn-default" data-genealogy-address="%s" data-genealogy-prefix="%s">%s</button>',
                htmlspecialchars(json_encode($values, JSON_THROW_ON_ERROR)),
                htmlspecialchars(sprintf('data[%s][%s]', $this->data['tableName'], $this->data['databaseRow']['uid'])),
                htmlspecialchars(sprintf($this->translate('takeOver', false), $address['name']))
            );
        }

        return $buttons === [] ? '' : '<p class="d-flex flex-wrap gap-2">' . implode('', $buttons) . '</p>';
    }

    private function renderCheckbox(): string
    {
        $name = htmlspecialchars((string)$this->data['parameterArray']['itemFormElName']);
        $id = htmlspecialchars('genealogy-keep-address-' . $this->data['vanillaUid']);

        return '<input type="hidden" name="' . $name . '" value="0">'
            . '<div class="form-check"><input type="checkbox" class="form-check-input" id="' . $id . '" name="' . $name . '" value="1">'
            . '<label class="form-check-label" for="' . $id . '">' . $this->translate('keep') . '</label></div>'
            . '<div class="form-text">' . $this->translate('keep.help') . '</div>';
    }

    private function hasResidenceType(): bool
    {
        $types = GeneralUtility::makeInstance(EventTypeService::class)->getTypes((int)$this->data['effectivePid'], EventTypeService::PERSON);

        return isset($types[Address::RESIDENCE]) && !$types[Address::RESIDENCE]['isDisabled'];
    }

    private function translate(string $key, bool $isHtml = true): string
    {
        $text = $this->getLanguageService()->sL(self::LABELS . $key);

        return $isHtml ? htmlspecialchars($text) : $text;
    }
}

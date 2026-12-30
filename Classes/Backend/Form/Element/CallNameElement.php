<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form\Element;

use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Select box with the given names of the person, used for the call name
 *
 * call-name.js updates the options if the given names change, so the form does not have to be saved first.
 */
final class CallNameElement extends AbstractFormElement
{
    private const GIVEN_NAMES = 'first_name';

    /** Shows the description of the field */
    protected $defaultFieldInformation = [
        'tcaDescription' => [
            'renderType' => 'tcaDescription',
        ],
    ];

    public function render(): array
    {
        $resultArray = $this->initializeResultArray();
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@kbm/genealogy/call-name.js');

        $name = (string)$this->data['parameterArray']['itemFormElName'];
        $value = (string)$this->data['parameterArray']['itemFormElValue'];
        $givenNames = $this->data['databaseRow'][self::GIVEN_NAMES] ?? [];
        $names = array_map(trim(...), is_array($givenNames) ? array_column($givenNames, 'title') : []);
        $options = '';
        // A value that is not a given name any more stays visible until the record is saved.
        foreach (array_unique(['', ...array_filter($names, static fn (string $text): bool => $text !== ''), $value]) as $text) {
            $options .= sprintf('<option value="%1$s"%2$s>%1$s</option>', htmlspecialchars($text), $text === $value ? ' selected' : '');
        }

        $fieldInformation = $this->renderFieldInformation();
        $resultArray = $this->mergeChildReturnIntoExistingResult($resultArray, $fieldInformation, false);

        $id = StringUtility::getUniqueId('genealogy-call-name-');
        $isReadOnly = (bool)($this->data['parameterArray']['fieldConf']['config']['readOnly'] ?? false);
        $resultArray['html'] = $this->renderLabel($id)
            . '<div class="formengine-field-item t3js-formengine-field-item">' . $fieldInformation['html']
            . '<div class="form-wizards-wrap"><div class="form-wizards-item-element">'
            . '<select class="form-select" ' . $this->implodeAttributes([
                'id' => $id,
                'name' => $name,
                'data-formengine-input-name' => $name,
                'data-genealogy-given-names' => sprintf('data[%s][%s][%s]', $this->data['tableName'], $this->data['databaseRow']['uid'], self::GIVEN_NAMES),
            ]) . ($isReadOnly ? ' disabled' : '') . '>' . $options . '</select></div></div></div>';

        return $resultArray;
    }

    /**
     * @param array<string, string> $attributes
     */
    private function implodeAttributes(array $attributes): string
    {
        return implode(' ', array_map(
            static fn (string $name, string $value): string => $name . '="' . htmlspecialchars($value) . '"',
            array_keys($attributes),
            $attributes
        ));
    }
}

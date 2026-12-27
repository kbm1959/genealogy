<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form\Element;

use TYPO3\CMS\Backend\Form\Element\GroupElement;

/**
 * Group field for the partner in a marriage record
 *
 * The search of a group field only knows the uid of the record that contains the field. That is the marriage, which
 * has no uid and no partners before it is saved. The search needs the person whose partner is selected, therefore the
 * uid of this person is sent instead. See PersonSuggestReceiver.
 */
class PartnerElement extends GroupElement
{
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';

    public function render(): array
    {
        $resultArray = parent::render();
        $resultArray['html'] = preg_replace(
            '/ data-uid="[^"]*"(?=\s+data-pid=")/',
            ' data-uid="' . $this->getPersonUid() . '"',
            $resultArray['html'],
            1
        );

        return $resultArray;
    }

    /**
     * Returns the person whose partner is selected in this field, 0 if the person is not saved yet
     */
    private function getPersonUid(): int
    {
        // The marriage is edited in the form of a person
        if (($this->data['inlineParentTableName'] ?? '') === self::PERSON_TABLE) {
            return (int)$this->data['inlineParentUid'];
        }

        // The marriage is edited on its own
        $otherField = $this->data['fieldName'] === 'self' ? 'spouse' : 'self';

        return (int)($this->data['databaseRow'][$otherField][0]['uid'] ?? 0);
    }
}

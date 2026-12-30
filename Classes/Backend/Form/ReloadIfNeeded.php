<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form;

use TYPO3\CMS\Backend\Form\Behavior\OnFieldChangeInterface;
use TYPO3\CMS\Backend\Form\Behavior\ReloadOnFieldChange;

/**
 * Reloads the form only if the new value of a select box needs other fields or options than the displayed ones
 *
 * TYPO3 would save and reload the form after every change. The values are compared by reload.js.
 */
final class ReloadIfNeeded implements OnFieldChangeInterface
{
    /**
     * @param string $elementName Name of the select box
     * @param string $value Value the form was built for
     * @param array<int|string, string> $variants Name of the variant of the form by value. All values that are missing have the same one.
     */
    public function __construct(
        private readonly ReloadOnFieldChange $reload,
        private readonly string $elementName,
        private readonly string $value,
        private readonly array $variants
    ) {
    }

    public function toArray(): array
    {
        return [
            'name' => 'genealogy-reload-if-needed',
            'data' => [
                'elementName' => $this->elementName,
                'variant' => $this->variants[$this->value] ?? '',
                // An empty list has to become an object, too.
                'variants' => (object)$this->variants,
                'reload' => $this->reload->toArray(),
            ],
        ];
    }
}

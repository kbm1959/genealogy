<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form\Element;

use TYPO3\CMS\Backend\Form\NodeResolverInterface;

/**
 * Selects {@see ReloadIfNeededElement} for the select boxes that are configured for it
 *
 * A renderType of its own would not work, because TYPO3 derives the type of the database field from the one of the select box.
 */
final class ReloadIfNeededResolver implements NodeResolverInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    public function setData(array $data): void
    {
        $this->data = $data;
    }

    public function resolve(): ?string
    {
        return isset($this->data['parameterArray']['fieldConf']['config'][ReloadIfNeededElement::OPTION]) ? ReloadIfNeededElement::class : null;
    }
}

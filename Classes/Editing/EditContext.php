<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Model\Person;

/**
 * What the edit form of the website is about: an existing or a new person
 */
final readonly class EditContext
{
    /**
     * @param Person|null $person The edited person, null for a new one
     * @param Person|null $relative The person the editor came from to add a new one
     * @param array<string, mixed>|null $openRequest Earlier proposal that is not checked yet and gets replaced
     */
    public function __construct(
        public int $folder,
        public ?Person $person = null,
        public ?Person $relative = null,
        public ?array $openRequest = null
    ) {
    }

    public function isNew(): bool
    {
        return $this->person === null;
    }

    public function getPersonUid(): int
    {
        return (int)$this->person?->getUid();
    }

    /**
     * Returns the arguments for links, they determine the family tree.
     *
     * @return array<string, int>
     */
    public function getArguments(): array
    {
        return array_filter([
            'person' => (int)($this->person ?? $this->relative)?->getUid(),
            'changeRequest' => $this->isNew() ? (int)($this->openRequest['uid'] ?? 0) : 0,
        ]);
    }
}

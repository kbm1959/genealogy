<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Service\EventTypeService;
use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * An event of a person or a couple without fields of its own, e.g. an emigration or an engagement
 */
class Event extends AbstractEntity
{
    use DisplayTextTrait;

    private const BETWEEN = 3;
    private const TIMESPAN = 7;

    /** Labels "tx_genealogy.date.*" by precision */
    private const DATE_LABELS = ['exactly', 'before', 'after', 'between', 'about', 'calculated', 'estimated', 'timespan'];

    protected string $eventType = '';
    protected string $eventName = '';
    protected string $eventText = '';
    protected int $eventPrecision = 0;
    protected int $eventDay = 0;
    protected int $eventMonth = 0;
    protected int $eventYear = 0;
    protected int $eventDayTwo = 0;
    protected int $eventMonthTwo = 0;
    protected int $eventYearTwo = 0;
    protected string $comment = '';

    /**
     * @var ObjectStorage<Location>
     */
    #[Lazy]
    protected ?ObjectStorage $eventLocation = null;

    /** Runtime-only label of the type, see EventTypeService */
    protected string $typeLabel = '';

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getTypeLabel(): string
    {
        return $this->typeLabel;
    }

    public function setTypeLabel(string $typeLabel): void
    {
        $this->typeLabel = $typeLabel;
    }

    /**
     * Returns the type, or the name of its own if the event has one.
     */
    public function getLabel(): string
    {
        $name = $this->eventType === EventTypeService::OTHER ? trim($this->eventName) : '';

        return $name !== '' ? $name : ($this->typeLabel !== '' ? $this->typeLabel : $this->eventType);
    }

    /**
     * Returns whether this is a residence without any details except for its place. The line "Living places" shows it.
     */
    public function isOnlyLivingPlace(): bool
    {
        return $this->eventType === Address::RESIDENCE && trim($this->eventText) === '' && trim($this->comment) === ''
            && $this->getFormattedDate() === '' && $this->eventYearTwo === 0 && count($this->eventLocation ?? []) > 0;
    }

    public function getEventText(): string
    {
        return $this->eventText;
    }

    public function getComment(): string
    {
        return $this->comment;
    }

    public function getEventPrecision(): int
    {
        return $this->eventPrecision;
    }

    public function getEventDay(): int
    {
        return $this->eventDay;
    }

    public function getEventMonth(): int
    {
        return $this->eventMonth;
    }

    public function getEventYear(): int
    {
        return $this->eventYear;
    }

    public function getEventDayTwo(): int
    {
        return $this->eventDayTwo;
    }

    public function getEventMonthTwo(): int
    {
        return $this->eventMonthTwo;
    }

    public function getEventYearTwo(): int
    {
        return $this->eventYearTwo;
    }

    /**
     * @return ObjectStorage<Location>|null
     */
    public function getEventLocation(): ?ObjectStorage
    {
        return $this->eventLocation;
    }

    public function getFormattedDate(): string
    {
        return $this->formatPartialDate($this->eventDay, $this->eventMonth, $this->eventYear);
    }

    public function getFormattedDateTwo(): string
    {
        return in_array($this->eventPrecision, [self::BETWEEN, self::TIMESPAN], true)
            ? $this->formatPartialDate($this->eventDayTwo, $this->eventMonthTwo, $this->eventYearTwo)
            : '';
    }

    /**
     * Returns the end of the label "tx_genealogy.date.*" that fits to the two dates, or an empty text without any date.
     */
    public function getDateLabel(): string
    {
        $hasFirst = $this->getFormattedDate() !== '';
        $hasSecond = $this->getFormattedDateTwo() !== '';
        if (!$hasFirst) {
            return $hasSecond ? 'until' : '';
        }
        if (!$hasSecond && $this->eventPrecision === self::BETWEEN) {
            return 'about';
        }
        if (!$hasSecond && $this->eventPrecision === self::TIMESPAN) {
            return 'since';
        }

        return self::DATE_LABELS[$this->eventPrecision] ?? 'exactly';
    }

    public function getLocationDetails(): string
    {
        return $this->buildLocationDetails($this->eventLocation);
    }

    /**
     * Returns the events ordered by date. Events without a year follow in the order of the backend form.
     *
     * @param iterable<self>|null $events
     * @return list<self>
     */
    public static function sortByDate(?iterable $events): array
    {
        $sorted = [];
        foreach ($events ?? [] as $event) {
            $sorted[] = $event;
        }
        usort($sorted, static fn (self $left, self $right): int => $left->getSortingValue() <=> $right->getSortingValue());

        return $sorted;
    }

    /**
     * @return array{int, int, int}
     */
    private function getSortingValue(): array
    {
        return $this->eventYear > 0 || $this->eventYearTwo === 0
            ? [$this->eventYear ?: PHP_INT_MAX, $this->eventYear > 0 ? $this->eventMonth : 0, $this->eventYear > 0 ? $this->eventDay : 0]
            : [$this->eventYearTwo, $this->eventMonthTwo, $this->eventDayTwo];
    }
}

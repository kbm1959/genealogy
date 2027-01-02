<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use KBM\Genealogy\Domain\DisplayDate;
use KBM\Genealogy\Service\EventTypeService;
use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * Marriage
 */
class Marriage extends AbstractEntity
{
    use DisplayTextTrait;

    /**
     * married
     *
     * @var bool
     */
    protected $married = false;

    /**
     * "civil", "church" or empty, see EventTypeService::WEDDINGS
     */
    protected string $marriageType = '';

    /** Runtime-only label of the type, see EventTypeService */
    protected string $marriageTypeLabel = '';

    /**
     * marriageDay
     *
     * @var int
     */
    protected $marriageDay = 0;

    /**
     * marriageMonth
     *
     * @var int
     */
    protected $marriageMonth = 0;

    /**
     * marriageYear
     *
     * @var int
     */
    protected $marriageYear = 0;

    /**
     * marriageDayTwo
     *
     * @var int
     */
    protected $marriageDayTwo = 0;

    /**
     * marriageMonthTwo
     *
     * @var int
     */
    protected $marriageMonthTwo = 0;

    /**
     * marriageYearTwo
     *
     * @var int
     */
    protected $marriageYearTwo = 0;

    /**
     * marriagePrecision
     *
     * @var int
     */
    protected $marriagePrecision = 0;

    /**
     * divorceDay
     *
     * @var int
     */
    protected $divorceDay = 0;

    /**
     * divorceMonth
     *
     * @var int
     */
    protected $divorceMonth = 0;

    /**
     * divorceYear
     *
     * @var int
     */
    protected $divorceYear = 0;

    /**
     * divorceDayTwo
     *
     * @var int
     */
    protected $divorceDayTwo = 0;

    /**
     * divorceMonthTwo
     *
     * @var int
     */
    protected $divorceMonthTwo = 0;

    /**
     * divorceYearTwo
     *
     * @var int
     */
    protected $divorceYearTwo = 0;

    /**
     * divorcePrecision
     *
     * @var int
     */
    protected $divorcePrecision = 0;

    /**
     * divorced
     *
     * @var bool
     */
    protected $divorced = false;

    /**
     * mComment
     *
     * @var string
     */
    protected $mComment = '';

    /**
     * spouse
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Person>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    #[Lazy]
    protected $spouse = null;

    /**
     * mMarriageName
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Surnames>
     */
    #[Lazy]
    protected $mMarriageName = null;

    /**
     * fMarriageName
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Surnames>
     */
    #[Lazy]
    protected $fMarriageName = null;

    /**
     * marriageLocation
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $marriageLocation = null;

    /**
     * marriageSource
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $marriageSource = null;

    /**
     * divorceLocation
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $divorceLocation = null;

    /**
     * divorceSource
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $divorceSource = null;

    /**
     * Further events, see getSortedEvents()
     *
     * @var ObjectStorage<Event>
     */
    #[Lazy]
    protected ?ObjectStorage $events = null;

    /**
     * __construct
     */
    public function __construct()
    {

        // Do not remove the next line: It would break the functionality
        $this->initializeObject();
    }

    /**
     * Initializes all ObjectStorage properties when model is reconstructed from DB (where __construct is not called)
     * Do not modify this method!
     * It will be rewritten on each save in the extension builder
     * You may modify the constructor of this class instead
     *
     * @return void
     */
    public function initializeObject()
    {
        $this->spouse = $this->spouse ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->marriageSource = $this->marriageSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->divorceSource = $this->divorceSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->mMarriageName = $this->mMarriageName ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->fMarriageName = $this->fMarriageName ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->marriageLocation = $this->marriageLocation ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->divorceLocation = $this->divorceLocation ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        
    }

    /**
     * Returns the married
     *
     * @return bool
     */
    public function getMarried()
    {
        return $this->married;
    }

    /**
     * Sets the married
     *
     * @param bool $married
     * @return void
     */
    public function setMarried(bool $married)
    {
        $this->married = $married;
    }

    /**
     * Returns the boolean state of married
     *
     * @return bool
     */
    public function isMarried()
    {
        return $this->married;
    }

    /**
     * Returns the type of the main wedding, or an empty string if it is unknown or the couple is not married.
     */
    public function getMarriageType(): string
    {
        return $this->married ? $this->marriageType : '';
    }

    public function getMarriageTypeLabel(): string
    {
        return $this->marriageTypeLabel;
    }

    public function setMarriageTypeLabel(string $marriageTypeLabel): void
    {
        $this->marriageTypeLabel = $marriageTypeLabel;
    }

    /**
     * Returns the marriageDay
     *
     * @return int
     */
    public function getMarriageDay()
    {
        return $this->marriageDay;
    }

    /**
     * Sets the marriageDay
     *
     * @param int $marriageDay
     * @return void
     */
    public function setMarriageDay(int $marriageDay)
    {
        $this->marriageDay = $marriageDay;
    }

    /**
     * Returns the marriageMonth
     *
     * @return int
     */
    public function getMarriageMonth()
    {
        return $this->marriageMonth;
    }

    /**
     * Sets the marriageMonth
     *
     * @param int $marriageMonth
     * @return void
     */
    public function setMarriageMonth(int $marriageMonth)
    {
        $this->marriageMonth = $marriageMonth;
    }

    /**
     * Returns the marriageYear
     *
     * @return int
     */
    public function getMarriageYear()
    {
        return $this->marriageYear;
    }

    /**
     * Sets the marriageYear
     *
     * @param int $marriageYear
     * @return void
     */
    public function setMarriageYear(int $marriageYear)
    {
        $this->marriageYear = $marriageYear;
    }

    /**
     * Returns the marriageDayTwo
     *
     * @return int
     */
    public function getMarriageDayTwo()
    {
        return $this->marriageDayTwo;
    }

    /**
     * Sets the marriageDayTwo
     *
     * @param int $marriageDayTwo
     * @return void
     */
    public function setMarriageDayTwo(int $marriageDayTwo)
    {
        $this->marriageDayTwo = $marriageDayTwo;
    }

    /**
     * Returns the marriageMonthTwo
     *
     * @return int
     */
    public function getMarriageMonthTwo()
    {
        return $this->marriageMonthTwo;
    }

    /**
     * Sets the marriageMonthTwo
     *
     * @param int $marriageMonthTwo
     * @return void
     */
    public function setMarriageMonthTwo(int $marriageMonthTwo)
    {
        $this->marriageMonthTwo = $marriageMonthTwo;
    }

    /**
     * Returns the marriageYearTwo
     *
     * @return int
     */
    public function getMarriageYearTwo()
    {
        return $this->marriageYearTwo;
    }

    /**
     * Sets the marriageYearTwo
     *
     * @param int $marriageYearTwo
     * @return void
     */
    public function setMarriageYearTwo(int $marriageYearTwo)
    {
        $this->marriageYearTwo = $marriageYearTwo;
    }

    /**
     * Returns the marriagePrecision
     *
     * @return int
     */
    public function getMarriagePrecision()
    {
        return $this->marriagePrecision;
    }

    /**
     * Sets the marriagePrecision
     *
     * @param int $marriagePrecision
     * @return void
     */
    public function setMarriagePrecision(int $marriagePrecision)
    {
        $this->marriagePrecision = $marriagePrecision;
    }

    /**
     * Returns the divorceDay
     *
     * @return int
     */
    public function getDivorceDay()
    {
        return $this->divorceDay;
    }

    /**
     * Sets the divorceDay
     *
     * @param int $divorceDay
     * @return void
     */
    public function setDivorceDay(int $divorceDay)
    {
        $this->divorceDay = $divorceDay;
    }

    /**
     * Returns the divorceMonth
     *
     * @return int
     */
    public function getDivorceMonth()
    {
        return $this->divorceMonth;
    }

    /**
     * Sets the divorceMonth
     *
     * @param int $divorceMonth
     * @return void
     */
    public function setDivorceMonth(int $divorceMonth)
    {
        $this->divorceMonth = $divorceMonth;
    }

    /**
     * Returns the divorceYear
     *
     * @return int
     */
    public function getDivorceYear()
    {
        return $this->divorceYear;
    }

    /**
     * Sets the divorceYear
     *
     * @param int $divorceYear
     * @return void
     */
    public function setDivorceYear(int $divorceYear)
    {
        $this->divorceYear = $divorceYear;
    }

    /**
     * Returns the divorceDayTwo
     *
     * @return int
     */
    public function getDivorceDayTwo()
    {
        return $this->divorceDayTwo;
    }

    /**
     * Sets the divorceDayTwo
     *
     * @param int $divorceDayTwo
     * @return void
     */
    public function setDivorceDayTwo(int $divorceDayTwo)
    {
        $this->divorceDayTwo = $divorceDayTwo;
    }

    /**
     * Returns the divorceMonthTwo
     *
     * @return int
     */
    public function getDivorceMonthTwo()
    {
        return $this->divorceMonthTwo;
    }

    /**
     * Sets the divorceMonthTwo
     *
     * @param int $divorceMonthTwo
     * @return void
     */
    public function setDivorceMonthTwo(int $divorceMonthTwo)
    {
        $this->divorceMonthTwo = $divorceMonthTwo;
    }

    /**
     * Returns the divorceYearTwo
     *
     * @return int
     */
    public function getDivorceYearTwo()
    {
        return $this->divorceYearTwo;
    }

    /**
     * Sets the divorceYearTwo
     *
     * @param int $divorceYearTwo
     * @return void
     */
    public function setDivorceYearTwo(int $divorceYearTwo)
    {
        $this->divorceYearTwo = $divorceYearTwo;
    }

    /**
     * Returns the divorcePrecision
     *
     * @return int
     */
    public function getDivorcePrecision()
    {
        return $this->divorcePrecision;
    }

    /**
     * Sets the divorcePrecision
     *
     * @param int $divorcePrecision
     * @return void
     */
    public function setDivorcePrecision(int $divorcePrecision)
    {
        $this->divorcePrecision = $divorcePrecision;
    }

    /**
     * Returns the divorced
     *
     * @return bool
     */
    public function getDivorced()
    {
        return $this->divorced;
    }

    /**
     * Sets the divorced
     *
     * @param bool $divorced
     * @return void
     */
    public function setDivorced(bool $divorced)
    {
        $this->divorced = $divorced;
    }

    /**
     * Returns the boolean state of divorced
     *
     * @return bool
     */
    public function isDivorced()
    {
        return $this->divorced;
    }

    /**
     * Returns the mComment
     *
     * @return string
     */
    public function getMComment()
    {
        return $this->mComment;
    }

    /**
     * Sets the mComment
     *
     * @param string $mComment
     * @return void
     */
    public function setMComment(string $mComment)
    {
        $this->mComment = $mComment;
    }

    /**
     * Adds a Spouse
     *
     * @param \KBM\Genealogy\Domain\Model\Person $spouse
     * @return void
     */
    public function addSpouse(\KBM\Genealogy\Domain\Model\Person $spouse)
    {
        $this->spouse->attach($spouse);
    }

    /**
     * Removes a Spouse
     *
     * @param \KBM\Genealogy\Domain\Model\Person $spouseToRemove The Person to be removed
     * @return void
     */
    public function removeSpouse(\KBM\Genealogy\Domain\Model\Person $spouseToRemove)
    {
        $this->spouse->detach($spouseToRemove);
    }

    /**
     * Returns the spouse
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Person>
     */
    public function getSpouse()
    {
        return $this->spouse;
    }

    /**
     * Sets the spouse
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Person> $spouse
     * @return void
     */
    public function setSpouse(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $spouse)
    {
        $this->spouse = $spouse;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $marriageSource
     * @return void
     */
    public function addMarriageSource(\KBM\Genealogy\Domain\Model\Source $marriageSource)
    {
        $this->marriageSource->attach($marriageSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $marriageSourceToRemove The Source to be removed
     * @return void
     */
    public function removeMarriageSource(\KBM\Genealogy\Domain\Model\Source $marriageSourceToRemove)
    {
        $this->marriageSource->detach($marriageSourceToRemove);
    }

    /**
     * Returns the marriageSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getMarriageSource()
    {
        return $this->marriageSource;
    }

    /**
     * Sets the marriageSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $marriageSource
     * @return void
     */
    public function setMarriageSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $marriageSource)
    {
        $this->marriageSource = $marriageSource;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $divorceSource
     * @return void
     */
    public function addDivorceSource(\KBM\Genealogy\Domain\Model\Source $divorceSource)
    {
        $this->divorceSource->attach($divorceSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $divorceSourceToRemove The Source to be removed
     * @return void
     */
    public function removeDivorceSource(\KBM\Genealogy\Domain\Model\Source $divorceSourceToRemove)
    {
        $this->divorceSource->detach($divorceSourceToRemove);
    }

    /**
     * Returns the divorceSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getDivorceSource()
    {
        return $this->divorceSource;
    }

    /**
     * Sets the divorceSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $divorceSource
     * @return void
     */
    public function setDivorceSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $divorceSource)
    {
        $this->divorceSource = $divorceSource;
    }

    /**
     * Returns the mMarriageName
     *
     * @return \KBM\Genealogy\Domain\Model\Surnames
     */
    public function getMMarriageName()
    {
        return $this->mMarriageName;
    }

    /**
     * Sets the mMarriageName
     *
     * @param \KBM\Genealogy\Domain\Model\Surnames $mMarriageName
     * @return void
     */
    public function setMMarriageName(\KBM\Genealogy\Domain\Model\Surnames $mMarriageName)
    {
        $this->mMarriageName = $mMarriageName;
    }

    /**
     * Returns the fMarriageName
     *
     * @return \KBM\Genealogy\Domain\Model\Surnames
     */
    public function getFMarriageName()
    {
        return $this->fMarriageName;
    }

    /**
     * Sets the fMarriageName
     *
     * @param \KBM\Genealogy\Domain\Model\Surnames $fMarriageName
     * @return void
     */
    public function setFMarriageName(\KBM\Genealogy\Domain\Model\Surnames $fMarriageName)
    {
        $this->fMarriageName = $fMarriageName;
    }

    /**
     * Returns the marriageLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getMarriageLocation()
    {
        return $this->marriageLocation;
    }

    /**
     * Sets the marriageLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $marriageLocation
     * @return void
     */
    public function setMarriageLocation(\KBM\Genealogy\Domain\Model\Location $marriageLocation)
    {
        $this->marriageLocation = $marriageLocation;
    }

    /**
     * Returns the divorceLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getDivorceLocation()
    {
        return $this->divorceLocation;
    }

    /**
     * Sets the divorceLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $divorceLocation
     * @return void
     */
    public function setDivorceLocation(\KBM\Genealogy\Domain\Model\Location $divorceLocation)
    {
        $this->divorceLocation = $divorceLocation;
    }

    /**
     * @return ObjectStorage<Event>|null
     */
    public function getEvents(): ?ObjectStorage
    {
        return $this->events;
    }

    /**
     * @return list<Event>
     */
    public function getSortedEvents(): array
    {
        return Event::sortByDate($this->events);
    }

    /**
     * Returns the weddings besides the main one, for example the church wedding.
     *
     * @return list<Event>
     */
    public function getFurtherWeddings(): array
    {
        return $this->filterEvents(true);
    }

    /**
     * Returns the events that are no weddings.
     *
     * @return list<Event>
     */
    public function getOtherEvents(): array
    {
        return $this->filterEvents(false);
    }

    /**
     * @return list<Event>
     */
    private function filterEvents(bool $isWedding): array
    {
        return array_values(array_filter(
            $this->getSortedEvents(),
            static fn (Event $event): bool => in_array($event->getEventType(), EventTypeService::WEDDINGS, true) === $isWedding
        ));
    }

    /**
     * Returns the marriage date in refined partial-date format.
     */
    public function getFormattedMarriageDate(): string
    {
        return $this->formatPartialDate((int)$this->marriageDay, (int)$this->marriageMonth, (int)$this->marriageYear);
    }

    /**
     * Returns the divorce date in refined partial-date format.
     */
    public function getFormattedDivorceDate(): string
    {
        return $this->formatPartialDate((int)$this->divorceDay, (int)$this->divorceMonth, (int)$this->divorceYear);
    }

    /**
     * Returns the marriage date with its precision, or null without a date.
     */
    public function getDisplayMarriageDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->marriagePrecision,
            $this->formatPartialDate((int)$this->marriageDay, (int)$this->marriageMonth, (int)$this->marriageYear),
            $this->formatPartialDate((int)$this->marriageDayTwo, (int)$this->marriageMonthTwo, (int)$this->marriageYearTwo)
        );
    }

    /**
     * Returns the divorce date with its precision, or null without a date.
     */
    public function getDisplayDivorceDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->divorcePrecision,
            $this->formatPartialDate((int)$this->divorceDay, (int)$this->divorceMonth, (int)$this->divorceYear),
            $this->formatPartialDate((int)$this->divorceDayTwo, (int)$this->divorceMonthTwo, (int)$this->divorceYearTwo)
        );
    }

    /**
     * Returns only the city of the marriage, for the link to the map.
     */
    public function getMarriageCity(): string
    {
        return $this->readRelatedValue($this->marriageLocation, 'getCity', 'getCountryName');
    }

    /**
     * Returns the place of the marriage with city, zip, region and country.
     */
    public function getMarriageLocationDetails(): string
    {
        return $this->buildLocationDetails($this->marriageLocation);
    }

    /**
     * Returns the place of the divorce with city, zip, region and country.
     */
    public function getDivorceLocationDetails(): string
    {
        return $this->buildLocationDetails($this->divorceLocation);
    }

    /**
     * Returns the surname one of the spouses has since the marriage.
     *
     * @param string|null $gender Gender of the spouse
     */
    public function getMarriageNameByGender(?string $gender): string
    {
        return $this->readRelatedValue(
            strtolower((string)$gender) === 'f' ? $this->fMarriageName : $this->mMarriageName,
            'getSnName'
        );
    }
}

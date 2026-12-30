<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Domain\DisplayDate;
use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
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
 * Person record
 */
class Person extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{
    use DisplayTextTrait;

    /**
     * day of birth
     *
     * @var int
     */
    protected $birthDay = 0;

    /**
     * day of birth 2
     *
     * @var int
     */
    protected $birthDayTwo = 0;

    /**
     * month of birth
     *
     * @var int
     */
    protected $birthMonth = 0;

    /**
     * month of birth 2
     *
     * @var int
     */
    protected $birthMonthTwo = 0;

    /**
     * year of birth
     *
     * @var int
     */
    protected $birthYear = 0;

    /**
     * year of birth 2
     *
     * @var int
     */
    protected $birthYearTwo = 0;

    /**
     * birthPrecision
     *
     * @var int
     */
    protected $birthPrecision = 0;

    /**
     * deathDay
     *
     * @var int
     */
    protected $deathDay = 0;

    /**
     * deathDayTwo
     *
     * @var int
     */
    protected $deathDayTwo = 0;

    /**
     * deathMonth
     *
     * @var int
     */
    protected $deathMonth = 0;

    /**
     * deathMonthTwo
     *
     * @var int
     */
    protected $deathMonthTwo = 0;

    /**
     * deathYear
     *
     * @var int
     */
    protected $deathYear = 0;

    /**
     * deathYearTwo
     *
     * @var int
     */
    protected $deathYearTwo = 0;
    /**
     * deathPrecision
     *
     * @var int
     */
    protected $deathPrecision = 0;

    /**
     * burialDay
     *
     * @var int
     */
    protected $burialDay = 0;

    /**
     * burialDayTwo
     *
     * @var int
     */
    protected $burialDayTwo = 0;

    /**
     * burialMonth
     *
     * @var int
     */
    protected $burialMonth = 0;

    /**
     * burialMonthTwo
     *
     * @var int
     */
    protected $burialMonthTwo = 0;

    /**
     * burialYear
     *
     * @var int
     */
    protected $burialYear = 0;

    /**
     * burialYearTwo
     *
     * @var int
     */
    protected $burialYearTwo = 0;

    /**
     * burialPrecision
     *
     * @var int
     */
    protected $burialPrecision = 0;

    /**
     * baptismDay
     *
     * @var int
     */
    protected $baptismDay = 0;

    /**
     * baptismDayTwo
     *
     * @var int
     */
    protected $baptismDayTwo = 0;

    /**
     * baptismMonth
     *
     * @var int
     */
    protected $baptismMonth = 0;

    /**
     * baptismMonthTwo
     *
     * @var int
     */
    protected $baptismMonthTwo = 0;

    /**
     * baptismYear
     *
     * @var int
     */
    protected $baptismYear = 0;

    /**
     * baptismYearTwo
     *
     * @var int
     */
    protected $baptismYearTwo = 0;

    /**
     * baptismPrecision
     *
     * @var int
     */
    protected $baptismPrecision = 0;

    /**
     * comment
     *
     * @var string
     */
    protected $comment = '';

    /**
     * address
     *
     * @var string
     */
    protected $address = '';

    /**
     * Zip code of the address, empty if it is the one of the place
     */
    protected string $addressZip = '';

    /**
     * Latitude of the house, empty if only the place is known
     */
    protected string $addressLatitude = '';

    /**
     * Longitude of the house, empty if only the place is known
     */
    protected string $addressLongitude = '';

    /**
     * phone
     *
     * @var string
     */
    protected $phone = '';

    /**
     * mobile
     *
     * @var string
     */
    protected $mobile = '';

    /**
     * addressInUse
     *
     * @var bool
     */
    protected $addressInUse = false;

    /**
     * gender
     *
     * @var string
     */
    protected $gender = '';

    /**
     * deathReason
     *
     * @var string
     */
    protected $deathReason = '';

    protected string $nickname = '';

    /**
     * The given name the person is called by (German: Rufname), always one of the given names
     */
    protected string $callName = '';

    /** Whether the person is dead although the year of death is unknown */
    protected bool $deceased = false;

    /**
     * education
     *
     * @var string
     */
    protected $education = '';

    /**
     * sourceGeneral
     *
     * @var string
     */
    protected $sourceGeneral = '';

    /**
     * media
     *
     * @var ObjectStorage<FileReference>
     */
    #[Lazy]
    protected ?ObjectStorage $media = null;


    /**
     * mediaPoster
     *
     * @var ObjectStorage<FileReference>
     */
    #[Lazy]
    protected ?ObjectStorage $mediaPoster = null;

    /**
     * image
     * 
     * @var ObjectStorage<FileReference>
     */
    #[Lazy]
    protected ?ObjectStorage $image = null;

    /**
     * Names besides the name at birth, the married name and the nickname
     *
     * @var ObjectStorage<FurtherName>
     */
    #[Lazy]
    protected ?ObjectStorage $furtherNames = null;

    /**
     * Further events, see getSortedEvents()
     *
     * @var ObjectStorage<Event>
     */
    #[Lazy]
    protected ?ObjectStorage $events = null;

    /**
     * Runtime-only threshold used by age computation.
     */
    protected int $aliveMaxAge = 100;

    /**
     * Runtime-only date format for last modified display.
     */
    protected string $lastModifiedDateFormat = 'd.m.Y';

    /**
     * Last modification timestamp (unix time).
     */
    protected int $tstamp = 0;

    /**
     * __construct
     */
    public function __construct()
    {
        $this->image = new ObjectStorage();
        $this->media = new ObjectStorage();
        $this->mediaPoster = new ObjectStorage();
    }

    /**
     * email
     *
     * @var string
     */
    protected $email = '';

    /**
     * enter surname of that person
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Surnames>
     */
    #[Lazy]
    protected $birthName = null;

    /**
     * Enter all givennames of that person
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Givennames>
     */
    #[Lazy]
    protected $firstName = null;

    /**
     * select father of that person
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Person>
     */
    #[Lazy]
    protected $father = null;

    /**
     * select mother of that person
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Person>
     */
    #[Lazy]
    protected $mother = null;

    /**
     * select birth location
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $birthLocation = null;

    /**
     * select source of birth information
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $birthSource = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Profession>
     */
    #[Lazy]
    protected $profession = null;

    /**
     * select death location
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $deathLocation = null;

    /**
     * select deathSource
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $deathSource = null;

    /**
     * select burial location
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $burialLocation = null;

    /**
     * select burial source
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $burialSource = null;

    /**
     * select baptism location
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $baptismLocation = null;
    /**
     * select baptism source
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    #[Lazy]
    protected $baptismSource = null;

    /**
     * select city 
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Location>
     */
    #[Lazy]
    protected $city = null;

    /**
     * Runtime-only: places of the current address and of all residences. Null as long as they are not loaded, see getLivingPlaces()
     *
     * @var ObjectStorage<Location>|null
     */
    protected ?ObjectStorage $livingPlaces = null;

    /**
     * select denomination
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Denomination>
     */
    #[Lazy]
    protected $denomination = null;

    /**
     * select title
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Titles>
     */
    #[Lazy]
    protected $title = null;

    /**
     * select name suffix
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\NameSuffixes>
     */
    #[Lazy]
    protected $nameSuffix = null;

    /**
     * select relation
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\FurtherRelation>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    #[Lazy]
    protected $relation = null;

    /**
     * select partners
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Marriage>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    #[Lazy]
    protected $partners = null;

    /**
     * Returns the birthDay
     *
     * @return int birthDay
     */
    public function getBirthDay()
    {
        return $this->birthDay;
    }

    /**
     * Sets the birthDay
     *
     * @param int $birthDay
     * @return void
     */
    public function setBirthDay(int $birthDay)
    {
        $this->birthDay = $birthDay;
    }

    /**
     * Returns the birthDayTwo
     *
     * @return int birthDayTwo
     */
    public function getBirthDayTwo()
    {
        return $this->birthDayTwo;
    }

    /**
     * Sets the birthDayTwo
     *
     * @param int $birthDayTwo
     * @return void
     */
    public function setBirthDayTwo(int $birthDayTwo)
    {
        $this->birthDayTwo = $birthDayTwo;
    }
    
    /**
     * Returns the birthMonth
     * 
     * @return int birthMonth
     */
    public function getBirthMonth()
    {
        return $this->birthMonth;
    }

    /**
     * Sets the birthMonth
     *
     * @param int $birthMonth
     * @return void
     */
    public function setBirthMonth(int $birthMonth)
    {
        $this->birthMonth = $birthMonth;
    }

    /**
     * Returns the birthMonthTwo
     *
     * @return int birthMonthTwo
     */
    public function getBirthMonthTwo()
    {
        return $this->birthMonthTwo;
    }

    /**
     * Sets the birthMonthTwo
     *
     * @param int $birthMonthTwo
     * @return void
     */
    public function setBirthMonthTwo(int $birthMonthTwo)
    {
        $this->birthMonthTwo = $birthMonthTwo;
    }

    /**
     * Returns the birthYear
     *
     * @return int birthYear
     */
    public function getBirthYear()
    {
        return $this->birthYear;
    }

    /**
     * Sets the birthYear
     *
     * @param int $birthYear
     * @return void
     */
    public function setBirthYear(int $birthYear)
    {
        $this->birthYear = $birthYear;
    }

    /**
     * Returns the birthYearTwo
     *
     * @return int birthYearTwo
     */
    public function getBirthYearTwo()
    {
        return $this->birthYearTwo;
    }

    /**
     * Sets the birthYearTwo
     *
     * @param int $birthYearTwo
     * @return void
     */
    public function setBirthYearTwo(int $birthYearTwo)
    {
        $this->birthYearTwo = $birthYearTwo;
    }

    /**
     * Adds a Givennames
     *
     * @param \KBM\Genealogy\Domain\Model\Givennames $firstName
     * @return void
     */
    public function addFirstName(\KBM\Genealogy\Domain\Model\Givennames $firstName)
    {
        $this->firstName->attach($firstName);
    }

    /**
     * Removes a Givennames
     *
     * @param \KBM\Genealogy\Domain\Model\Givennames $firstNameToRemove The Givennames to be removed
     * @return void
     */
    public function removeFirstName(\KBM\Genealogy\Domain\Model\Givennames $firstNameToRemove)
    {
        $this->firstName->detach($firstNameToRemove);
    }

    /**
     * Returns the firstName
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Givennames> firstName
     */
    public function getFirstName()
    {
        return $this->firstName;
    }

    /**
     * Sets the firstName
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Givennames> $firstName
     * @return void
     */
    public function setFirstName(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $firstName)
    {
        $this->firstName = $firstName;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $birthSource
     * @return void
     */
    public function addBirthSource(\KBM\Genealogy\Domain\Model\Source $birthSource)
    {
        $this->birthSource->attach($birthSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $birthSourceToRemove The Source to be removed
     * @return void
     */
    public function removeBirthSource(\KBM\Genealogy\Domain\Model\Source $birthSourceToRemove)
    {
        $this->birthSource->detach($birthSourceToRemove);
    }

    /**
     * Returns the birthSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getBirthSource()
    {
        return $this->birthSource;
    }

    /**
     * Sets the birthSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $birthSource
     * @return void
     */
    public function setBirthSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $birthSource)
    {
        $this->birthSource = $birthSource;
    }

    /**
     * Adds a Profession
     *
     * @param \KBM\Genealogy\Domain\Model\Profession $profession
     * @return void
     */
    public function addProfession(\KBM\Genealogy\Domain\Model\Profession $profession)
    {
        $this->profession->attach($profession);
    }

    /**
     * Removes a Profession
     *
     * @param \KBM\Genealogy\Domain\Model\Profession $professionToRemove The Profession to be removed
     * @return void
     */
    public function removeProfession(\KBM\Genealogy\Domain\Model\Profession $professionToRemove)
    {
        $this->profession->detach($professionToRemove);
    }

    /**
     * Returns the profession
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Profession>
     */
    public function getProfession()
    {
        return $this->profession;
    }

    /**
     * Sets the profession
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Profession> $profession
     * @return void
     */
    public function setProfession(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $profession)
    {
        $this->profession = $profession;
    }

    /**
     * Returns the deathDay
     *
     * @return int
     */
    public function getDeathDay()
    {
        return $this->deathDay;
    }

    /**
     * Returns the deathDayTwo
     *
     * @return int
     */
    public function getDeathDayTwo()
    {
        return $this->deathDayTwo;
    }

    /**
     * Sets the deathDay
     *
     * @param int $deathDay
     * @return void
     */
    public function setDeathDay(int $deathDay)
    {
        $this->deathDay = $deathDay;
    }

    /**
     * Sets the deathDayTwo
     *
     * @param int $deathDayTwo
     * @return void
     */
    public function setDeathDayTwo(int $deathDayTwo)
    {
        $this->deathDayTwo = $deathDayTwo;
    }

    /**
     * Returns the deathMonth
     *
     * @return int
     */
    public function getDeathMonth()
    {
        return $this->deathMonth;
    }

    /**
     * Returns the deathMonthTwo
     *
     * @return int
     */
    public function getDeathMonthTwo()
    {
        return $this->deathMonthTwo;
    }

    /**
     * Sets the deathMonth
     *
     * @param int $deathMonth
     * @return void
     */
    public function setDeathMonth(int $deathMonth)
    {
        $this->deathMonth = $deathMonth;
    }

    /**
     * Sets the deathMonthTwo
     *
     * @param int $deathMonthTwo
     * @return void
     */
    public function setDeathMonthTwo(int $deathMonthTwo)
    {
        $this->deathMonthTwo = $deathMonthTwo;
    }

    /**
     * Returns the deathYear
     *
     * @return int
     */
    public function getDeathYear()
    {
        return $this->deathYear;
    }

    /**
     * Returns the deathYearTwo
     *
     * @return int
     */
    public function getDeathYearTwo()
    {
        return $this->deathYearTwo;
    }

    /**
     * Sets the deathYear
     *
     * @param int $deathYear
     * @return void
     */
    public function setDeathYear(int $deathYear)
    {
        $this->deathYear = $deathYear;
    }

    /**
     * Sets the deathYearTwo
     *
     * @param int $deathYearTwo
     * @return void
     */
    public function setDeathYearTwo(int $deathYearTwo)
    {
        $this->deathYearTwo = $deathYearTwo;
    }

    /**
     * Returns the deathPrecision
     *
     * @return int
     */
    public function getDeathPrecision()
    {
        return $this->deathPrecision;
    }

    /**
     * Sets the deathPrecision
     *
     * @param int $deathPrecision
     * @return void
     */
    public function setDeathPrecision(int $deathPrecision)
    {
        $this->deathPrecision = $deathPrecision;
    }

    /**
     * Returns the burialDay
     *
     * @return int
     */
    public function getBurialDay()
    {
        return $this->burialDay;
    }

    /**
     * Returns the burialDayTwo
     *
     * @return int
     */
    public function getBurialDayTwo()
    {
        return $this->burialDayTwo;
    }

    /**
     * Sets the burialDay
     *
     * @param int $burialDay
     * @return void
     */
    public function setBurialDay(int $burialDay)
    {
        $this->burialDay = $burialDay;
    }

    /**
     * Sets the burialDayTwo
     *
     * @param int $burialDayTwo
     * @return void
     */
    public function setBurialDayTwo(int $burialDayTwo)
    {
        $this->burialDayTwo = $burialDayTwo;
    }

    /**
     * Returns the burialMonth
     *
     * @return int
     */
    public function getBurialMonth()
    {
        return $this->burialMonth;
    }

    /**
     * Returns the burialMonthTwo
     *
     * @return int
     */
    public function getBurialMonthTwo()
    {
        return $this->burialMonthTwo;
    }

    /**
     * Sets the burialMonth
     *
     * @param int $burialMonth
     * @return void
     */
    public function setBurialMonth(int $burialMonth)
    {
        $this->burialMonth = $burialMonth;
    }

    /**
     * Sets the burialMonthTwo
     *
     * @param int $burialMonthTwo
     * @return void
     */
    public function setBurialMonthTwo(int $burialMonthTwo)
    {
        $this->burialMonthTwo = $burialMonthTwo;
    }

    /**
     * Returns the burialYear
     *
     * @return int
     */
    public function getBurialYear()
    {
        return $this->burialYear;
    }

    /**
     * Returns the burialYearTwo
     *
     * @return int
     */
    public function getBurialYearTwo()
    {
        return $this->burialYearTwo;
    }

    /**
     * Sets the burialYear
     *
     * @param int $burialYear
     * @return void
     */
    public function setBurialYear(int $burialYear)
    {
        $this->burialYear = $burialYear;
    }

    /**
     * Sets the burialYearTwo
     *
     * @param int $burialYearTwo
     * @return void
     */
    public function setBurialYearTwo(int $burialYearTwo)
    {
        $this->burialYearTwo = $burialYearTwo;
    }

    /**
     * Returns the burialPrecision
     *
     * @return int
     */
    public function getBurialPrecision()
    {
        return $this->burialPrecision;
    }

    /**
     * Sets the burialPrecision
     *
     * @param int $burialPrecision
     * @return void
     */
    public function setBurialPrecision(int $burialPrecision)
    {
        $this->burialPrecision = $burialPrecision;
    }

    /**
     * Returns the baptismDay
     *
     * @return int
     */
    public function getBaptismDay()
    {
        return $this->baptismDay;
    }

    /**
     * Returns the baptismDayTwo
     *
     * @return int
     */
    public function getBaptismDayTwo()
    {
        return $this->baptismDayTwo;
    }

    /**
     * Sets the baptismDay
     *
     * @param int $baptismDay
     * @return void
     */
    public function setBaptismDay(int $baptismDay)
    {
        $this->baptismDay = $baptismDay;
    }

    /**
     * Sets the baptismDayTwo
     *
     * @param int $baptismDayTwo
     * @return void
     */
    public function setBaptismDayTwo(int $baptismDayTwo)
    {
        $this->baptismDayTwo = $baptismDayTwo;
    }

    /**
     * Returns the baptismMonth
     *
     * @return int
     */
    public function getBaptismMonth()
    {
        return $this->baptismMonth;
    }

    /**
     * Returns the baptismMonthTwo
     *
     * @return int
     */
    public function getBaptismMonthTwo()
    {
        return $this->baptismMonthTwo;
    }

    /**
     * Sets the baptismMonth
     *
     * @param int $baptismMonth
     * @return void
     */
    public function setBaptismMonth(int $baptismMonth)
    {
        $this->baptismMonth = $baptismMonth;
    }

    /**
     * Returns the baptismYear
     *
     * @return int
     */
    public function getBaptismYear()
    {
        return $this->baptismYear;
    }

    /**
     * Returns the baptismYearTwo
     *
     * @return int
     */
    public function getBaptismYearTwo()
    {
        return $this->baptismYearTwo;
    }

    /**
     * Sets the baptismYear
     *
     * @param int $baptismYear
     * @return void
     */
    public function setBaptismYear(int $baptismYear)
    {
        $this->baptismYear = $baptismYear;
    }

    /**
     * Sets the baptismYearTwo
     *
     * @param int $baptismYearTwo
     * @return void
     */
    public function setBaptismYearTwo(int $baptismYearTwo)
    {
        $this->baptismYearTwo = $baptismYearTwo;
    }

    /**
     * Returns the baptismPrecision
     *
     * @return int
     */
    public function getBaptismPrecision()
    {
        return $this->baptismPrecision;
    }

    /**
     * Sets the baptismPrecision
     *
     * @param int $baptismPrecision
     * @return void
     */
    public function setBaptismPrecision(int $baptismPrecision)
    {
        $this->baptismPrecision = $baptismPrecision;
    }

    /**
     * Returns the comment
     *
     * @return string
     */
    public function getComment()
    {
        return $this->comment;
    }

    /**
     * Sets the comment
     *
     * @param string $comment
     * @return void
     */
    public function setComment(string $comment)
    {
        $this->comment = $comment;
    }

    /**
     * Returns the address
     *
     * @return string
     */
    public function getAddress()
    {
        return $this->address;
    }

    /**
     * Sets the address
     *
     * @param string $address
     * @return void
     */
    public function setAddress(string $address)
    {
        $this->address = $address;
    }

    /**
     * Returns the phone
     *
     * @return string
     */
    public function getPhone()
    {
        return $this->phone;
    }

    /**
     * Sets the phone
     *
     * @param string $phone
     * @return void
     */
    public function setPhone(string $phone)
    {
        $this->phone = $phone;
    }

    /**
     * Returns the mobile
     *
     * @return string
     */
    public function getMobile()
    {
        return $this->mobile;
    }

    /**
     * Sets the mobile
     *
     * @param string $mobile
     * @return void
     */
    public function setMobile(string $mobile)
    {
        $this->mobile = $mobile;
    }

    /**
     * Returns the addressInUse
     *
     * @return bool
     */
    public function getAddressInUse()
    {
        return $this->addressInUse;
    }

    /**
     * Sets the addressInUse
     *
     * @param bool $addressInUse
     * @return void
     */
    public function setAddressInUse(bool $addressInUse)
    {
        $this->addressInUse = $addressInUse;
    }

    /**
     * Returns the boolean state of addressInUse
     *
     * @return bool
     */
    public function isAddressInUse()
    {
        return $this->addressInUse;
    }

    /**
     * Returns the gender
     *
     * @return string
     */
    public function getGender()
    {
        return $this->gender;
    }

    /**
     * Sets the gender
     *
     * @param string $gender
     * @return void
     */
    public function setGender(string $gender)
    {
        $this->gender = $gender;
    }

    /**
     * Returns the deathReason
     *
     * @return string
     */
    public function getDeathReason()
    {
        return $this->deathReason;
    }

    /**
     * Sets the deathReason
     *
     * @param string $deathReason
     * @return void
     */
    public function setDeathReason(string $deathReason)
    {
        $this->deathReason = $deathReason;
    }

    /**
     * @return ObjectStorage<FurtherName>|null
     */
    public function getFurtherNames(): ?ObjectStorage
    {
        return $this->furtherNames;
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

    public function isDeceased(): bool
    {
        return $this->deceased;
    }

    public function setDeceased(bool $deceased): void
    {
        $this->deceased = $deceased;
    }

    public function getNickname(): string
    {
        return $this->nickname;
    }

    public function setNickname(string $nickname): void
    {
        $this->nickname = $nickname;
    }

    public function getCallName(): string
    {
        return $this->callName;
    }

    public function setCallName(string $callName): void
    {
        $this->callName = $callName;
    }

    /**
     * Returns the education
     *
     * @return string
     */
    public function getEducation()
    {
        return $this->education;
    }

    /**
     * Sets the education
     *
     * @param string $education
     * @return void
     */
    public function setEducation(string $education)
    {
        $this->education = $education;
    }

    /**
     * Returns the sourceGeneral
     *
     * @return string
     */
    public function getSourceGeneral()
    {
        return $this->sourceGeneral;
    }

    /**
     * Sets the sourceGeneral
     *
     * @param string $sourceGeneral
     * @return void
     */
    public function setSourceGeneral(string $sourceGeneral)
    {
        $this->sourceGeneral = $sourceGeneral;
    }

    /**
     * Returns the media
     *
     * @return ObjectStorage<FileReference>
     */
    public function getMedia() : ObjectStorage
    {
        return $this->media;
    }

    /**
     * Sets the media
     *
     * @param ObjectStorage<FileReference> $media
     * @return void
     */
    public function setMedia(ObjectStorage $media)
    {
        $this->media = $media;
    }

    /**
     * Returns the mediaPoster
     *
     * @return ObjectStorage<FileReference>
     */
    public function getMediaPoster() : ObjectStorage
    {
        return $this->mediaPoster;
    }

    /**
     * Sets the mediaPoster
     *
     * @param ObjectStorage<FileReference> $mediaPoster
     * @return void
     */
    public function setMediaPoster(ObjectStorage $mediaPoster)
    {
        $this->mediaPoster = $mediaPoster;
    }

    /**
     * Returns the images (collection)
     * 
     * @return ObjectStorage<FileReference>
     */
    public function getImage(): ObjectStorage
    {
        return $this->image;
    }

    /**
     * Adds a FileReference to images
     */
    public function addImage(FileReference $image): void
    {
        if (!$this->image->contains($image)) {
            $this->image->attach($image);
        }
    }

    /**
     * Removes a FileReference from images
     */
    public function removeImage(FileReference $imageToRemove): void
    {
        $this->image->detach($imageToRemove);
    }
    
    /**
     * Replace all images
     */
    public function setImage(ObjectStorage $images): void
    {
        $this->image = $images;
    }

    /**
     * Returns the email
     *
     * @return string
     */
    public function getEmail()
    {
        return $this->email;
    }

    /**
     * Sets the email
     *
     * @param string $email
     * @return void
     */
    public function setEmail(string $email)
    {
        $this->email = $email;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $deathSource
     * @return void
     */
    public function addDeathSource(\KBM\Genealogy\Domain\Model\Source $deathSource)
    {
        $this->deathSource->attach($deathSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $deathSourceToRemove The Source to be removed
     * @return void
     */
    public function removeDeathSource(\KBM\Genealogy\Domain\Model\Source $deathSourceToRemove)
    {
        $this->deathSource->detach($deathSourceToRemove);
    }

    /**
     * Returns the deathSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getDeathSource()
    {
        return $this->deathSource;
    }

    /**
     * Sets the deathSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $deathSource
     * @return void
     */
    public function setDeathSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $deathSource)
    {
        $this->deathSource = $deathSource;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $burialSource
     * @return void
     */
    public function addBurialSource(\KBM\Genealogy\Domain\Model\Source $burialSource)
    {
        $this->burialSource->attach($burialSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $burialSourceToRemove The Source to be removed
     * @return void
     */
    public function removeBurialSource(\KBM\Genealogy\Domain\Model\Source $burialSourceToRemove)
    {
        $this->burialSource->detach($burialSourceToRemove);
    }

    /**
     * Returns the burialSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getBurialSource()
    {
        return $this->burialSource;
    }

    /**
     * Sets the burialSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $burialSource
     * @return void
     */
    public function setBurialSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $burialSource)
    {
        $this->burialSource = $burialSource;
    }

    /**
     * Adds a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $baptismSource
     * @return void
     */
    public function addBaptismSource(\KBM\Genealogy\Domain\Model\Source $baptismSource)
    {
        $this->baptismSource->attach($baptismSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $baptismSourceToRemove The Source to be removed
     * @return void
     */
    public function removeBaptismSource(\KBM\Genealogy\Domain\Model\Source $baptismSourceToRemove)
    {
        $this->baptismSource->detach($baptismSourceToRemove);
    }

    /**
     * Returns the baptismSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getBaptismSource()
    {
        return $this->baptismSource;
    }

    /**
     * Sets the baptismSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $baptismSource
     * @return void
     */
    public function setBaptismSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $baptismSource)
    {
        $this->baptismSource = $baptismSource;
    }

    /**
     * Adds a Titles
     *
     * @param \KBM\Genealogy\Domain\Model\Titles $title
     * @return void
     */
    public function addTitle(\KBM\Genealogy\Domain\Model\Titles $title)
    {
        $this->title->attach($title);
    }

    /**
     * Removes a Titles
     *
     * @param \KBM\Genealogy\Domain\Model\Titles $titleToRemove The Titles to be removed
     * @return void
     */
    public function removeTitle(\KBM\Genealogy\Domain\Model\Titles $titleToRemove)
    {
        $this->title->detach($titleToRemove);
    }

    /**
     * Returns the title
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Titles>
     */
    public function getTitle()
    {
        return $this->title;
    }

    /**
     * Sets the title
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Titles> $title
     * @return void
     */
    public function setTitle(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $title)
    {
        $this->title = $title;
    }

    /**
     * Adds a NameSuffixes
     *
     * @param \KBM\Genealogy\Domain\Model\NameSuffixes $nameSuffix
     * @return void
     */
    public function addNameSuffix(\KBM\Genealogy\Domain\Model\NameSuffixes $nameSuffix)
    {
        $this->nameSuffix->attach($nameSuffix);
    }

    /**
     * Removes a NameSuffixes
     *
     * @param \KBM\Genealogy\Domain\Model\NameSuffixes $nameSuffixToRemove The NameSuffixes to be removed
     * @return void
     */
    public function removeNameSuffix(\KBM\Genealogy\Domain\Model\NameSuffixes $nameSuffixToRemove)
    {
        $this->nameSuffix->detach($nameSuffixToRemove);
    }

    /**
     * Returns the nameSuffix
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\NameSuffixes>
     */
    public function getNameSuffix()
    {
        return $this->nameSuffix;
    }

    /**
     * Sets the nameSuffix
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\NameSuffixes> $nameSuffix
     * @return void
     */
    public function setNameSuffix(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $nameSuffix)
    {
        $this->nameSuffix = $nameSuffix;
    }

    /**
     * Adds a Relation
     *
     * @param \KBM\Genealogy\Domain\Model\FurtherRelation $relation
     * @return void
     */
    public function addRelation(\KBM\Genealogy\Domain\Model\FurtherRelation $relation)
    {
        $this->relation->attach($relation);
    }

    /**
     * Removes a Relation
     *
     * @param \KBM\Genealogy\Domain\Model\FurtherRelation $relationToRemove The FurtherRelation to be removed
     * @return void
     */
    public function removeRelation(\KBM\Genealogy\Domain\Model\FurtherRelation $relationToRemove)
    {
        $this->relation->detach($relationToRemove);
    }

    /**
     * Returns the relation
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\FurtherRelation> relation
     */
    public function getRelation()
    {
        return $this->relation;
    }

    /**
     * Sets the relation
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\FurtherRelation> $relation
     * @return void
     */
    public function setRelation(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $relation)
    {
        $this->relation = $relation;
    }

    /**
     * Returns the birthPrecision
     *
     * @return int birthPrecision
     */
    public function getBirthPrecision()
    {
        return $this->birthPrecision;
    }

    /**
     * Sets the birthPrecision
     *
     * @param int $birthPrecision
     * @return void
     */
    public function setBirthPrecision(int $birthPrecision)
    {
        $this->birthPrecision = $birthPrecision;
    }

    /**
     * Adds a Person
     *
     * @param \KBM\Genealogy\Domain\Model\Marriage $partner
     * @return void
     */
    public function addPartner(\KBM\Genealogy\Domain\Model\Marriage $partner)
    {
        $this->partners->attach($partner);
    }

    /**
     * Removes a Person
     *
     * @param \KBM\Genealogy\Domain\Model\Marriage $partnerToRemove The Marriage to be removed
     * @return void
     */
    public function removePartner(\KBM\Genealogy\Domain\Model\Marriage $partnerToRemove)
    {
        $this->partners->detach($partnerToRemove);
    }

    /**
     * Returns the partners
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Marriage> partners
     */
    public function getPartners()
    {
        return $this->partners;
    }

    /**
     * Sets the partners
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Marriage> $partners
     * @return void
     */
    public function setPartners(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $partners)
    {
        $this->partners = $partners;
    }

    /**
     * Returns the birthName
     *
     * @return \KBM\Genealogy\Domain\Model\Surnames
     */
    public function getBirthName()
    {
        return $this->birthName;
    }

    /**
     * Sets the birthName
     *
     * @param \KBM\Genealogy\Domain\Model\Surnames $birthName
     * @return void
     */
    public function setBirthName(\KBM\Genealogy\Domain\Model\Surnames $birthName)
    {
        $this->birthName = $birthName;
    }

    /**
     * Returns the father
     *
     * @return \KBM\Genealogy\Domain\Model\Person
     */
    public function getFather()
    {
        return $this->father;
    }

    /**
     * Sets the father
     *
     * @param \KBM\Genealogy\Domain\Model\Person $father
     * @return void
     */
    public function setFather(\KBM\Genealogy\Domain\Model\Person $father)
    {
        $this->father = $father;
    }

    /**
     * Returns the mother
     *
     * @return \KBM\Genealogy\Domain\Model\Person
     */
    public function getMother()
    {
        return $this->mother;
    }

    /**
     * Sets the mother
     *
     * @param \KBM\Genealogy\Domain\Model\Person $mother
     * @return void
     */
    public function setMother(\KBM\Genealogy\Domain\Model\Person $mother)
    {
        $this->mother = $mother;
    }

    /**
     * Returns the birthLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getBirthLocation()
    {
        return $this->birthLocation;
    }

    /**
     * Sets the birthLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $birthLocation
     * @return void
     */
    public function setBirthLocation(\KBM\Genealogy\Domain\Model\Location $birthLocation)
    {
        $this->birthLocation = $birthLocation;
    }

    /**
     * Returns the deathLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getDeathLocation()
    {
        return $this->deathLocation;
    }

    /**
     * Sets the deathLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $deathLocation
     * @return void
     */
    public function setDeathLocation(\KBM\Genealogy\Domain\Model\Location $deathLocation)
    {
        $this->deathLocation = $deathLocation;
    }

    /**
     * Returns the burialLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getBurialLocation()
    {
        return $this->burialLocation;
    }

    /**
     * Sets the burialLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $burialLocation
     * @return void
     */
    public function setBurialLocation(\KBM\Genealogy\Domain\Model\Location $burialLocation)
    {
        $this->burialLocation = $burialLocation;
    }

    /**
     * Returns the baptismLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getBaptismLocation()
    {
        return $this->baptismLocation;
    }

    /**
     * Sets the baptismLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $baptismLocation
     * @return void
     */
    public function setBaptismLocation(\KBM\Genealogy\Domain\Model\Location $baptismLocation)
    {
        $this->baptismLocation = $baptismLocation;
    }

    /**
     * Returns the zip code of the address
     */
    public function getAddressZip(): string
    {
        return $this->addressZip;
    }

    /**
     * Sets the zip code of the address
     */
    public function setAddressZip(string $addressZip): void
    {
        $this->addressZip = $addressZip;
    }

    /**
     * Returns the latitude of the address
     */
    public function getAddressLatitude(): string
    {
        return $this->addressLatitude;
    }

    /**
     * Sets the latitude of the address
     */
    public function setAddressLatitude(string $addressLatitude): void
    {
        $this->addressLatitude = $addressLatitude;
    }

    /**
     * Returns the longitude of the address
     */
    public function getAddressLongitude(): string
    {
        return $this->addressLongitude;
    }

    /**
     * Sets the longitude of the address
     */
    public function setAddressLongitude(string $addressLongitude): void
    {
        $this->addressLongitude = $addressLongitude;
    }

    /**
     * Returns the city
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getCity()
    {
        return $this->city;
    }

    /**
     * Sets the city
     *
     * @param \KBM\Genealogy\Domain\Model\Location $city
     * @return void
     */
    public function setCity(\KBM\Genealogy\Domain\Model\Location $city)
    {
        $this->city = $city;
    }

    /**
     * Returns the places where the person lives or lived: the place of the current address and those of the residences.
     *
     * @return ObjectStorage<Location>
     */
    public function getLivingPlaces(): ObjectStorage
    {
        if ($this->livingPlaces === null) {
            $this->livingPlaces = new ObjectStorage();
            $city = $this->isAddressInUse() ? $this->resolveSingleRelatedItem($this->city) : null;
            foreach ([$city, ...$this->findResidencePlaces()] as $place) {
                if ($place instanceof Location) {
                    $this->livingPlaces->attach($place);
                }
            }
        }

        return $this->livingPlaces;
    }

    /**
     * @return list<Location>
     */
    private function findResidencePlaces(): array
    {
        $places = [];
        foreach ($this->getSortedEvents() as $event) {
            $place = $event->getEventType() === Address::RESIDENCE ? $this->resolveSingleRelatedItem($event->getEventLocation()) : null;
            if ($place instanceof Location) {
                $places[(int)$place->getUid()] = $place;
            }
        }

        return array_values($places);
    }

    /**
     * Returns the denomination
     *
     * @return \KBM\Genealogy\Domain\Model\Denomination
     */
    public function getDenomination()
    {
        return $this->denomination;
    }

    /**
     * Sets the denomination
     *
     * @param \KBM\Genealogy\Domain\Model\Denomination $denomination
     * @return void
     */
    public function setDenomination(\KBM\Genealogy\Domain\Model\Denomination $denomination)
    {
        $this->denomination = $denomination;
    }

    /**
     * Returns a frontend-ready display name with given names, surname and all name additions, e.g. "Jr. MBA".
     *
     * @return string
     */
    public function getDisplayName(): string
    {
        $displayName = trim($this->getDisplayGivenNames() . ' ' . $this->getDisplaySurname());
        if ($displayName === '') {
            return 'Person #' . (int)$this->getUid();
        }

        return trim($displayName . ' ' . $this->joinRelatedValues($this->nameSuffix, 'getNameSuffixShort', 'getNameSuffixLong'));
    }

    /**
     * Returns titles, given names, surname and name additions one by one, together with their records.
     *
     * The call name is emphasized. If it is unknown, this is the first of several given names.
     *
     * @return list<array{text:string, record:object|null, isEmphasized:bool, isCallName:bool}>
     */
    public function getNameParts(): array
    {
        $parts = [];
        $add = function (?iterable $records, string ...$getters) use (&$parts): void {
            foreach ($records ?? [] as $record) {
                $text = $this->readRelatedValue($record, ...$getters);
                if ($text !== '') {
                    $parts[] = ['text' => $text, 'record' => $record, 'isEmphasized' => false, 'isCallName' => false];
                }
            }
        };
        $add($this->title, 'getTitleShort', 'getTitleLong');
        if ($this->getDisplayGivenNames() === '' && $this->getDisplaySurname() === '') {
            return [...$parts, ['text' => $this->getDisplayName(), 'record' => null, 'isEmphasized' => false, 'isCallName' => false]];
        }
        $firstIndex = count($parts);
        $add($this->firstName, 'getGnName');
        $givenNames = array_column(array_slice($parts, $firstIndex), 'text');
        $callNameIndex = $this->callName === '' ? false : array_search($this->callName, $givenNames, true);
        if ($callNameIndex !== false || count($givenNames) > 1) {
            $index = $firstIndex + (int)$callNameIndex;
            $parts[$index] = [...$parts[$index], 'isEmphasized' => true, 'isCallName' => $callNameIndex !== false];
        }
        $surname = $this->resolveSingleRelatedItem($this->birthName);
        $add($surname === null ? [] : [$surname], 'getSnName');
        $add($this->nameSuffix, 'getNameSuffixShort', 'getNameSuffixLong');

        return $parts;
    }

    /**
     * Returns the titles in front of the name, e.g. "Prof. Dr."
     */
    public function getTitleLabel(): string
    {
        return $this->joinRelatedValues($this->title, 'getTitleShort', 'getTitleLong');
    }

    /**
     * Returns the texts of all records, separated by spaces.
     */
    private function joinRelatedValues(?iterable $records, string ...$getters): string
    {
        $texts = [];
        foreach ($records ?? [] as $record) {
            $texts[] = $this->readRelatedValue($record, ...$getters);
        }

        return implode(' ', array_filter($texts, static fn (string $text): bool => $text !== ''));
    }

    /**
     * Returns all given names separated by spaces.
     *
     * @return string
     */
    public function getDisplayGivenNames(): string
    {
        $names = [];
        foreach ($this->firstName ?? [] as $givenName) {
            $names[] = trim((string)$givenName->getGnName());
        }

        return implode(' ', array_filter($names, static fn (string $name): bool => $name !== ''));
    }

    /**
     * Returns the surname from relation data.
     *
     * @return string
     */
    public function getDisplaySurname(): string
    {
        return $this->readRelatedValue($this->birthName, 'getSnName');
    }

    /**
     * Returns the birth date in refined partial-date format.
     *
     * @return string
     */
    public function getFormattedBirthDate(): string
    {
        return $this->formatPartialDate((int)$this->birthDay, (int)$this->birthMonth, (int)$this->birthYear);
    }

    /**
     * Returns the death date in refined partial-date format.
     *
     * @return string
     */
    public function getFormattedDeathDate(): string
    {
        return $this->formatPartialDate((int)$this->deathDay, (int)$this->deathMonth, (int)$this->deathYear);
    }

    /**
     * Returns the birth date with its precision, or null without a date.
     */
    public function getDisplayBirthDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->birthPrecision,
            $this->formatPartialDate((int)$this->birthDay, (int)$this->birthMonth, (int)$this->birthYear),
            $this->formatPartialDate((int)$this->birthDayTwo, (int)$this->birthMonthTwo, (int)$this->birthYearTwo)
        );
    }

    /**
     * Returns the baptism date with its precision, or null without a date.
     */
    public function getDisplayBaptismDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->baptismPrecision,
            $this->formatPartialDate((int)$this->baptismDay, (int)$this->baptismMonth, (int)$this->baptismYear),
            $this->formatPartialDate((int)$this->baptismDayTwo, (int)$this->baptismMonthTwo, (int)$this->baptismYearTwo)
        );
    }

    /**
     * Returns the death date with its precision, or null without a date.
     */
    public function getDisplayDeathDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->deathPrecision,
            $this->formatPartialDate((int)$this->deathDay, (int)$this->deathMonth, (int)$this->deathYear),
            $this->formatPartialDate((int)$this->deathDayTwo, (int)$this->deathMonthTwo, (int)$this->deathYearTwo)
        );
    }

    /**
     * Returns the burial date with its precision, or null without a date.
     */
    public function getDisplayBurialDate(): ?DisplayDate
    {
        return DisplayDate::create(
            (int)$this->burialPrecision,
            $this->formatPartialDate((int)$this->burialDay, (int)$this->burialMonth, (int)$this->burialYear),
            $this->formatPartialDate((int)$this->burialDayTwo, (int)$this->burialMonthTwo, (int)$this->burialYearTwo)
        );
    }

    /**
     * Returns computed age in years if it can be calculated.
     *
     * Legacy-aligned behavior:
     * - If death date exists, compute age at death.
     * - If death year is unknown but birth year suggests likely alive,
     *   compute age against current date.
     * - Otherwise return null.
     */
    public function getComputedAge(): ?int
    {
        $birthYear = (int)$this->birthYear;
        if ($birthYear <= 0) {
            return null;
        }

        $birthMonth = (int)$this->birthMonth;
        $birthDay = (int)$this->birthDay;

        $deathYear = (int)$this->deathYear;
        $deathMonth = (int)$this->deathMonth;
        $deathDay = (int)$this->deathDay;

        if ($deathYear <= 0) {
            if (!$this->isProbablyAlive()) {
                return null;
            }

            $deathYear = (int)date('Y');
            $deathMonth = (int)date('n');
            $deathDay = (int)date('j');
        }

        $age = $deathYear - $birthYear;
        if ($birthMonth > 0 && $deathMonth > 0) {
            $monthDiff = $deathMonth - $birthMonth;
            if ($monthDiff < 0) {
                $age -= 1;
            } elseif ($monthDiff === 0 && $birthDay > 0 && $deathDay > 0 && $deathDay < $birthDay) {
                $age -= 1;
            }
        }

        return $age >= 0 ? $age : null;
    }

    /**
     * Returns whether the person is probably still alive: a death year is missing, the person is not
     * marked as deceased and not older than the configured maximum age.
     */
    public function isProbablyAlive(): bool
    {
        if ((int)$this->deathYear !== 0 || $this->deceased) {
            return false;
        }

        if ($this->isAddressInUse()) {
            return true;
        }

        return (int)$this->birthYear >= ((int)date('Y') - $this->getAliveMaxAge());
    }

    /**
     * Returns age label formatted for frontend output.
     */
    public function getComputedAgeLabel(): string
    {
        $age = $this->getComputedAge();

        return $age === null ? '' : '(' . $age . ')';
    }

    /**
     * Sets runtime threshold for alive age estimation.
     */
    public function setAliveMaxAge(int $aliveMaxAge): void
    {
        $this->aliveMaxAge = max(1, $aliveMaxAge);
    }

    /**
     * Returns runtime threshold for alive age estimation.
     */
    public function getAliveMaxAge(): int
    {
        return max(1, (int)$this->aliveMaxAge);
    }

    /**
     * Returns last modification date as DateTime object.
     */
    public function getLastModifiedDate(): ?\DateTimeImmutable
    {
        if ($this->tstamp <= 0) {
            return null;
        }

        return (new \DateTimeImmutable('@' . $this->tstamp))
            ->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /**
     * Sets runtime format for last modified date output.
     */
    public function setLastModifiedDateFormat(string $lastModifiedDateFormat): void
    {
        $this->lastModifiedDateFormat = trim($lastModifiedDateFormat) !== '' ? trim($lastModifiedDateFormat) : 'd.m.Y';
    }

    /**
     * Returns runtime format for last modified date output.
     */
    public function getLastModifiedDateFormat(): string
    {
        return $this->lastModifiedDateFormat !== '' ? $this->lastModifiedDateFormat : 'd.m.Y';
    }

    /**
     * Returns last modified date formatted for frontend output.
     */
    public function getLastModifiedDateLabel(): string
    {
        $date = $this->getLastModifiedDate();
        if ($date === null) {
            return '';
        }

        return $date->format($this->getLastModifiedDateFormat());
    }

    /**
     * Returns birth location label.
     *
     * @return string
     */
    public function getBirthLocationLabel(): string
    {
        return $this->readRelatedValue($this->birthLocation, 'getLabelName');
    }

    /**
     * Returns death location label.
     *
     * @return string
     */
    public function getDeathLocationLabel(): string
    {
        return $this->readRelatedValue($this->deathLocation, 'getLabelName');
    }

    /**
     * Returns only the city of birth, for lists.
     */
    public function getBirthCity(): string
    {
        return $this->readRelatedValue($this->birthLocation, 'getCity', 'getLabelName');
    }

    /**
     * Returns only the city of baptism, for its comment.
     */
    public function getBaptismCity(): string
    {
        return $this->readRelatedValue($this->baptismLocation, 'getCity', 'getLabelName');
    }

    /**
     * Returns only the city of death, for lists.
     */
    public function getDeathCity(): string
    {
        return $this->readRelatedValue($this->deathLocation, 'getCity', 'getLabelName');
    }

    /**
     * Returns only the city of burial, for its comment.
     */
    public function getBurialCity(): string
    {
        return $this->readRelatedValue($this->burialLocation, 'getCity', 'getLabelName');
    }

    /**
     * Returns only the cities where the person lives or lived, for lists.
     */
    public function getLivingCities(): string
    {
        $cities = [];
        foreach ($this->getLivingPlaces() as $place) {
            $cities[] = $this->readRelatedValue($place, 'getCity', 'getLabelName');
        }

        return implode(', ', array_unique(array_filter($cities)));
    }

    /**
     * Returns detailed birth location label with city, region and country.
     */
    public function getBirthLocationDetails(): string
    {
        return $this->buildLocationDetails($this->birthLocation);
    }

    /**
     * Returns detailed death location label with city, region and country.
     */
    public function getDeathLocationDetails(): string
    {
        return $this->buildLocationDetails($this->deathLocation);
    }

    /**
     * Returns the places where the person lives or lived with city, region and country.
     *
     * @return list<string>
     */
    public function getLivingPlaceDetails(): array
    {
        return array_column($this->getLivingPlaceEntries(), 'text');
    }

    /**
     * The same with the records of the places.
     *
     * @return list<array{text:string, place:Location}>
     */
    public function getLivingPlaceEntries(): array
    {
        return $this->describePlaces($this->getLivingPlaces());
    }

    /**
     * The same without the place of the current address, for pages that show the address.
     *
     * @return list<array{text:string, place:Location}>
     */
    public function getResidenceEntries(): array
    {
        return $this->describePlaces($this->findResidencePlaces());
    }

    /**
     * Every text is returned only once.
     *
     * @param iterable<Location> $places
     * @return list<array{text:string, place:Location}>
     */
    private function describePlaces(iterable $places): array
    {
        $entries = [];
        foreach ($places as $place) {
            $text = $this->buildLocationDetails($place);
            if ($text !== '') {
                $entries[$text] ??= ['text' => $text, 'place' => $place];
            }
        }

        return array_values($entries);
    }

    /**
     * Returns detailed baptism location label with city, region and country.
     */
    public function getBaptismLocationDetails(): string
    {
        return $this->buildLocationDetails($this->baptismLocation);
    }

    /**
     * Returns detailed burial location label with city, region and country.
     */
    public function getBurialLocationDetails(): string
    {
        return $this->buildLocationDetails($this->burialLocation);
    }

    /**
     * Returns the complete address: street, zip code and city, region and country. It is empty if the address is not in use.
     *
     * @return list<string>
     */
    public function getAddressLines(): array
    {
        if (!$this->isAddressInUse()) {
            return [];
        }

        $location = $this->resolveSingleRelatedItem($this->city);
        $area = [];
        if ($location instanceof Location) {
            $area = [
                $this->readRelatedValue($location->getRegion(), 'getLocalName', 'getIsoCode'),
                $this->readRelatedValue($location->getCountry(), 'getShortNameLocal', 'getOfficialNameLocal', 'getIsoCodeA3'),
            ];
        }
        $lines = [
            ...array_map(trim(...), explode("\n", (string)$this->address)),
            $this->getAddressCityLine(),
            implode(', ', array_filter($area, static fn (string $part): bool => $part !== '')),
        ];

        return array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    /**
     * Returns the zip code and the city, which are one line of the address.
     */
    public function getAddressCityLine(): string
    {
        $location = $this->resolveSingleRelatedItem($this->city);
        $zip = trim($this->addressZip);
        if ($zip === '' && $location instanceof Location && $location->getZip() > 0) {
            $zip = (string)$location->getZip();
        }

        return trim($zip . ' ' . $this->getAddressCity());
    }

    /**
     * Returns only the city of the address.
     */
    public function getAddressCity(): string
    {
        return $this->readRelatedValue($this->city, 'getCity');
    }

    /**
     * Returns a link to a map with the house or, if its coordinates are not known, with the place.
     */
    public function getAddressMapUrl(): string
    {
        if ($this->getAddressLines() === []) {
            return '';
        }
        $location = $this->resolveSingleRelatedItem($this->city);
        $candidates = [[17, $this->addressLatitude, $this->addressLongitude]];
        if ($location instanceof Location) {
            $candidates[] = [13, $location->getLatitude(), $location->getLongitude()];
        }
        foreach ($candidates as [$zoom, $latitude, $longitude]) {
            $latitude = Address::normalizeCoordinate($latitude);
            $longitude = Address::normalizeCoordinate($longitude);
            if (Address::isCoordinate($latitude, 90) && Address::isCoordinate($longitude, 180)) {
                return sprintf('https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=%3$d/%1$s/%2$s', (float)$latitude, (float)$longitude, $zoom);
            }
        }

        return '';
    }

    /**
     * Returns profession label text.
     */
    public function getProfessionLabel(): string
    {
        return $this->readRelatedValue($this->profession, 'getProfession', 'getLabelName');
    }

    /**
     * Returns denomination label text.
     */
    public function getDenominationLabel(): string
    {
        return $this->readRelatedValue($this->denomination, 'getLongTitle', 'getShortTitle', 'getLabelName');
    }
}

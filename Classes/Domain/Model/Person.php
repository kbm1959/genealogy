<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;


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

    /**
     * day of birth
     *
     * @var int
     */
    protected $birthDay = '';

    /**
     * month of birth
     *
     * @var int
     */
    protected $birthMonth = '';

    /**
     * year of birth
     *
     * @var int
     */
    protected $birthYear = 0;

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
     * deathMonth
     *
     * @var int
     */
    protected $deathMonth = 0;

    /**
     * deathYear
     *
     * @var int
     */
    protected $deathYear = 0;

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
     * burialMonth
     *
     * @var int
     */
    protected $burialMonth = 0;

    /**
     * burialYear
     *
     * @var int
     */
    protected $burialYear = 0;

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
     * baptismMonth
     *
     * @var int
     */
    protected $baptismMonth = 0;

    /**
     * baptimsYear
     *
     * @var int
     */
    protected $baptimsYear = 0;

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
     * @var \TYPO3\CMS\Extbase\Domain\Model\FileReference
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $media = null;

    /**
     * mediaTitle
     *
     * @var string
     */
    protected $mediaTitle = '';

    /**
     * mediaPoster
     *
     * @var \TYPO3\CMS\Extbase\Domain\Model\FileReference
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $mediaPoster = null;

    /**
     * image
     *
     * @var \TYPO3\CMS\Extbase\Domain\Model\FileReference
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $image = null;

    /**
     * imageCaption
     *
     * @var string
     */
    protected $imageCaption = '';

    /**
     * imageTitletext
     *
     * @var string
     */
    protected $imageTitletext = '';

    /**
     * imageAlttext
     *
     * @var string
     */
    protected $imageAlttext = '';

    /**
     * email
     *
     * @var string
     */
    protected $email = '';

    /**
     * labelName
     *
     * @var string
     */
    protected $labelName = '';

    /**
     * enter surname of that person
     *
     * @var \KBM\Genealogy\Domain\Model\Surnames
     */
    protected $birthName = null;

    /**
     * Enter all givennames of that person
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Givennames>
     */
    protected $firstName = null;

    /**
     * select father of that person
     *
     * @var \KBM\Genealogy\Domain\Model\Person
     */
    protected $father = null;

    /**
     * select mother of that person
     *
     * @var \KBM\Genealogy\Domain\Model\Person
     */
    protected $mother = null;

    /**
     * select birth location
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $birthLocation = null;

    /**
     * select source of birth information
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    protected $birthSource = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Profession>
     */
    protected $profession = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $deathLocation = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    protected $deathSource = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $burialLocation = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    protected $burialSource = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $baptimsLocation = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    protected $baptimsSource = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $city = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Location
     */
    protected $lifeLocation = null;

    /**
     * select profession
     *
     * @var \KBM\Genealogy\Domain\Model\Denomination
     */
    protected $denomination = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Titles>
     */
    protected $title = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\NameSuffixes>
     */
    protected $nameSuffix = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\TitleSuffixes>
     */
    protected $titleSuffix = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\FurtherRelation>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $relation = null;

    /**
     * select profession
     *
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Marriage>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $partners = null;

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
        $this->firstName = $this->firstName ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->birthSource = $this->birthSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->profession = $this->profession ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->deathSource = $this->deathSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->burialSource = $this->burialSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->baptimsSource = $this->baptimsSource ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->title = $this->title ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->nameSuffix = $this->nameSuffix ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->titleSuffix = $this->titleSuffix ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->relation = $this->relation ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $this->partners = $this->partners ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
    }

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
     * @param string $birthDay
     * @return void
     */
    public function setBirthDay(string $birthDay)
    {
        $this->birthDay = $birthDay;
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
     * @param string $birthMonth
     * @return void
     */
    public function setBirthMonth(string $birthMonth)
    {
        $this->birthMonth = $birthMonth;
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
     * Returns the deathMonth
     *
     * @return int
     */
    public function getDeathMonth()
    {
        return $this->deathMonth;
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
     * Returns the deathYear
     *
     * @return int
     */
    public function getDeathYear()
    {
        return $this->deathYear;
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
     * Returns the burialMonth
     *
     * @return int
     */
    public function getBurialMonth()
    {
        return $this->burialMonth;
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
     * Returns the burialYear
     *
     * @return int
     */
    public function getBurialYear()
    {
        return $this->burialYear;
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
     * Returns the baptismMonth
     *
     * @return int
     */
    public function getBaptismMonth()
    {
        return $this->baptismMonth;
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
     * Returns the baptimsYear
     *
     * @return int
     */
    public function getBaptimsYear()
    {
        return $this->baptimsYear;
    }

    /**
     * Sets the baptimsYear
     *
     * @param int $baptimsYear
     * @return void
     */
    public function setBaptimsYear(int $baptimsYear)
    {
        $this->baptimsYear = $baptimsYear;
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
     * @return \TYPO3\CMS\Extbase\Domain\Model\FileReference
     */
    public function getMedia()
    {
        return $this->media;
    }

    /**
     * Sets the media
     *
     * @param \TYPO3\CMS\Extbase\Domain\Model\FileReference $media
     * @return void
     */
    public function setMedia(\TYPO3\CMS\Extbase\Domain\Model\FileReference $media)
    {
        $this->media = $media;
    }

    /**
     * Returns the mediaTitle
     *
     * @return string
     */
    public function getMediaTitle()
    {
        return $this->mediaTitle;
    }

    /**
     * Sets the mediaTitle
     *
     * @param string $mediaTitle
     * @return void
     */
    public function setMediaTitle(string $mediaTitle)
    {
        $this->mediaTitle = $mediaTitle;
    }

    /**
     * Returns the mediaPoster
     *
     * @return \TYPO3\CMS\Extbase\Domain\Model\FileReference
     */
    public function getMediaPoster()
    {
        return $this->mediaPoster;
    }

    /**
     * Sets the mediaPoster
     *
     * @param \TYPO3\CMS\Extbase\Domain\Model\FileReference $mediaPoster
     * @return void
     */
    public function setMediaPoster(\TYPO3\CMS\Extbase\Domain\Model\FileReference $mediaPoster)
    {
        $this->mediaPoster = $mediaPoster;
    }

    /**
     * Returns the image
     *
     * @return \TYPO3\CMS\Extbase\Domain\Model\FileReference
     */
    public function getImage()
    {
        return $this->image;
    }

    /**
     * Sets the image
     *
     * @param \TYPO3\CMS\Extbase\Domain\Model\FileReference $image
     * @return void
     */
    public function setImage(\TYPO3\CMS\Extbase\Domain\Model\FileReference $image)
    {
        $this->image = $image;
    }

    /**
     * Returns the imageCaption
     *
     * @return string
     */
    public function getImageCaption()
    {
        return $this->imageCaption;
    }

    /**
     * Sets the imageCaption
     *
     * @param string $imageCaption
     * @return void
     */
    public function setImageCaption(string $imageCaption)
    {
        $this->imageCaption = $imageCaption;
    }

    /**
     * Returns the imageTitletext
     *
     * @return string
     */
    public function getImageTitletext()
    {
        return $this->imageTitletext;
    }

    /**
     * Sets the imageTitletext
     *
     * @param string $imageTitletext
     * @return void
     */
    public function setImageTitletext(string $imageTitletext)
    {
        $this->imageTitletext = $imageTitletext;
    }

    /**
     * Returns the imageAlttext
     *
     * @return string
     */
    public function getImageAlttext()
    {
        return $this->imageAlttext;
    }

    /**
     * Sets the imageAlttext
     *
     * @param string $imageAlttext
     * @return void
     */
    public function setImageAlttext(string $imageAlttext)
    {
        $this->imageAlttext = $imageAlttext;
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
     * Returns the labelName
     *
     * @return string
     */
    public function getLabelName()
    {
        return $this->labelName;
    }

    /**
     * Sets the labelName
     *
     * @param string $labelName
     * @return void
     */
    public function setLabelName(string $labelName)
    {
        $this->labelName = $labelName;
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
     * @param \KBM\Genealogy\Domain\Model\Source $baptimsSource
     * @return void
     */
    public function addBaptimsSource(\KBM\Genealogy\Domain\Model\Source $baptimsSource)
    {
        $this->baptimsSource->attach($baptimsSource);
    }

    /**
     * Removes a Source
     *
     * @param \KBM\Genealogy\Domain\Model\Source $baptimsSourceToRemove The Source to be removed
     * @return void
     */
    public function removeBaptimsSource(\KBM\Genealogy\Domain\Model\Source $baptimsSourceToRemove)
    {
        $this->baptimsSource->detach($baptimsSourceToRemove);
    }

    /**
     * Returns the baptimsSource
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source>
     */
    public function getBaptimsSource()
    {
        return $this->baptimsSource;
    }

    /**
     * Sets the baptimsSource
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Source> $baptimsSource
     * @return void
     */
    public function setBaptimsSource(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $baptimsSource)
    {
        $this->baptimsSource = $baptimsSource;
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
     * Adds a TitleSuffixes
     *
     * @param \KBM\Genealogy\Domain\Model\TitleSuffixes $titleSuffix
     * @return void
     */
    public function addTitleSuffix(\KBM\Genealogy\Domain\Model\TitleSuffixes $titleSuffix)
    {
        $this->titleSuffix->attach($titleSuffix);
    }

    /**
     * Removes a TitleSuffixes
     *
     * @param \KBM\Genealogy\Domain\Model\TitleSuffixes $titleSuffixToRemove The TitleSuffixes to be removed
     * @return void
     */
    public function removeTitleSuffix(\KBM\Genealogy\Domain\Model\TitleSuffixes $titleSuffixToRemove)
    {
        $this->titleSuffix->detach($titleSuffixToRemove);
    }

    /**
     * Returns the titleSuffix
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\TitleSuffixes>
     */
    public function getTitleSuffix()
    {
        return $this->titleSuffix;
    }

    /**
     * Sets the titleSuffix
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\TitleSuffixes> $titleSuffix
     * @return void
     */
    public function setTitleSuffix(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $titleSuffix)
    {
        $this->titleSuffix = $titleSuffix;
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
     * Returns the baptimsLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getBaptimsLocation()
    {
        return $this->baptimsLocation;
    }

    /**
     * Sets the baptimsLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $baptimsLocation
     * @return void
     */
    public function setBaptimsLocation(\KBM\Genealogy\Domain\Model\Location $baptimsLocation)
    {
        $this->baptimsLocation = $baptimsLocation;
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
     * Returns the lifeLocation
     *
     * @return \KBM\Genealogy\Domain\Model\Location
     */
    public function getLifeLocation()
    {
        return $this->lifeLocation;
    }

    /**
     * Sets the lifeLocation
     *
     * @param \KBM\Genealogy\Domain\Model\Location $lifeLocation
     * @return void
     */
    public function setLifeLocation(\KBM\Genealogy\Domain\Model\Location $lifeLocation)
    {
        $this->lifeLocation = $lifeLocation;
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
}

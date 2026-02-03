<?php

declare(strict_types=1);

namespace KBM\Genealogy\Tests\Unit\Domain\Model;

use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\TestingFramework\Core\AccessibleObjectInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test case
 *
 * @author Karl Molter <kontakt@karl-molter.de>
 */
class PersonTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Person|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Person::class,
            ['dummy']
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * @test
     */
    public function getBirthDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBirthDay()
        );
    }

    /**
     * @test
     */
    public function setBirthDayForIntSetsBirthDay(): void
    {
        $this->subject->setBirthDay(12);

        self::assertEquals(12, $this->subject->_get('birthDay'));
    }

    /**
     * @test
     */
    public function getBirthMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBirthMonth()
        );
    }

    /**
     * @test
     */
    public function setBirthMonthForIntSetsBirthMonth(): void
    {
        $this->subject->setBirthMonth(12);

        self::assertEquals(12, $this->subject->_get('birthMonth'));
    }

    /**
     * @test
     */
    public function getBirthYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBirthYear()
        );
    }

    /**
     * @test
     */
    public function setBirthYearForIntSetsBirthYear(): void
    {
        $this->subject->setBirthYear(12);

        self::assertEquals(12, $this->subject->_get('birthYear'));
    }

    /**
     * @test
     */
    public function getBirthPrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBirthPrecision()
        );
    }

    /**
     * @test
     */
    public function setBirthPrecisionForIntSetsBirthPrecision(): void
    {
        $this->subject->setBirthPrecision(12);

        self::assertEquals(12, $this->subject->_get('birthPrecision'));
    }

    /**
     * @test
     */
    public function getDeathDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDeathDay()
        );
    }

    /**
     * @test
     */
    public function setDeathDayForIntSetsDeathDay(): void
    {
        $this->subject->setDeathDay(12);

        self::assertEquals(12, $this->subject->_get('deathDay'));
    }

    /**
     * @test
     */
    public function getDeathMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDeathMonth()
        );
    }

    /**
     * @test
     */
    public function setDeathMonthForIntSetsDeathMonth(): void
    {
        $this->subject->setDeathMonth(12);

        self::assertEquals(12, $this->subject->_get('deathMonth'));
    }

    /**
     * @test
     */
    public function getDeathYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDeathYear()
        );
    }

    /**
     * @test
     */
    public function setDeathYearForIntSetsDeathYear(): void
    {
        $this->subject->setDeathYear(12);

        self::assertEquals(12, $this->subject->_get('deathYear'));
    }

    /**
     * @test
     */
    public function getDeathPrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDeathPrecision()
        );
    }

    /**
     * @test
     */
    public function setDeathPrecisionForIntSetsDeathPrecision(): void
    {
        $this->subject->setDeathPrecision(12);

        self::assertEquals(12, $this->subject->_get('deathPrecision'));
    }

    /**
     * @test
     */
    public function getBurialDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBurialDay()
        );
    }

    /**
     * @test
     */
    public function setBurialDayForIntSetsBurialDay(): void
    {
        $this->subject->setBurialDay(12);

        self::assertEquals(12, $this->subject->_get('burialDay'));
    }

    /**
     * @test
     */
    public function getBurialMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBurialMonth()
        );
    }

    /**
     * @test
     */
    public function setBurialMonthForIntSetsBurialMonth(): void
    {
        $this->subject->setBurialMonth(12);

        self::assertEquals(12, $this->subject->_get('burialMonth'));
    }

    /**
     * @test
     */
    public function getBurialYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBurialYear()
        );
    }

    /**
     * @test
     */
    public function setBurialYearForIntSetsBurialYear(): void
    {
        $this->subject->setBurialYear(12);

        self::assertEquals(12, $this->subject->_get('burialYear'));
    }

    /**
     * @test
     */
    public function getBurialPrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBurialPrecision()
        );
    }

    /**
     * @test
     */
    public function setBurialPrecisionForIntSetsBurialPrecision(): void
    {
        $this->subject->setBurialPrecision(12);

        self::assertEquals(12, $this->subject->_get('burialPrecision'));
    }

    /**
     * @test
     */
    public function getBaptismDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBaptismDay()
        );
    }

    /**
     * @test
     */
    public function setBaptismDayForIntSetsBaptismDay(): void
    {
        $this->subject->setBaptismDay(12);

        self::assertEquals(12, $this->subject->_get('baptismDay'));
    }

    /**
     * @test
     */
    public function getBaptismMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBaptismMonth()
        );
    }

    /**
     * @test
     */
    public function setBaptismMonthForIntSetsBaptismMonth(): void
    {
        $this->subject->setBaptismMonth(12);

        self::assertEquals(12, $this->subject->_get('baptismMonth'));
    }

    /**
     * @test
     */
    public function getBaptimsYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBaptimsYear()
        );
    }

    /**
     * @test
     */
    public function setBaptimsYearForIntSetsBaptimsYear(): void
    {
        $this->subject->setBaptimsYear(12);

        self::assertEquals(12, $this->subject->_get('baptimsYear'));
    }

    /**
     * @test
     */
    public function getBaptismPrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getBaptismPrecision()
        );
    }

    /**
     * @test
     */
    public function setBaptismPrecisionForIntSetsBaptismPrecision(): void
    {
        $this->subject->setBaptismPrecision(12);

        self::assertEquals(12, $this->subject->_get('baptismPrecision'));
    }

    /**
     * @test
     */
    public function getCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getComment()
        );
    }

    /**
     * @test
     */
    public function setCommentForStringSetsComment(): void
    {
        $this->subject->setComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('comment'));
    }

    /**
     * @test
     */
    public function getAddressReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getAddress()
        );
    }

    /**
     * @test
     */
    public function setAddressForStringSetsAddress(): void
    {
        $this->subject->setAddress('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('address'));
    }

    /**
     * @test
     */
    public function getPhoneReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getPhone()
        );
    }

    /**
     * @test
     */
    public function setPhoneForStringSetsPhone(): void
    {
        $this->subject->setPhone('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('phone'));
    }

    /**
     * @test
     */
    public function getMobileReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getMobile()
        );
    }

    /**
     * @test
     */
    public function setMobileForStringSetsMobile(): void
    {
        $this->subject->setMobile('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('mobile'));
    }

    /**
     * @test
     */
    public function getAddressInUseReturnsInitialValueForBool(): void
    {
        self::assertFalse($this->subject->getAddressInUse());
    }

    /**
     * @test
     */
    public function setAddressInUseForBoolSetsAddressInUse(): void
    {
        $this->subject->setAddressInUse(true);

        self::assertEquals(true, $this->subject->_get('addressInUse'));
    }

    /**
     * @test
     */
    public function getGenderReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getGender()
        );
    }

    /**
     * @test
     */
    public function setGenderForStringSetsGender(): void
    {
        $this->subject->setGender('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('gender'));
    }

    /**
     * @test
     */
    public function getDeathReasonReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getDeathReason()
        );
    }

    /**
     * @test
     */
    public function setDeathReasonForStringSetsDeathReason(): void
    {
        $this->subject->setDeathReason('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('deathReason'));
    }

    /**
     * @test
     */
    public function getEducationReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getEducation()
        );
    }

    /**
     * @test
     */
    public function setEducationForStringSetsEducation(): void
    {
        $this->subject->setEducation('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('education'));
    }

    /**
     * @test
     */
    public function getSourceGeneralReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSourceGeneral()
        );
    }

    /**
     * @test
     */
    public function setSourceGeneralForStringSetsSourceGeneral(): void
    {
        $this->subject->setSourceGeneral('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('sourceGeneral'));
    }

    /**
     * @test
     */
    public function getMediaReturnsInitialValueForFileReference(): void
    {
        self::assertEquals(
            null,
            $this->subject->getMedia()
        );
    }

    /**
     * @test
     */
    public function setMediaForFileReferenceSetsMedia(): void
    {
        $fileReferenceFixture = new \TYPO3\CMS\Extbase\Domain\Model\FileReference();
        $this->subject->setMedia($fileReferenceFixture);

        self::assertEquals($fileReferenceFixture, $this->subject->_get('media'));
    }

    /**
     * @test
     */
    public function getMediaTitleReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getMediaTitle()
        );
    }

    /**
     * @test
     */
    public function setMediaTitleForStringSetsMediaTitle(): void
    {
        $this->subject->setMediaTitle('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('mediaTitle'));
    }

    /**
     * @test
     */
    public function getMediaPosterReturnsInitialValueForFileReference(): void
    {
        self::assertEquals(
            null,
            $this->subject->getMediaPoster()
        );
    }

    /**
     * @test
     */
    public function setMediaPosterForFileReferenceSetsMediaPoster(): void
    {
        $fileReferenceFixture = new \TYPO3\CMS\Extbase\Domain\Model\FileReference();
        $this->subject->setMediaPoster($fileReferenceFixture);

        self::assertEquals($fileReferenceFixture, $this->subject->_get('mediaPoster'));
    }

    /**
     * @test
     */
    public function getImageReturnsInitialValueForFileReference(): void
    {
        self::assertEquals(
            null,
            $this->subject->getImage()
        );
    }

    /**
     * @test
     */
    public function setImageForFileReferenceSetsImage(): void
    {
        $fileReferenceFixture = new \TYPO3\CMS\Extbase\Domain\Model\FileReference();
        $this->subject->setImage($fileReferenceFixture);

        self::assertEquals($fileReferenceFixture, $this->subject->_get('image'));
    }

    /**
     * @test
     */
    public function getImageCaptionReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getImageCaption()
        );
    }

    /**
     * @test
     */
    public function setImageCaptionForStringSetsImageCaption(): void
    {
        $this->subject->setImageCaption('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('imageCaption'));
    }

    /**
     * @test
     */
    public function getImageTitletextReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getImageTitletext()
        );
    }

    /**
     * @test
     */
    public function setImageTitletextForStringSetsImageTitletext(): void
    {
        $this->subject->setImageTitletext('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('imageTitletext'));
    }

    /**
     * @test
     */
    public function getImageAlttextReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getImageAlttext()
        );
    }

    /**
     * @test
     */
    public function setImageAlttextForStringSetsImageAlttext(): void
    {
        $this->subject->setImageAlttext('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('imageAlttext'));
    }

    /**
     * @test
     */
    public function getEmailReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getEmail()
        );
    }

    /**
     * @test
     */
    public function setEmailForStringSetsEmail(): void
    {
        $this->subject->setEmail('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('email'));
    }

    /**
     * @test
     */
    public function getLabelNameReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLabelName()
        );
    }

    /**
     * @test
     */
    public function setLabelNameForStringSetsLabelName(): void
    {
        $this->subject->setLabelName('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('labelName'));
    }

    /**
     * @test
     */
    public function getBirthNameReturnsInitialValueForSurnames(): void
    {
        self::assertEquals(
            null,
            $this->subject->getBirthName()
        );
    }

    /**
     * @test
     */
    public function setBirthNameForSurnamesSetsBirthName(): void
    {
        $birthNameFixture = new \KBM\Genealogy\Domain\Model\Surnames();
        $this->subject->setBirthName($birthNameFixture);

        self::assertEquals($birthNameFixture, $this->subject->_get('birthName'));
    }

    /**
     * @test
     */
    public function getFirstNameReturnsInitialValueForGivennames(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getFirstName()
        );
    }

    /**
     * @test
     */
    public function setFirstNameForObjectStorageContainingGivennamesSetsFirstName(): void
    {
        $firstName = new \KBM\Genealogy\Domain\Model\Givennames();
        $objectStorageHoldingExactlyOneFirstName = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneFirstName->attach($firstName);
        $this->subject->setFirstName($objectStorageHoldingExactlyOneFirstName);

        self::assertEquals($objectStorageHoldingExactlyOneFirstName, $this->subject->_get('firstName'));
    }

    /**
     * @test
     */
    public function addFirstNameToObjectStorageHoldingFirstName(): void
    {
        $firstName = new \KBM\Genealogy\Domain\Model\Givennames();
        $firstNameObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $firstNameObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($firstName));
        $this->subject->_set('firstName', $firstNameObjectStorageMock);

        $this->subject->addFirstName($firstName);
    }

    /**
     * @test
     */
    public function removeFirstNameFromObjectStorageHoldingFirstName(): void
    {
        $firstName = new \KBM\Genealogy\Domain\Model\Givennames();
        $firstNameObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $firstNameObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($firstName));
        $this->subject->_set('firstName', $firstNameObjectStorageMock);

        $this->subject->removeFirstName($firstName);
    }

    /**
     * @test
     */
    public function getFatherReturnsInitialValueForPerson(): void
    {
        self::assertEquals(
            null,
            $this->subject->getFather()
        );
    }

    /**
     * @test
     */
    public function setFatherForPersonSetsFather(): void
    {
        $fatherFixture = new \KBM\Genealogy\Domain\Model\Person();
        $this->subject->setFather($fatherFixture);

        self::assertEquals($fatherFixture, $this->subject->_get('father'));
    }

    /**
     * @test
     */
    public function getMotherReturnsInitialValueForPerson(): void
    {
        self::assertEquals(
            null,
            $this->subject->getMother()
        );
    }

    /**
     * @test
     */
    public function setMotherForPersonSetsMother(): void
    {
        $motherFixture = new \KBM\Genealogy\Domain\Model\Person();
        $this->subject->setMother($motherFixture);

        self::assertEquals($motherFixture, $this->subject->_get('mother'));
    }

    /**
     * @test
     */
    public function getBirthLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getBirthLocation()
        );
    }

    /**
     * @test
     */
    public function setBirthLocationForLocationSetsBirthLocation(): void
    {
        $birthLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setBirthLocation($birthLocationFixture);

        self::assertEquals($birthLocationFixture, $this->subject->_get('birthLocation'));
    }

    /**
     * @test
     */
    public function getBirthSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getBirthSource()
        );
    }

    /**
     * @test
     */
    public function setBirthSourceForObjectStorageContainingSourceSetsBirthSource(): void
    {
        $birthSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneBirthSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneBirthSource->attach($birthSource);
        $this->subject->setBirthSource($objectStorageHoldingExactlyOneBirthSource);

        self::assertEquals($objectStorageHoldingExactlyOneBirthSource, $this->subject->_get('birthSource'));
    }

    /**
     * @test
     */
    public function addBirthSourceToObjectStorageHoldingBirthSource(): void
    {
        $birthSource = new \KBM\Genealogy\Domain\Model\Source();
        $birthSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $birthSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($birthSource));
        $this->subject->_set('birthSource', $birthSourceObjectStorageMock);

        $this->subject->addBirthSource($birthSource);
    }

    /**
     * @test
     */
    public function removeBirthSourceFromObjectStorageHoldingBirthSource(): void
    {
        $birthSource = new \KBM\Genealogy\Domain\Model\Source();
        $birthSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $birthSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($birthSource));
        $this->subject->_set('birthSource', $birthSourceObjectStorageMock);

        $this->subject->removeBirthSource($birthSource);
    }

    /**
     * @test
     */
    public function getProfessionReturnsInitialValueForProfession(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getProfession()
        );
    }

    /**
     * @test
     */
    public function setProfessionForObjectStorageContainingProfessionSetsProfession(): void
    {
        $profession = new \KBM\Genealogy\Domain\Model\Profession();
        $objectStorageHoldingExactlyOneProfession = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneProfession->attach($profession);
        $this->subject->setProfession($objectStorageHoldingExactlyOneProfession);

        self::assertEquals($objectStorageHoldingExactlyOneProfession, $this->subject->_get('profession'));
    }

    /**
     * @test
     */
    public function addProfessionToObjectStorageHoldingProfession(): void
    {
        $profession = new \KBM\Genealogy\Domain\Model\Profession();
        $professionObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $professionObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($profession));
        $this->subject->_set('profession', $professionObjectStorageMock);

        $this->subject->addProfession($profession);
    }

    /**
     * @test
     */
    public function removeProfessionFromObjectStorageHoldingProfession(): void
    {
        $profession = new \KBM\Genealogy\Domain\Model\Profession();
        $professionObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $professionObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($profession));
        $this->subject->_set('profession', $professionObjectStorageMock);

        $this->subject->removeProfession($profession);
    }

    /**
     * @test
     */
    public function getDeathLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getDeathLocation()
        );
    }

    /**
     * @test
     */
    public function setDeathLocationForLocationSetsDeathLocation(): void
    {
        $deathLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setDeathLocation($deathLocationFixture);

        self::assertEquals($deathLocationFixture, $this->subject->_get('deathLocation'));
    }

    /**
     * @test
     */
    public function getDeathSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getDeathSource()
        );
    }

    /**
     * @test
     */
    public function setDeathSourceForObjectStorageContainingSourceSetsDeathSource(): void
    {
        $deathSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneDeathSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneDeathSource->attach($deathSource);
        $this->subject->setDeathSource($objectStorageHoldingExactlyOneDeathSource);

        self::assertEquals($objectStorageHoldingExactlyOneDeathSource, $this->subject->_get('deathSource'));
    }

    /**
     * @test
     */
    public function addDeathSourceToObjectStorageHoldingDeathSource(): void
    {
        $deathSource = new \KBM\Genealogy\Domain\Model\Source();
        $deathSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $deathSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($deathSource));
        $this->subject->_set('deathSource', $deathSourceObjectStorageMock);

        $this->subject->addDeathSource($deathSource);
    }

    /**
     * @test
     */
    public function removeDeathSourceFromObjectStorageHoldingDeathSource(): void
    {
        $deathSource = new \KBM\Genealogy\Domain\Model\Source();
        $deathSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $deathSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($deathSource));
        $this->subject->_set('deathSource', $deathSourceObjectStorageMock);

        $this->subject->removeDeathSource($deathSource);
    }

    /**
     * @test
     */
    public function getBurialLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getBurialLocation()
        );
    }

    /**
     * @test
     */
    public function setBurialLocationForLocationSetsBurialLocation(): void
    {
        $burialLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setBurialLocation($burialLocationFixture);

        self::assertEquals($burialLocationFixture, $this->subject->_get('burialLocation'));
    }

    /**
     * @test
     */
    public function getBurialSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getBurialSource()
        );
    }

    /**
     * @test
     */
    public function setBurialSourceForObjectStorageContainingSourceSetsBurialSource(): void
    {
        $burialSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneBurialSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneBurialSource->attach($burialSource);
        $this->subject->setBurialSource($objectStorageHoldingExactlyOneBurialSource);

        self::assertEquals($objectStorageHoldingExactlyOneBurialSource, $this->subject->_get('burialSource'));
    }

    /**
     * @test
     */
    public function addBurialSourceToObjectStorageHoldingBurialSource(): void
    {
        $burialSource = new \KBM\Genealogy\Domain\Model\Source();
        $burialSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $burialSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($burialSource));
        $this->subject->_set('burialSource', $burialSourceObjectStorageMock);

        $this->subject->addBurialSource($burialSource);
    }

    /**
     * @test
     */
    public function removeBurialSourceFromObjectStorageHoldingBurialSource(): void
    {
        $burialSource = new \KBM\Genealogy\Domain\Model\Source();
        $burialSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $burialSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($burialSource));
        $this->subject->_set('burialSource', $burialSourceObjectStorageMock);

        $this->subject->removeBurialSource($burialSource);
    }

    /**
     * @test
     */
    public function getBaptimsLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getBaptimsLocation()
        );
    }

    /**
     * @test
     */
    public function setBaptimsLocationForLocationSetsBaptimsLocation(): void
    {
        $baptimsLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setBaptimsLocation($baptimsLocationFixture);

        self::assertEquals($baptimsLocationFixture, $this->subject->_get('baptimsLocation'));
    }

    /**
     * @test
     */
    public function getBaptimsSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getBaptimsSource()
        );
    }

    /**
     * @test
     */
    public function setBaptimsSourceForObjectStorageContainingSourceSetsBaptimsSource(): void
    {
        $baptimsSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneBaptimsSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneBaptimsSource->attach($baptimsSource);
        $this->subject->setBaptimsSource($objectStorageHoldingExactlyOneBaptimsSource);

        self::assertEquals($objectStorageHoldingExactlyOneBaptimsSource, $this->subject->_get('baptimsSource'));
    }

    /**
     * @test
     */
    public function addBaptimsSourceToObjectStorageHoldingBaptimsSource(): void
    {
        $baptimsSource = new \KBM\Genealogy\Domain\Model\Source();
        $baptimsSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $baptimsSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($baptimsSource));
        $this->subject->_set('baptimsSource', $baptimsSourceObjectStorageMock);

        $this->subject->addBaptimsSource($baptimsSource);
    }

    /**
     * @test
     */
    public function removeBaptimsSourceFromObjectStorageHoldingBaptimsSource(): void
    {
        $baptimsSource = new \KBM\Genealogy\Domain\Model\Source();
        $baptimsSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $baptimsSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($baptimsSource));
        $this->subject->_set('baptimsSource', $baptimsSourceObjectStorageMock);

        $this->subject->removeBaptimsSource($baptimsSource);
    }

    /**
     * @test
     */
    public function getCityReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getCity()
        );
    }

    /**
     * @test
     */
    public function setCityForLocationSetsCity(): void
    {
        $cityFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setCity($cityFixture);

        self::assertEquals($cityFixture, $this->subject->_get('city'));
    }

    /**
     * @test
     */
    public function getLifeLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getLifeLocation()
        );
    }

    /**
     * @test
     */
    public function setLifeLocationForLocationSetsLifeLocation(): void
    {
        $lifeLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setLifeLocation($lifeLocationFixture);

        self::assertEquals($lifeLocationFixture, $this->subject->_get('lifeLocation'));
    }

    /**
     * @test
     */
    public function getDenominationReturnsInitialValueForDenomination(): void
    {
        self::assertEquals(
            null,
            $this->subject->getDenomination()
        );
    }

    /**
     * @test
     */
    public function setDenominationForDenominationSetsDenomination(): void
    {
        $denominationFixture = new \KBM\Genealogy\Domain\Model\Denomination();
        $this->subject->setDenomination($denominationFixture);

        self::assertEquals($denominationFixture, $this->subject->_get('denomination'));
    }

    /**
     * @test
     */
    public function getTitleReturnsInitialValueForTitles(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getTitle()
        );
    }

    /**
     * @test
     */
    public function setTitleForObjectStorageContainingTitlesSetsTitle(): void
    {
        $title = new \KBM\Genealogy\Domain\Model\Titles();
        $objectStorageHoldingExactlyOneTitle = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneTitle->attach($title);
        $this->subject->setTitle($objectStorageHoldingExactlyOneTitle);

        self::assertEquals($objectStorageHoldingExactlyOneTitle, $this->subject->_get('title'));
    }

    /**
     * @test
     */
    public function addTitleToObjectStorageHoldingTitle(): void
    {
        $title = new \KBM\Genealogy\Domain\Model\Titles();
        $titleObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $titleObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($title));
        $this->subject->_set('title', $titleObjectStorageMock);

        $this->subject->addTitle($title);
    }

    /**
     * @test
     */
    public function removeTitleFromObjectStorageHoldingTitle(): void
    {
        $title = new \KBM\Genealogy\Domain\Model\Titles();
        $titleObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $titleObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($title));
        $this->subject->_set('title', $titleObjectStorageMock);

        $this->subject->removeTitle($title);
    }

    /**
     * @test
     */
    public function getNameSuffixReturnsInitialValueForNameSuffixes(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getNameSuffix()
        );
    }

    /**
     * @test
     */
    public function setNameSuffixForObjectStorageContainingNameSuffixesSetsNameSuffix(): void
    {
        $nameSuffix = new \KBM\Genealogy\Domain\Model\NameSuffixes();
        $objectStorageHoldingExactlyOneNameSuffix = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneNameSuffix->attach($nameSuffix);
        $this->subject->setNameSuffix($objectStorageHoldingExactlyOneNameSuffix);

        self::assertEquals($objectStorageHoldingExactlyOneNameSuffix, $this->subject->_get('nameSuffix'));
    }

    /**
     * @test
     */
    public function addNameSuffixToObjectStorageHoldingNameSuffix(): void
    {
        $nameSuffix = new \KBM\Genealogy\Domain\Model\NameSuffixes();
        $nameSuffixObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $nameSuffixObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($nameSuffix));
        $this->subject->_set('nameSuffix', $nameSuffixObjectStorageMock);

        $this->subject->addNameSuffix($nameSuffix);
    }

    /**
     * @test
     */
    public function removeNameSuffixFromObjectStorageHoldingNameSuffix(): void
    {
        $nameSuffix = new \KBM\Genealogy\Domain\Model\NameSuffixes();
        $nameSuffixObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $nameSuffixObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($nameSuffix));
        $this->subject->_set('nameSuffix', $nameSuffixObjectStorageMock);

        $this->subject->removeNameSuffix($nameSuffix);
    }

    /**
     * @test
     */
    public function getTitleSuffixReturnsInitialValueForTitleSuffixes(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getTitleSuffix()
        );
    }

    /**
     * @test
     */
    public function setTitleSuffixForObjectStorageContainingTitleSuffixesSetsTitleSuffix(): void
    {
        $titleSuffix = new \KBM\Genealogy\Domain\Model\TitleSuffixes();
        $objectStorageHoldingExactlyOneTitleSuffix = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneTitleSuffix->attach($titleSuffix);
        $this->subject->setTitleSuffix($objectStorageHoldingExactlyOneTitleSuffix);

        self::assertEquals($objectStorageHoldingExactlyOneTitleSuffix, $this->subject->_get('titleSuffix'));
    }

    /**
     * @test
     */
    public function addTitleSuffixToObjectStorageHoldingTitleSuffix(): void
    {
        $titleSuffix = new \KBM\Genealogy\Domain\Model\TitleSuffixes();
        $titleSuffixObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $titleSuffixObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($titleSuffix));
        $this->subject->_set('titleSuffix', $titleSuffixObjectStorageMock);

        $this->subject->addTitleSuffix($titleSuffix);
    }

    /**
     * @test
     */
    public function removeTitleSuffixFromObjectStorageHoldingTitleSuffix(): void
    {
        $titleSuffix = new \KBM\Genealogy\Domain\Model\TitleSuffixes();
        $titleSuffixObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $titleSuffixObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($titleSuffix));
        $this->subject->_set('titleSuffix', $titleSuffixObjectStorageMock);

        $this->subject->removeTitleSuffix($titleSuffix);
    }

    /**
     * @test
     */
    public function getRelationReturnsInitialValueForFurtherRelation(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getRelation()
        );
    }

    /**
     * @test
     */
    public function setRelationForObjectStorageContainingFurtherRelationSetsRelation(): void
    {
        $relation = new \KBM\Genealogy\Domain\Model\FurtherRelation();
        $objectStorageHoldingExactlyOneRelation = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneRelation->attach($relation);
        $this->subject->setRelation($objectStorageHoldingExactlyOneRelation);

        self::assertEquals($objectStorageHoldingExactlyOneRelation, $this->subject->_get('relation'));
    }

    /**
     * @test
     */
    public function addRelationToObjectStorageHoldingRelation(): void
    {
        $relation = new \KBM\Genealogy\Domain\Model\FurtherRelation();
        $relationObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $relationObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($relation));
        $this->subject->_set('relation', $relationObjectStorageMock);

        $this->subject->addRelation($relation);
    }

    /**
     * @test
     */
    public function removeRelationFromObjectStorageHoldingRelation(): void
    {
        $relation = new \KBM\Genealogy\Domain\Model\FurtherRelation();
        $relationObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $relationObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($relation));
        $this->subject->_set('relation', $relationObjectStorageMock);

        $this->subject->removeRelation($relation);
    }

    /**
     * @test
     */
    public function getPartnersReturnsInitialValueForMarriage(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getPartners()
        );
    }

    /**
     * @test
     */
    public function setPartnersForObjectStorageContainingMarriageSetsPartners(): void
    {
        $partner = new \KBM\Genealogy\Domain\Model\Marriage();
        $objectStorageHoldingExactlyOnePartners = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOnePartners->attach($partner);
        $this->subject->setPartners($objectStorageHoldingExactlyOnePartners);

        self::assertEquals($objectStorageHoldingExactlyOnePartners, $this->subject->_get('partners'));
    }

    /**
     * @test
     */
    public function addPartnerToObjectStorageHoldingPartners(): void
    {
        $partner = new \KBM\Genealogy\Domain\Model\Marriage();
        $partnersObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $partnersObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($partner));
        $this->subject->_set('partners', $partnersObjectStorageMock);

        $this->subject->addPartner($partner);
    }

    /**
     * @test
     */
    public function removePartnerFromObjectStorageHoldingPartners(): void
    {
        $partner = new \KBM\Genealogy\Domain\Model\Marriage();
        $partnersObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $partnersObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($partner));
        $this->subject->_set('partners', $partnersObjectStorageMock);

        $this->subject->removePartner($partner);
    }
}

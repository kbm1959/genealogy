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
class MarriageTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Marriage|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Marriage::class,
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
    public function getMarriedReturnsInitialValueForBool(): void
    {
        self::assertFalse($this->subject->getMarried());
    }

    /**
     * @test
     */
    public function setMarriedForBoolSetsMarried(): void
    {
        $this->subject->setMarried(true);

        self::assertEquals(true, $this->subject->_get('married'));
    }

    /**
     * @test
     */
    public function getMarriageDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getMarriageDay()
        );
    }

    /**
     * @test
     */
    public function setMarriageDayForIntSetsMarriageDay(): void
    {
        $this->subject->setMarriageDay(12);

        self::assertEquals(12, $this->subject->_get('marriageDay'));
    }

    /**
     * @test
     */
    public function getMarriageMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getMarriageMonth()
        );
    }

    /**
     * @test
     */
    public function setMarriageMonthForIntSetsMarriageMonth(): void
    {
        $this->subject->setMarriageMonth(12);

        self::assertEquals(12, $this->subject->_get('marriageMonth'));
    }

    /**
     * @test
     */
    public function getMarriageYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getMarriageYear()
        );
    }

    /**
     * @test
     */
    public function setMarriageYearForIntSetsMarriageYear(): void
    {
        $this->subject->setMarriageYear(12);

        self::assertEquals(12, $this->subject->_get('marriageYear'));
    }

    /**
     * @test
     */
    public function getMarriagePrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getMarriagePrecision()
        );
    }

    /**
     * @test
     */
    public function setMarriagePrecisionForIntSetsMarriagePrecision(): void
    {
        $this->subject->setMarriagePrecision(12);

        self::assertEquals(12, $this->subject->_get('marriagePrecision'));
    }

    /**
     * @test
     */
    public function getDivorceDayReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDivorceDay()
        );
    }

    /**
     * @test
     */
    public function setDivorceDayForIntSetsDivorceDay(): void
    {
        $this->subject->setDivorceDay(12);

        self::assertEquals(12, $this->subject->_get('divorceDay'));
    }

    /**
     * @test
     */
    public function getDivorceMonthReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDivorceMonth()
        );
    }

    /**
     * @test
     */
    public function setDivorceMonthForIntSetsDivorceMonth(): void
    {
        $this->subject->setDivorceMonth(12);

        self::assertEquals(12, $this->subject->_get('divorceMonth'));
    }

    /**
     * @test
     */
    public function getDivorceYearReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDivorceYear()
        );
    }

    /**
     * @test
     */
    public function setDivorceYearForIntSetsDivorceYear(): void
    {
        $this->subject->setDivorceYear(12);

        self::assertEquals(12, $this->subject->_get('divorceYear'));
    }

    /**
     * @test
     */
    public function getDivorcePrecisionReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getDivorcePrecision()
        );
    }

    /**
     * @test
     */
    public function setDivorcePrecisionForIntSetsDivorcePrecision(): void
    {
        $this->subject->setDivorcePrecision(12);

        self::assertEquals(12, $this->subject->_get('divorcePrecision'));
    }

    /**
     * @test
     */
    public function getDivorcedReturnsInitialValueForBool(): void
    {
        self::assertFalse($this->subject->getDivorced());
    }

    /**
     * @test
     */
    public function setDivorcedForBoolSetsDivorced(): void
    {
        $this->subject->setDivorced(true);

        self::assertEquals(true, $this->subject->_get('divorced'));
    }

    /**
     * @test
     */
    public function getSortingPersonReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getSortingPerson()
        );
    }

    /**
     * @test
     */
    public function setSortingPersonForIntSetsSortingPerson(): void
    {
        $this->subject->setSortingPerson(12);

        self::assertEquals(12, $this->subject->_get('sortingPerson'));
    }

    /**
     * @test
     */
    public function getSortingSpouseReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getSortingSpouse()
        );
    }

    /**
     * @test
     */
    public function setSortingSpouseForIntSetsSortingSpouse(): void
    {
        $this->subject->setSortingSpouse(12);

        self::assertEquals(12, $this->subject->_get('sortingSpouse'));
    }

    /**
     * @test
     */
    public function getMCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getMComment()
        );
    }

    /**
     * @test
     */
    public function setMCommentForStringSetsMComment(): void
    {
        $this->subject->setMComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('mComment'));
    }

    /**
     * @test
     */
    public function getSpouseReturnsInitialValueForPerson(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getSpouse()
        );
    }

    /**
     * @test
     */
    public function setSpouseForObjectStorageContainingPersonSetsSpouse(): void
    {
        $spouse = new \KBM\Genealogy\Domain\Model\Person();
        $objectStorageHoldingExactlyOneSpouse = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneSpouse->attach($spouse);
        $this->subject->setSpouse($objectStorageHoldingExactlyOneSpouse);

        self::assertEquals($objectStorageHoldingExactlyOneSpouse, $this->subject->_get('spouse'));
    }

    /**
     * @test
     */
    public function addSpouseToObjectStorageHoldingSpouse(): void
    {
        $spouse = new \KBM\Genealogy\Domain\Model\Person();
        $spouseObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $spouseObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($spouse));
        $this->subject->_set('spouse', $spouseObjectStorageMock);

        $this->subject->addSpouse($spouse);
    }

    /**
     * @test
     */
    public function removeSpouseFromObjectStorageHoldingSpouse(): void
    {
        $spouse = new \KBM\Genealogy\Domain\Model\Person();
        $spouseObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $spouseObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($spouse));
        $this->subject->_set('spouse', $spouseObjectStorageMock);

        $this->subject->removeSpouse($spouse);
    }

    /**
     * @test
     */
    public function getMMarriageNameReturnsInitialValueForSurnames(): void
    {
        self::assertEquals(
            null,
            $this->subject->getMMarriageName()
        );
    }

    /**
     * @test
     */
    public function setMMarriageNameForSurnamesSetsMMarriageName(): void
    {
        $mMarriageNameFixture = new \KBM\Genealogy\Domain\Model\Surnames();
        $this->subject->setMMarriageName($mMarriageNameFixture);

        self::assertEquals($mMarriageNameFixture, $this->subject->_get('mMarriageName'));
    }

    /**
     * @test
     */
    public function getFMarriageNameReturnsInitialValueForSurnames(): void
    {
        self::assertEquals(
            null,
            $this->subject->getFMarriageName()
        );
    }

    /**
     * @test
     */
    public function setFMarriageNameForSurnamesSetsFMarriageName(): void
    {
        $fMarriageNameFixture = new \KBM\Genealogy\Domain\Model\Surnames();
        $this->subject->setFMarriageName($fMarriageNameFixture);

        self::assertEquals($fMarriageNameFixture, $this->subject->_get('fMarriageName'));
    }

    /**
     * @test
     */
    public function getMarriageLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getMarriageLocation()
        );
    }

    /**
     * @test
     */
    public function setMarriageLocationForLocationSetsMarriageLocation(): void
    {
        $marriageLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setMarriageLocation($marriageLocationFixture);

        self::assertEquals($marriageLocationFixture, $this->subject->_get('marriageLocation'));
    }

    /**
     * @test
     */
    public function getMarriageSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getMarriageSource()
        );
    }

    /**
     * @test
     */
    public function setMarriageSourceForObjectStorageContainingSourceSetsMarriageSource(): void
    {
        $marriageSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneMarriageSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneMarriageSource->attach($marriageSource);
        $this->subject->setMarriageSource($objectStorageHoldingExactlyOneMarriageSource);

        self::assertEquals($objectStorageHoldingExactlyOneMarriageSource, $this->subject->_get('marriageSource'));
    }

    /**
     * @test
     */
    public function addMarriageSourceToObjectStorageHoldingMarriageSource(): void
    {
        $marriageSource = new \KBM\Genealogy\Domain\Model\Source();
        $marriageSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $marriageSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($marriageSource));
        $this->subject->_set('marriageSource', $marriageSourceObjectStorageMock);

        $this->subject->addMarriageSource($marriageSource);
    }

    /**
     * @test
     */
    public function removeMarriageSourceFromObjectStorageHoldingMarriageSource(): void
    {
        $marriageSource = new \KBM\Genealogy\Domain\Model\Source();
        $marriageSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $marriageSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($marriageSource));
        $this->subject->_set('marriageSource', $marriageSourceObjectStorageMock);

        $this->subject->removeMarriageSource($marriageSource);
    }

    /**
     * @test
     */
    public function getDivorceLocationReturnsInitialValueForLocation(): void
    {
        self::assertEquals(
            null,
            $this->subject->getDivorceLocation()
        );
    }

    /**
     * @test
     */
    public function setDivorceLocationForLocationSetsDivorceLocation(): void
    {
        $divorceLocationFixture = new \KBM\Genealogy\Domain\Model\Location();
        $this->subject->setDivorceLocation($divorceLocationFixture);

        self::assertEquals($divorceLocationFixture, $this->subject->_get('divorceLocation'));
    }

    /**
     * @test
     */
    public function getDivorceSourceReturnsInitialValueForSource(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getDivorceSource()
        );
    }

    /**
     * @test
     */
    public function setDivorceSourceForObjectStorageContainingSourceSetsDivorceSource(): void
    {
        $divorceSource = new \KBM\Genealogy\Domain\Model\Source();
        $objectStorageHoldingExactlyOneDivorceSource = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneDivorceSource->attach($divorceSource);
        $this->subject->setDivorceSource($objectStorageHoldingExactlyOneDivorceSource);

        self::assertEquals($objectStorageHoldingExactlyOneDivorceSource, $this->subject->_get('divorceSource'));
    }

    /**
     * @test
     */
    public function addDivorceSourceToObjectStorageHoldingDivorceSource(): void
    {
        $divorceSource = new \KBM\Genealogy\Domain\Model\Source();
        $divorceSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $divorceSourceObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($divorceSource));
        $this->subject->_set('divorceSource', $divorceSourceObjectStorageMock);

        $this->subject->addDivorceSource($divorceSource);
    }

    /**
     * @test
     */
    public function removeDivorceSourceFromObjectStorageHoldingDivorceSource(): void
    {
        $divorceSource = new \KBM\Genealogy\Domain\Model\Source();
        $divorceSourceObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $divorceSourceObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($divorceSource));
        $this->subject->_set('divorceSource', $divorceSourceObjectStorageMock);

        $this->subject->removeDivorceSource($divorceSource);
    }
}

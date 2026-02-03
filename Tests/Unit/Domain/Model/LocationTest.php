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
class LocationTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Location|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Location::class,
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
    public function getCityReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getCity()
        );
    }

    /**
     * @test
     */
    public function setCityForStringSetsCity(): void
    {
        $this->subject->setCity('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('city'));
    }

    /**
     * @test
     */
    public function getZipReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getZip()
        );
    }

    /**
     * @test
     */
    public function setZipForIntSetsZip(): void
    {
        $this->subject->setZip(12);

        self::assertEquals(12, $this->subject->_get('zip'));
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
    public function getLoCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLoComment()
        );
    }

    /**
     * @test
     */
    public function setLoCommentForStringSetsLoComment(): void
    {
        $this->subject->setLoComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('loComment'));
    }

    /**
     * @test
     */
    public function getLongitudeReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLongitude()
        );
    }

    /**
     * @test
     */
    public function setLongitudeForStringSetsLongitude(): void
    {
        $this->subject->setLongitude('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('longitude'));
    }

    /**
     * @test
     */
    public function getLatitudeReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLatitude()
        );
    }

    /**
     * @test
     */
    public function setLatitudeForStringSetsLatitude(): void
    {
        $this->subject->setLatitude('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('latitude'));
    }

    /**
     * @test
     */
    public function getLocationLinkReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLocationLink()
        );
    }

    /**
     * @test
     */
    public function setLocationLinkForStringSetsLocationLink(): void
    {
        $this->subject->setLocationLink('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('locationLink'));
    }

    /**
     * @test
     */
    public function getCountryReturnsInitialValueForStatictables(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getCountry()
        );
    }

    /**
     * @test
     */
    public function setCountryForObjectStorageContainingStatictablesSetsCountry(): void
    {
        $country = new \KBM\Genealogy\Domain\Model\Statictables();
        $objectStorageHoldingExactlyOneCountry = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneCountry->attach($country);
        $this->subject->setCountry($objectStorageHoldingExactlyOneCountry);

        self::assertEquals($objectStorageHoldingExactlyOneCountry, $this->subject->_get('country'));
    }

    /**
     * @test
     */
    public function addCountryToObjectStorageHoldingCountry(): void
    {
        $country = new \KBM\Genealogy\Domain\Model\Statictables();
        $countryObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $countryObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($country));
        $this->subject->_set('country', $countryObjectStorageMock);

        $this->subject->addCountry($country);
    }

    /**
     * @test
     */
    public function removeCountryFromObjectStorageHoldingCountry(): void
    {
        $country = new \KBM\Genealogy\Domain\Model\Statictables();
        $countryObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $countryObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($country));
        $this->subject->_set('country', $countryObjectStorageMock);

        $this->subject->removeCountry($country);
    }

    /**
     * @test
     */
    public function getRegionReturnsInitialValueForStatictables(): void
    {
        self::assertEquals(
            null,
            $this->subject->getRegion()
        );
    }

    /**
     * @test
     */
    public function setRegionForStatictablesSetsRegion(): void
    {
        $regionFixture = new \KBM\Genealogy\Domain\Model\Statictables();
        $this->subject->setRegion($regionFixture);

        self::assertEquals($regionFixture, $this->subject->_get('region'));
    }
}

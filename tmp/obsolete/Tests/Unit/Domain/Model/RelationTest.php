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
class RelationTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Relation|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Relation::class,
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
    public function getSortingRselfReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getSortingRself()
        );
    }

    /**
     * @test
     */
    public function setSortingRselfForIntSetsSortingRself(): void
    {
        $this->subject->setSortingRself(12);

        self::assertEquals(12, $this->subject->_get('sortingRself'));
    }

    /**
     * @test
     */
    public function getSortingRelationReturnsInitialValueForInt(): void
    {
        self::assertSame(
            0,
            $this->subject->getSortingRelation()
        );
    }

    /**
     * @test
     */
    public function setSortingRelationForIntSetsSortingRelation(): void
    {
        $this->subject->setSortingRelation(12);

        self::assertEquals(12, $this->subject->_get('sortingRelation'));
    }

    /**
     * @test
     */
    public function getRselfReturnsInitialValueForPerson(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getRself()
        );
    }

    /**
     * @test
     */
    public function setRselfForObjectStorageContainingPersonSetsRself(): void
    {
        $rself = new \KBM\Genealogy\Domain\Model\Person();
        $objectStorageHoldingExactlyOneRself = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneRself->attach($rself);
        $this->subject->setRself($objectStorageHoldingExactlyOneRself);

        self::assertEquals($objectStorageHoldingExactlyOneRself, $this->subject->_get('rself'));
    }

    /**
     * @test
     */
    public function addRselfToObjectStorageHoldingRself(): void
    {
        $rself = new \KBM\Genealogy\Domain\Model\Person();
        $rselfObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $rselfObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($rself));
        $this->subject->_set('rself', $rselfObjectStorageMock);

        $this->subject->addRself($rself);
    }

    /**
     * @test
     */
    public function removeRselfFromObjectStorageHoldingRself(): void
    {
        $rself = new \KBM\Genealogy\Domain\Model\Person();
        $rselfObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $rselfObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($rself));
        $this->subject->_set('rself', $rselfObjectStorageMock);

        $this->subject->removeRself($rself);
    }

    /**
     * @test
     */
    public function getFurtherRelationReturnsInitialValueForPerson(): void
    {
        $newObjectStorage = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        self::assertEquals(
            $newObjectStorage,
            $this->subject->getFurtherRelation()
        );
    }

    /**
     * @test
     */
    public function setFurtherRelationForObjectStorageContainingPersonSetsFurtherRelation(): void
    {
        $furtherRelation = new \KBM\Genealogy\Domain\Model\Person();
        $objectStorageHoldingExactlyOneFurtherRelation = new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
        $objectStorageHoldingExactlyOneFurtherRelation->attach($furtherRelation);
        $this->subject->setFurtherRelation($objectStorageHoldingExactlyOneFurtherRelation);

        self::assertEquals($objectStorageHoldingExactlyOneFurtherRelation, $this->subject->_get('furtherRelation'));
    }

    /**
     * @test
     */
    public function addFurtherRelationToObjectStorageHoldingFurtherRelation(): void
    {
        $furtherRelation = new \KBM\Genealogy\Domain\Model\Person();
        $furtherRelationObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['attach'])
            ->disableOriginalConstructor()
            ->getMock();

        $furtherRelationObjectStorageMock->expects(self::once())->method('attach')->with(self::equalTo($furtherRelation));
        $this->subject->_set('furtherRelation', $furtherRelationObjectStorageMock);

        $this->subject->addFurtherRelation($furtherRelation);
    }

    /**
     * @test
     */
    public function removeFurtherRelationFromObjectStorageHoldingFurtherRelation(): void
    {
        $furtherRelation = new \KBM\Genealogy\Domain\Model\Person();
        $furtherRelationObjectStorageMock = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->onlyMethods(['detach'])
            ->disableOriginalConstructor()
            ->getMock();

        $furtherRelationObjectStorageMock->expects(self::once())->method('detach')->with(self::equalTo($furtherRelation));
        $this->subject->_set('furtherRelation', $furtherRelationObjectStorageMock);

        $this->subject->removeFurtherRelation($furtherRelation);
    }
}

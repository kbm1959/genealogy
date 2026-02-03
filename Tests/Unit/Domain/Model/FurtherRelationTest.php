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
class FurtherRelationTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\FurtherRelation|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\FurtherRelation::class,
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
    public function getFurtherRelationReturnsInitialValueForPerson(): void
    {
        self::assertEquals(
            null,
            $this->subject->getFurtherRelation()
        );
    }

    /**
     * @test
     */
    public function setFurtherRelationForPersonSetsFurtherRelation(): void
    {
        $furtherRelationFixture = new \KBM\Genealogy\Domain\Model\Person();
        $this->subject->setFurtherRelation($furtherRelationFixture);

        self::assertEquals($furtherRelationFixture, $this->subject->_get('furtherRelation'));
    }
}

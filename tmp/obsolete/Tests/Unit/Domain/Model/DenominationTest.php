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
class DenominationTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Denomination|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Denomination::class,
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
    public function getShortTitleReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getShortTitle()
        );
    }

    /**
     * @test
     */
    public function setShortTitleForStringSetsShortTitle(): void
    {
        $this->subject->setShortTitle('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('shortTitle'));
    }

    /**
     * @test
     */
    public function getLongTitleReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getLongTitle()
        );
    }

    /**
     * @test
     */
    public function setLongTitleForStringSetsLongTitle(): void
    {
        $this->subject->setLongTitle('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('longTitle'));
    }

    /**
     * @test
     */
    public function getDCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getDComment()
        );
    }

    /**
     * @test
     */
    public function setDCommentForStringSetsDComment(): void
    {
        $this->subject->setDComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('dComment'));
    }
}

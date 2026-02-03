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
class SurnamesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Surnames|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Surnames::class,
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
    public function getSnNameReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSnName()
        );
    }

    /**
     * @test
     */
    public function setSnNameForStringSetsSnName(): void
    {
        $this->subject->setSnName('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('snName'));
    }

    /**
     * @test
     */
    public function getSnCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSnComment()
        );
    }

    /**
     * @test
     */
    public function setSnCommentForStringSetsSnComment(): void
    {
        $this->subject->setSnComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('snComment'));
    }
}

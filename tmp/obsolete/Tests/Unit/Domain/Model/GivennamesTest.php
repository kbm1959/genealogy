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
class GivennamesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Givennames|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Givennames::class,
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
    public function getGnNameReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getGnName()
        );
    }

    /**
     * @test
     */
    public function setGnNameForStringSetsGnName(): void
    {
        $this->subject->setGnName('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('gnName'));
    }

    /**
     * @test
     */
    public function getGnCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getGnComment()
        );
    }

    /**
     * @test
     */
    public function setGnCommentForStringSetsGnComment(): void
    {
        $this->subject->setGnComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('gnComment'));
    }
}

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
class TitlesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Titles|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Titles::class,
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
    public function getTitleLongReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleLong()
        );
    }

    /**
     * @test
     */
    public function setTitleLongForStringSetsTitleLong(): void
    {
        $this->subject->setTitleLong('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleLong'));
    }

    /**
     * @test
     */
    public function getTitleShortReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleShort()
        );
    }

    /**
     * @test
     */
    public function setTitleShortForStringSetsTitleShort(): void
    {
        $this->subject->setTitleShort('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleShort'));
    }

    /**
     * @test
     */
    public function getTitleCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleComment()
        );
    }

    /**
     * @test
     */
    public function setTitleCommentForStringSetsTitleComment(): void
    {
        $this->subject->setTitleComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleComment'));
    }
}

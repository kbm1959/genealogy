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
class TitleSuffixesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\TitleSuffixes|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\TitleSuffixes::class,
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
    public function getTitleSuffixShortReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleSuffixShort()
        );
    }

    /**
     * @test
     */
    public function setTitleSuffixShortForStringSetsTitleSuffixShort(): void
    {
        $this->subject->setTitleSuffixShort('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleSuffixShort'));
    }

    /**
     * @test
     */
    public function getTitleSuffixLongReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleSuffixLong()
        );
    }

    /**
     * @test
     */
    public function setTitleSuffixLongForStringSetsTitleSuffixLong(): void
    {
        $this->subject->setTitleSuffixLong('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleSuffixLong'));
    }

    /**
     * @test
     */
    public function getTitleSuffixCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getTitleSuffixComment()
        );
    }

    /**
     * @test
     */
    public function setTitleSuffixCommentForStringSetsTitleSuffixComment(): void
    {
        $this->subject->setTitleSuffixComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('titleSuffixComment'));
    }
}

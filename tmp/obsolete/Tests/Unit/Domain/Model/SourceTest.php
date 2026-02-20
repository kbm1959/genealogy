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
class SourceTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Source|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Source::class,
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
    public function getSourceReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSource()
        );
    }

    /**
     * @test
     */
    public function setSourceForStringSetsSource(): void
    {
        $this->subject->setSource('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('source'));
    }

    /**
     * @test
     */
    public function getSCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSComment()
        );
    }

    /**
     * @test
     */
    public function setSCommentForStringSetsSComment(): void
    {
        $this->subject->setSComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('sComment'));
    }

    /**
     * @test
     */
    public function getSourceLinkReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSourceLink()
        );
    }

    /**
     * @test
     */
    public function setSourceLinkForStringSetsSourceLink(): void
    {
        $this->subject->setSourceLink('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('sourceLink'));
    }
}

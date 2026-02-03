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
class NameSuffixesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\NameSuffixes|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\NameSuffixes::class,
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
    public function getNameSuffixShortReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getNameSuffixShort()
        );
    }

    /**
     * @test
     */
    public function setNameSuffixShortForStringSetsNameSuffixShort(): void
    {
        $this->subject->setNameSuffixShort('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('nameSuffixShort'));
    }

    /**
     * @test
     */
    public function getNameSuffixLongReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getNameSuffixLong()
        );
    }

    /**
     * @test
     */
    public function setNameSuffixLongForStringSetsNameSuffixLong(): void
    {
        $this->subject->setNameSuffixLong('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('nameSuffixLong'));
    }

    /**
     * @test
     */
    public function getBaneSuffixCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getBaneSuffixComment()
        );
    }

    /**
     * @test
     */
    public function setBaneSuffixCommentForStringSetsBaneSuffixComment(): void
    {
        $this->subject->setBaneSuffixComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('baneSuffixComment'));
    }
}

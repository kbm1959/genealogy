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
class ProfessionTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Profession|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Profession::class,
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
    public function getProfessionReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getProfession()
        );
    }

    /**
     * @test
     */
    public function setProfessionForStringSetsProfession(): void
    {
        $this->subject->setProfession('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('profession'));
    }

    /**
     * @test
     */
    public function getPCommentReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getPComment()
        );
    }

    /**
     * @test
     */
    public function setPCommentForStringSetsPComment(): void
    {
        $this->subject->setPComment('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('pComment'));
    }
}

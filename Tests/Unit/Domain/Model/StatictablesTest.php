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
class StatictablesTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Domain\Model\Statictables|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->getAccessibleMock(
            \KBM\Genealogy\Domain\Model\Statictables::class,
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
    public function getSomePropertyReturnsInitialValueForString(): void
    {
        self::assertSame(
            '',
            $this->subject->getSomeProperty()
        );
    }

    /**
     * @test
     */
    public function setSomePropertyForStringSetsSomeProperty(): void
    {
        $this->subject->setSomeProperty('Conceived at T3CON10');

        self::assertEquals('Conceived at T3CON10', $this->subject->_get('someProperty'));
    }
}

<?php

declare(strict_types=1);

namespace KBM\Genealogy\Tests\Unit\Controller;

use PHPUnit\Framework\MockObject\MockObject;
use TYPO3\TestingFramework\Core\AccessibleObjectInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;
use TYPO3Fluid\Fluid\View\ViewInterface;

/**
 * Test case
 *
 * @author Karl Molter <kontakt@karl-molter.de>
 */
class GivennamesControllerTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Controller\GivennamesController|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder($this->buildAccessibleProxy(\KBM\Genealogy\Controller\GivennamesController::class))
            ->onlyMethods(['redirect', 'forward', 'addFlashMessage'])
            ->disableOriginalConstructor()
            ->getMock();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    /**
     * @test
     */
    public function listActionFetchesAllGivennamesFromRepositoryAndAssignsThemToView(): void
    {
        $allGivennames = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->disableOriginalConstructor()
            ->getMock();

        $givennamesRepository = $this->getMockBuilder(\CommonMark::class)
            ->onlyMethods(['findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $givennamesRepository->expects(self::once())->method('findAll')->will(self::returnValue($allGivennames));
        $this->subject->_set('givennamesRepository', $givennamesRepository);

        $view = $this->getMockBuilder(ViewInterface::class)->getMock();
        $view->expects(self::once())->method('assign')->with('givennames', $allGivennames);
        $this->subject->_set('view', $view);

        $this->subject->listAction();
    }

}

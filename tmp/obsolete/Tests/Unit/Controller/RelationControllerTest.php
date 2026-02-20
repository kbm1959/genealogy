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
class RelationControllerTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Controller\RelationController|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder($this->buildAccessibleProxy(\KBM\Genealogy\Controller\RelationController::class))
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
    public function listActionFetchesAllRelationsFromRepositoryAndAssignsThemToView(): void
    {
        $allRelations = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->disableOriginalConstructor()
            ->getMock();

        $relationRepository = $this->getMockBuilder($this->subject::class)
            ->onlyMethods(['findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $relationRepository->expects(self::once())->method('findAll')->will(self::returnValue($allRelations));
        $this->subject->_set('relationRepository', $relationRepository);

        $view = $this->getMockBuilder(ViewInterface::class)->getMock();
        $view->expects(self::once())->method('assign')->with('relations', $allRelations);
        $this->subject->_set('view', $view);

        $this->subject->listAction();
    }
}

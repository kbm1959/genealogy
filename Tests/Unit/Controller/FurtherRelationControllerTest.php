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
class FurtherRelationControllerTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Controller\FurtherRelationController|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder($this->buildAccessibleProxy(\KBM\Genealogy\Controller\FurtherRelationController::class))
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
    public function listActionFetchesAllFurtherRelationsFromRepositoryAndAssignsThemToView(): void
    {
        $allFurtherRelations = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->disableOriginalConstructor()
            ->getMock();

        $furtherRelationRepository = $this->getMockBuilder(\CommonMark::class)
            ->onlyMethods(['findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $furtherRelationRepository->expects(self::once())->method('findAll')->will(self::returnValue($allFurtherRelations));
        $this->subject->_set('furtherRelationRepository', $furtherRelationRepository);

        $view = $this->getMockBuilder(ViewInterface::class)->getMock();
        $view->expects(self::once())->method('assign')->with('furtherRelations', $allFurtherRelations);
        $this->subject->_set('view', $view);

        $this->subject->listAction();
    }
}

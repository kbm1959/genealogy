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
class SourceControllerTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Controller\SourceController|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder($this->buildAccessibleProxy(\KBM\Genealogy\Controller\SourceController::class))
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
    public function listActionFetchesAllSourcesFromRepositoryAndAssignsThemToView(): void
    {
        $allSources = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->disableOriginalConstructor()
            ->getMock();

        $sourceRepository = $this->getMockBuilder($this->subject::class)
            ->onlyMethods(['findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $sourceRepository->expects(self::once())->method('findAll')->will(self::returnValue($allSources));
        $this->subject->_set('sourceRepository', $sourceRepository);

        $view = $this->getMockBuilder(ViewInterface::class)->getMock();
        $view->expects(self::once())->method('assign')->with('sources', $allSources);
        $this->subject->_set('view', $view);

        $this->subject->listAction();
    }
}

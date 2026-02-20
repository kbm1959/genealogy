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
class MarriageControllerTest extends UnitTestCase
{
    /**
     * @var \KBM\Genealogy\Controller\MarriageController|MockObject|AccessibleObjectInterface
     */
    protected $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = $this->getMockBuilder($this->buildAccessibleProxy(\KBM\Genealogy\Controller\MarriageController::class))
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
    public function listActionFetchesAllMarriagesFromRepositoryAndAssignsThemToView(): void
    {
        $allMarriages = $this->getMockBuilder(\TYPO3\CMS\Extbase\Persistence\ObjectStorage::class)
            ->disableOriginalConstructor()
            ->getMock();

    $marriageRepository = $this->getMockBuilder(\CommonMark::class)
            ->onlyMethods(['findAll'])
            ->disableOriginalConstructor()
            ->getMock();
        $marriageRepository->expects(self::once())->method('findAll')->will(self::returnValue($allMarriages));
        $this->subject->_set('marriageRepository', $marriageRepository);

        $view = $this->getMockBuilder(ViewInterface::class)->getMock();
        $view->expects(self::once())->method('assign')->with('marriages', $allMarriages);
        $this->subject->_set('view', $view);

        $this->subject->listAction();
    }
}

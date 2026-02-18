<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use Psr\Http\Message\ResponseInterface;
use KBM\Genealogy\Domain\Repository\SurnamesRepository;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * SurnamesController
 */
class SurnamesController extends ActionController
{
    public function __construct(
        protected readonly SurnamesRepository $surnamesRepository
    ) {
    }

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        $surnames = $this->surnamesRepository->findAllWithPersonCount();
        $this->view->assign('surnames', $surnames);
        return $this->htmlResponse();
    }
}

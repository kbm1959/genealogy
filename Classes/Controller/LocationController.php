<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use KBM\Genealogy\Domain\Repository\LocationRepository;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * LocationController
 */

class LocationController extends ActionController
{
    public function __construct(
        protected readonly LocationRepository $locationRepository
    ) {
    }

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        $locations = $this->locationRepository->findAll();
        $this->view->assign('locations', $locations);
        return $this->htmlResponse();
    }
}

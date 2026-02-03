<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;


/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * GivennamesController
 */
class GivennamesController extends \TYPO3\CMS\Extbase\Mvc\Controller\ActionController
{

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): \Psr\Http\Message\ResponseInterface
    {
        $givennames = $this->givennamesRepository->findAll();
        $this->view->assign('givennames', $givennames);
        return $this->htmlResponse();
    }
}

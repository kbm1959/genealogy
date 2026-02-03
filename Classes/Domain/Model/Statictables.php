<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;


/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * Statictables
 */
class Statictables extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{

    /**
     * someProperty
     *
     * @var string
     */
    protected $someProperty = '';

    /**
     * Returns the someProperty
     *
     * @return string
     */
    public function getSomeProperty()
    {
        return $this->someProperty;
    }

    /**
     * Sets the someProperty
     *
     * @param string $someProperty
     * @return void
     */
    public function setSomeProperty(string $someProperty)
    {
        $this->someProperty = $someProperty;
    }
}

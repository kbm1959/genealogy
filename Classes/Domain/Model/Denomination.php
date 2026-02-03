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
 * Denomination
 */
class Denomination extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{

    /**
     * shortTitle
     *
     * @var string
     */
    protected $shortTitle = '';

    /**
     * longTitle
     *
     * @var string
     */
    protected $longTitle = '';

    /**
     * dComment
     *
     * @var string
     */
    protected $dComment = '';

    /**
     * Returns the shortTitle
     *
     * @return string
     */
    public function getShortTitle()
    {
        return $this->shortTitle;
    }

    /**
     * Sets the shortTitle
     *
     * @param string $shortTitle
     * @return void
     */
    public function setShortTitle(string $shortTitle)
    {
        $this->shortTitle = $shortTitle;
    }

    /**
     * Returns the longTitle
     *
     * @return string
     */
    public function getLongTitle()
    {
        return $this->longTitle;
    }

    /**
     * Sets the longTitle
     *
     * @param string $longTitle
     * @return void
     */
    public function setLongTitle(string $longTitle)
    {
        $this->longTitle = $longTitle;
    }

    /**
     * Returns the dComment
     *
     * @return string
     */
    public function getDComment()
    {
        return $this->dComment;
    }

    /**
     * Sets the dComment
     *
     * @param string $dComment
     * @return void
     */
    public function setDComment(string $dComment)
    {
        $this->dComment = $dComment;
    }
}

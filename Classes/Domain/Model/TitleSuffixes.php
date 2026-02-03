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
 * TitleSuffixes
 */
class TitleSuffixes extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{

    /**
     * titleSuffixShort
     *
     * @var string
     */
    protected $titleSuffixShort = '';

    /**
     * titleSuffixLong
     *
     * @var string
     */
    protected $titleSuffixLong = '';

    /**
     * titleSuffixComment
     *
     * @var string
     */
    protected $titleSuffixComment = '';

    /**
     * Returns the titleSuffixShort
     *
     * @return string
     */
    public function getTitleSuffixShort()
    {
        return $this->titleSuffixShort;
    }

    /**
     * Sets the titleSuffixShort
     *
     * @param string $titleSuffixShort
     * @return void
     */
    public function setTitleSuffixShort(string $titleSuffixShort)
    {
        $this->titleSuffixShort = $titleSuffixShort;
    }

    /**
     * Returns the titleSuffixLong
     *
     * @return string
     */
    public function getTitleSuffixLong()
    {
        return $this->titleSuffixLong;
    }

    /**
     * Sets the titleSuffixLong
     *
     * @param string $titleSuffixLong
     * @return void
     */
    public function setTitleSuffixLong(string $titleSuffixLong)
    {
        $this->titleSuffixLong = $titleSuffixLong;
    }

    /**
     * Returns the titleSuffixComment
     *
     * @return string
     */
    public function getTitleSuffixComment()
    {
        return $this->titleSuffixComment;
    }

    /**
     * Sets the titleSuffixComment
     *
     * @param string $titleSuffixComment
     * @return void
     */
    public function setTitleSuffixComment(string $titleSuffixComment)
    {
        $this->titleSuffixComment = $titleSuffixComment;
    }
}

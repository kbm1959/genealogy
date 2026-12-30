<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * NameSuffixes
 */
class NameSuffixes extends AbstractEntity implements CommentedRecord
{

    /**
     * nameSuffixShort
     *
     * @var string
     */
    protected $nameSuffixShort = '';

    /**
     * nameSuffixLong
     *
     * @var string
     */
    protected $nameSuffixLong = '';

    /**
     * baneSuffixComment
     *
     * @var string
     */
    protected $nameSuffixComment = '';

    /**
     * Returns the nameSuffixShort
     *
     * @return string
     */
    public function getNameSuffixShort()
    {
        return $this->nameSuffixShort;
    }

    /**
     * Sets the nameSuffixShort
     *
     * @param string $nameSuffixShort
     * @return void
     */
    public function setNameSuffixShort(string $nameSuffixShort)
    {
        $this->nameSuffixShort = $nameSuffixShort;
    }

    /**
     * Returns the nameSuffixLong
     *
     * @return string
     */
    public function getNameSuffixLong()
    {
        return $this->nameSuffixLong;
    }

    /**
     * Sets the nameSuffixLong
     *
     * @param string $nameSuffixLong
     * @return void
     */
    public function setNameSuffixLong(string $nameSuffixLong)
    {
        $this->nameSuffixLong = $nameSuffixLong;
    }

    /**
     * Returns the baneSuffixComment
     *
     * @return string
     */
    public function getNameSuffixComment()
    {
        return $this->nameSuffixComment;
    }

    /**
     * Sets the nameSuffixComment
     *
     * @param string $nameSuffixComment
     * @return void
     */
    public function setNameSuffixComment(string $nameSuffixComment)
    {
        $this->nameSuffixComment = $nameSuffixComment;
    }

    public function getCommentText(): string
    {
        return (string)$this->getNameSuffixComment();
    }
}

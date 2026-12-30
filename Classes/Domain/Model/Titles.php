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
 * Titles
 */
class Titles extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity implements CommentedRecord
{

    /**
     * titleLong
     *
     * @var string
     */
    protected $titleLong = '';

    /**
     * titleShort
     *
     * @var string
     */
    protected $titleShort = '';

    /**
     * titleComment
     *
     * @var string
     */
    protected $titleComment = '';

    /**
     * Returns the titleLong
     *
     * @return string
     */
    public function getTitleLong()
    {
        return $this->titleLong;
    }

    /**
     * Sets the titleLong
     *
     * @param string $titleLong
     * @return void
     */
    public function setTitleLong(string $titleLong)
    {
        $this->titleLong = $titleLong;
    }

    /**
     * Returns the titleShort
     *
     * @return string
     */
    public function getTitleShort()
    {
        return $this->titleShort;
    }

    /**
     * Sets the titleShort
     *
     * @param string $titleShort
     * @return void
     */
    public function setTitleShort(string $titleShort)
    {
        $this->titleShort = $titleShort;
    }

    /**
     * Returns the titleComment
     *
     * @return string
     */
    public function getTitleComment()
    {
        return $this->titleComment;
    }

    /**
     * Sets the titleComment
     *
     * @param string $titleComment
     * @return void
     */
    public function setTitleComment(string $titleComment)
    {
        $this->titleComment = $titleComment;
    }

    public function getCommentText(): string
    {
        return (string)$this->getTitleComment();
    }
}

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
 * Profession
 */
class Profession extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity implements CommentedRecord
{

    /**
     * profession
     *
     * @var string
     */
    protected $profession = '';

    /**
     * pComment
     *
     * @var string
     */
    protected $pComment = '';

    /**
     * Returns the profession
     *
     * @return string
     */
    public function getProfession()
    {
        return $this->profession;
    }

    /**
     * Sets the profession
     *
     * @param string $profession
     * @return void
     */
    public function setProfession(string $profession)
    {
        $this->profession = $profession;
    }

    /**
     * Returns the pComment
     *
     * @return string
     */
    public function getPComment()
    {
        return $this->pComment;
    }

    /**
     * Sets the pComment
     *
     * @param string $pComment
     * @return void
     */
    public function setPComment(string $pComment)
    {
        $this->pComment = $pComment;
    }

    public function getCommentText(): string
    {
        return (string)$this->getPComment();
    }
}

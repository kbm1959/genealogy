<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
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
 * Relation
 */
class FurtherRelation extends AbstractEntity
{

    /**
     * relation
     *
     * @var \KBM\Genealogy\Domain\Model\Person
     */
    #[Lazy]
    protected $relation = null;

    /**
     * rself
     * @var \KBM\Genealogy\Domain\Model\Person
     */
    #[Lazy]
    protected $rself = null;

    /**
     * Kind of relation, e.g. "foster father"
     *
     * @var string
     */
    protected $rComment = '';

    /**
     * __construct
     */
    public function __construct()
    {

        // Do not remove the next line: It would break the functionality
        $this->initializeObject();
    }

    /**
     * Initializes all ObjectStorage properties when model is reconstructed from DB (where __construct is not called)
     * Do not modify this method!
     * It will be rewritten on each save in the extension builder
     * You may modify the constructor of this class instead
     *
     * @return void
     */
    public function initializeObject()
    {
    }

    /**
     * Returns the rself
     * 
     * @return \KBM\Genealogy\Domain\Model\Person
     */
    public function getRself()
    {
        return $this->rself;
    }

    /**
     * Sets the rself
     *
     * @param \KBM\Genealogy\Domain\Model\Person $rself
     * @return void
     */
    public function setRself(\KBM\Genealogy\Domain\Model\Person $rself)
    {
        $this->rself = $rself;
    }

    /**
     * Returns the relation
     *
     * @return \KBM\Genealogy\Domain\Model\Person
     */
    public function getRelation()
    {
        return $this->relation;
    }

    /**
     * Sets the relation
     *
     * @param \KBM\Genealogy\Domain\Model\Person $relation
     * @return void
     */
    public function setRelation(\KBM\Genealogy\Domain\Model\Person $relation)
    {
        $this->relation = $relation;
    }

    /**
     * Returns the comment
     *
     * @return string
     */
    public function getRComment()
    {
        return $this->rComment;
    }

    /**
     * Sets the comment
     *
     * @param string $rComment
     * @return void
     */
    public function setRComment(string $rComment)
    {
        $this->rComment = $rComment;
    }
}

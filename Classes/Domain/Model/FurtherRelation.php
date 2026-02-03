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
 * Relation
 */
class FurtherRelation extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{

    /**
     * sortingPerson
     *
     * @var int
     */
    protected $sortingPerson = 0;

    /**
     * sortingRelation
     *
     * @var int
     */
    protected $sortingRelation = 0;

    /**
     * furtherRelation
     *
     * @var \KBM\Genealogy\Domain\Model\Person
     */
    protected $furtherRelation = null;

    /**
     * Returns the sortingRelation
     *
     * @return int
     */
    public function getSortingRelation()
    {
        return $this->sortingRelation;
    }

    /**
     * Sets the sortingRelation
     *
     * @param int $sortingRelation
     * @return void
     */
    public function setSortingRelation(int $sortingRelation)
    {
        $this->sortingRelation = $sortingRelation;
    }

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
     * Returns the sortingPerson
     *
     * @return int sortingPerson
     */
    public function getSortingPerson()
    {
        return $this->sortingPerson;
    }

    /**
     * Sets the sortingPerson
     *
     * @param int $sortingPerson
     * @return void
     */
    public function setSortingPerson(int $sortingPerson)
    {
        $this->sortingPerson = $sortingPerson;
    }

    /**
     * Returns the furtherRelation
     *
     * @return \KBM\Genealogy\Domain\Model\Person
     */
    public function getFurtherRelation()
    {
        return $this->furtherRelation;
    }

    /**
     * Sets the furtherRelation
     *
     * @param \KBM\Genealogy\Domain\Model\Person $furtherRelation
     * @return void
     */
    public function setFurtherRelation(\KBM\Genealogy\Domain\Model\Person $furtherRelation)
    {
        $this->furtherRelation = $furtherRelation;
    }
}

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
 * Source
 */
class Source extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity
{

    /**
     * source
     *
     * @var string
     */
    protected $source = '';

    /**
     * sComment
     *
     * @var string
     */
    protected $sComment = '';

    /**
     * sourceLink
     *
     * @var string
     */
    protected $sourceLink = '';

    /**
     * Returns the source
     *
     * @return string
     */
    public function getSource()
    {
        return $this->source;
    }

    /**
     * Sets the source
     *
     * @param string $source
     * @return void
     */
    public function setSource(string $source)
    {
        $this->source = $source;
    }

    /**
     * Returns the sComment
     *
     * @return string
     */
    public function getSComment()
    {
        return $this->sComment;
    }

    /**
     * Sets the sComment
     *
     * @param string $sComment
     * @return void
     */
    public function setSComment(string $sComment)
    {
        $this->sComment = $sComment;
    }

    /**
     * Returns the sourceLink
     *
     * @return string
     */
    public function getSourceLink()
    {
        return $this->sourceLink;
    }

    /**
     * Sets the sourceLink
     *
     * @param string $sourceLink
     * @return void
     */
    public function setSourceLink(string $sourceLink)
    {
        $this->sourceLink = $sourceLink;
    }
}

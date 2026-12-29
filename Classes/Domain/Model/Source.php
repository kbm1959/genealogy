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
     * author
     *
     * @var string
     */
    protected $author = '';

    /**
     * publication
     *
     * @var string
     */
    protected $publication = '';

    /**
     * archive
     *
     * @var string
     */
    protected $archive = '';

    /**
     * callNumber
     *
     * @var string
     */
    protected $callNumber = '';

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

    /**
     * Returns the author
     *
     * @return string
     */
    public function getAuthor()
    {
        return $this->author;
    }

    /**
     * Sets the author
     *
     * @param string $author
     * @return void
     */
    public function setAuthor(string $author)
    {
        $this->author = $author;
    }

    /**
     * Returns the publication
     *
     * @return string
     */
    public function getPublication()
    {
        return $this->publication;
    }

    /**
     * Sets the publication
     *
     * @param string $publication
     * @return void
     */
    public function setPublication(string $publication)
    {
        $this->publication = $publication;
    }

    /**
     * Returns the archive
     *
     * @return string
     */
    public function getArchive()
    {
        return $this->archive;
    }

    /**
     * Sets the archive
     *
     * @param string $archive
     * @return void
     */
    public function setArchive(string $archive)
    {
        $this->archive = $archive;
    }

    /**
     * Returns the callNumber
     *
     * @return string
     */
    public function getCallNumber()
    {
        return $this->callNumber;
    }

    /**
     * Sets the callNumber
     *
     * @param string $callNumber
     * @return void
     */
    public function setCallNumber(string $callNumber)
    {
        $this->callNumber = $callNumber;
    }
}

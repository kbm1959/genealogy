<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;


/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * Givennames
 */
class Givennames extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity implements ReferencedRecord
{
    use ResolvesSource;

    /**
     * Source with a further explanation
     *
     * @var ?\KBM\Genealogy\Domain\Model\Source
     */
    #[Lazy]
    protected $gnSource = null;

    /**
     * gnName
     *
     * @var string
     */
    protected $gnName = '';

    /**
     * gnComment
     *
     * @var string
     */
    protected $gnComment = '';

    /**
     * Returns the gnName
     *
     * @return string
     */
    public function getGnName() : string
    {
        return $this->gnName;
    }

    /**
     * Sets the gnName
     *
     * @param string $gnName
     * @return void
     */
    public function setGnName(string $gnName)
    {
        $this->gnName = $gnName;
    }

    /**
     * Returns the gnComment
     *
     * @return string
     */
    public function getGnComment() : string
    {
        return $this->gnComment;
    }

    /**
     * Sets the gnComment
     *
     * @param string $gnComment
     * @return void
     */
    public function setGnComment(string $gnComment)
    {
        $this->gnComment = $gnComment;
    }

    public function getCommentText(): string
    {
        return (string)$this->getGnComment();
    }

    public function getReferenceType(): string
    {
        return 'givenname';
    }

    public function getReferenceName(): string
    {
        return trim((string)$this->gnName);
    }

    public function getReferenceSource(): ?Source
    {
        return $this->resolveSource($this->gnSource);
    }
}

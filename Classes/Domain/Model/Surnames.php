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
 * Surnames
 */
class Surnames extends \TYPO3\CMS\Extbase\DomainObject\AbstractEntity implements ReferencedRecord
{
    use ResolvesSource;

    /**
     * Source with a further explanation
     *
     * @var ?\KBM\Genealogy\Domain\Model\Source
     */
    #[Lazy]
    protected $snSource = null;

    /**
     * snName
     *
     * @var string
     */
    protected $snName = '';

    /**
     * snComment
     *
     * @var string
     */
    protected $snComment = '';

    /**
     * Returns the snName
     *
     * @return string
     */
    public function getSnName() : string
    {
        return $this->snName;
    }

    /**
     * Sets the snName
     *
     * @param string $snName
     * @return void
     */
    public function setSnName(string $snName)
    {
        $this->snName = $snName;
    }

    /**
     * Returns the snComment
     *
     * @return string
     */
    public function getSnComment() : string
    {
        return $this->snComment;
    }

    /**
     * Sets the snComment
     *
     * @param string $snComment
     * @return void
     */
    public function setSnComment(string $snComment)
    {
        $this->snComment = $snComment;
    }

    public function getCommentText(): string
    {
        return (string)$this->getSnComment();
    }

    public function getReferenceType(): string
    {
        return 'surname';
    }

    public function getReferenceName(): string
    {
        return trim((string)$this->snName);
    }

    public function getReferenceSource(): ?Source
    {
        return $this->resolveSource($this->snSource);
    }
}

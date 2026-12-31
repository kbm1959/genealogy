<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;
use KBM\Genealogy\Domain\MapLink;
use KBM\Genealogy\Service\CountryService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use SJBR\StaticInfoTables\Domain\Model\Country; // for countries
use SJBR\StaticInfoTables\Domain\Model\CountryZone; // for zones/regions

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * Location
 */
class Location extends AbstractEntity implements ReferencedRecord
{
    use ResolvesSource;

    /**
     * Source with a further explanation
     *
     * @var ?\KBM\Genealogy\Domain\Model\Source
     */
    #[Lazy]
    protected $loSource = null;

    /**
     * city
     *
     * @var string
     */
    protected string $city = '';

    /**
     * zip
     *
     * @var int
     */
    protected int $zip = 0;

    /**
     * labelName
     *
     * @var string
     */
    protected string $labelName = '';

    /**
     * loComment
     *
     * @var string
     */
    protected string $loComment = '';

    /**
     * longitude
     *
     * @var string
     */
    protected string $longitude = '';

    /**
     * latitude
     *
     * @var string
     */
    protected string $latitude = '';

    /**
     * locationLink
     *
     * @var string
     */
    protected string $locationLink = '';

    /**
     * country
     *
     * @var ?Country
     * @see \SJBR\StaticInfoTables\Domain\Model\Country
     */
    protected ?Country $country = null;

    /**
     * select region in country
     *
     * @var ?CountryZone
     * @see \SJBR\StaticInfoTables\Domain\Model\CountryZone
     */
    protected ?CountryZone $region = null;

    /**
     * Returns the city
     *
     * @return string
     */
    public function getCity() : string
    {
        return $this->city;
    }

    /**
     * Sets the city
     *
     * @param string $city
     * @return void
     */
    public function setCity(string $city) : void
    {
        $this->city = $city;
    }

    /**
     * Returns the zip
     *
     * @return int
     */
    public function getZip() : int
    {
        return $this->zip;
    }

    /**
     * Sets the zip
     *
     * @param int $zip
     * @return void
     */
    public function setZip(int $zip) : void
    {
        $this->zip = $zip;
    }

    /**
     * Returns the loComment
     *
     * @return string
     */
    public function getLoComment() : string
    {
        return $this->loComment;
    }

    /**
     * Sets the loComment
     *
     * @param string $loComment
     * @return void
     */
    public function setLoComment(string $loComment) : void
    {
        $this->loComment = $loComment;
    }

    /**
     * Returns the longitude
     *
     * @return string
     */
    public function getLongitude() : string
    {
        return $this->longitude;
    }

    /**
     * Sets the longitude
     *
     * @param string $longitude
     * @return void
     */
    public function setLongitude(string $longitude) : void
    {
        $this->longitude = $longitude;
    }

    /**
     * Returns the latitude
     *
     * @return string
     */
    public function getLatitude() : string
    {
        return $this->latitude;
    }

    /**
     * Sets the latitude
     *
     * @param string $latitude
     * @return void
     */
    public function setLatitude(string $latitude) : void
    {
        $this->latitude = $latitude;
    }

    /**
     * Returns the locationLink
     *
     * @return string
     */
    public function getLocationLink() : string
    {
        return $this->locationLink;
    }

    /**
     * Sets the locationLink
     *
     * @param string $locationLink
     * @return void
     */
    public function setLocationLink(string $locationLink) : void
    {
        $this->locationLink = $locationLink;
    }

    /**
     * Returns the country
     *
     * @return ?Country
     */
    public function getCountry() : ?Country 
    {
        return $this->country;
    }

    /**
     * Sets the country
     *
     * @param ?Country $country
     * @return void
     */
    public function setCountry(?Country $country) : void
    {
        $this->country = $country;
    }

    /**
     * Returns the labelName
     *
     * @return string labelName
     */
    public function getLabelName() : string
    {
        return $this->labelName;
    }

    /**
     * Sets the labelName
     *
     * @param string $labelName
     * @return void
     */
    public function setLabelName(string $labelName) : void
    {
        $this->labelName = $labelName;
    }

    /**
     * Returns the region
     *
     * @return \KBM\Genealogy\Domain\Model\Statictables
     */
    public function getRegion() : ?CountryZone
    {
        return $this->region;
    }

    /**
     * Sets the region
     *
     * @param \KBM\Genealogy\Domain\Model\Statictables $region
     * @return void
     */
    public function setRegion(?CountryZone $region) : void
    {
        $this->region = $region;
    }

    public function getCommentText(): string
    {
        return (string)$this->getLoComment();
    }

    /**
     * Returns a link to a map, or an empty string without coordinates.
     */
    public function getMapUrl(): string
    {
        return MapLink::build($this->latitude, $this->longitude, MapLink::ZOOM_PLACE);
    }

    /**
     * Returns the name of the country in the current language.
     */
    public function getCountryName(): string
    {
        return GeneralUtility::makeInstance(CountryService::class)->getCountryName((int)$this->country?->getUid());
    }

    /**
     * Returns the name of the region in the current language.
     */
    public function getRegionName(): string
    {
        return GeneralUtility::makeInstance(CountryService::class)->getRegionName((int)$this->region?->getUid());
    }

    public function getReferenceType(): string
    {
        return 'location';
    }

    public function getReferenceName(): string
    {
        // Some places have only a country.
        return trim($this->city) ?: $this->getCountryName() ?: trim($this->labelName);
    }

    public function getReferenceSource(): ?Source
    {
        return $this->resolveSource($this->loSource);
    }
}

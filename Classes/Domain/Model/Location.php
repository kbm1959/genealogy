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
 * Location
 */
class Location extends AbstractEntity
{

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
     * @var \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Statictables>
     * @TYPO3\CMS\Extbase\Annotation\ORM\Cascade("remove")
     */
    protected $country = null;

    /**
     * select region in country
     *
     * @var \KBM\Genealogy\Domain\Model\Statictables
     */
    protected $region = null;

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
    public function initializeObject() : void
    {
        $this->country = $this->country ?: new \TYPO3\CMS\Extbase\Persistence\ObjectStorage();
    }

    /**
     * Adds a Statictables
     *
     * @param \KBM\Genealogy\Domain\Model\Statictables $country
     * @return void
     */
    public function addCountry(\KBM\Genealogy\Domain\Model\Statictables $country) : void
    {
        $this->country->attach($country);
    }

    /**
     * Removes a Statictables
     *
     * @param \KBM\Genealogy\Domain\Model\Statictables $countryToRemove The Statictables to be removed
     * @return void
     */
    public function removeCountry(\KBM\Genealogy\Domain\Model\Statictables $countryToRemove) : void
    {
        $this->country->detach($countryToRemove);
    }

    /**
     * Returns the country
     *
     * @return \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Statictables>
     */
    public function getCountry() : \TYPO3\CMS\Extbase\Persistence\ObjectStorage
    {
        return $this->country;
    }

    /**
     * Sets the country
     *
     * @param \TYPO3\CMS\Extbase\Persistence\ObjectStorage<\KBM\Genealogy\Domain\Model\Statictables> $country
     * @return void
     */
    public function setCountry(\TYPO3\CMS\Extbase\Persistence\ObjectStorage $country) : void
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
    public function getRegion()
    {
        return $this->region;
    }

    /**
     * Sets the region
     *
     * @param \KBM\Genealogy\Domain\Model\Statictables $region
     * @return void
     */
    public function setRegion(\KBM\Genealogy\Domain\Model\Statictables $region)
    {
        $this->region = $region;
    }
}

<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Service\ImageService;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Returns the address and the size of a scaled image.
 *
 * The photo gallery has to know the size of a photo before it is loaded, but f:uri.image only returns the address.
 *
 * Example: {gy:scaledImage(image: photo, maxWidth: 1920, maxHeight: 1920)}
 * Result: {uri: '/fileadmin/photo.jpg', width: 1600, height: 1200}
 */
final class ScaledImageViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('image', 'object', 'File or file reference', true);
        $this->registerArgument('maxWidth', 'int', 'Maximum width in pixels, smaller images keep their size', true);
        $this->registerArgument('maxHeight', 'int', 'Maximum height in pixels, smaller images keep their size', true);
    }

    /**
     * @return array{uri:string,width:int,height:int}
     */
    public function render(): array
    {
        // Same way as in f:image
        $imageService = GeneralUtility::makeInstance(ImageService::class);
        $image = $imageService->getImage('', $this->arguments['image'], true);
        $cropArea = CropVariantCollection::create((string)$image->getProperty('crop'))->getCropArea();

        $scaledImage = $imageService->applyProcessingInstructions($image, [
            'maxWidth' => $this->arguments['maxWidth'],
            'maxHeight' => $this->arguments['maxHeight'],
            'crop' => $cropArea->isEmpty() ? null : $cropArea->makeAbsoluteBasedOnFile($image),
        ]);

        return [
            'uri' => $imageService->getImageUri($scaledImage),
            'width' => (int)$scaledImage->getProperty('width'),
            'height' => (int)$scaledImage->getProperty('height'),
        ];
    }
}

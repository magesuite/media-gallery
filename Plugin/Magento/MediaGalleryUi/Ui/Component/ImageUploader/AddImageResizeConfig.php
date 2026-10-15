<?php

declare(strict_types=1);

namespace MageSuite\MediaGallery\Plugin\Magento\MediaGalleryUi\Ui\Component\ImageUploader;

class AddImageResizeConfig
{
    public function __construct(
        protected \MageSuite\MediaGallery\Helper\Configuration\ImageUpload $imageUploadConfiguration,
        protected \Magento\Backend\Model\Image\UploadResizeConfigInterface $uploadResizeConfig
    ) {
    }

    public function afterPrepare(\Magento\MediaGalleryUi\Ui\Component\ImageUploader $subject, $result): void
    {
        if (!$this->imageUploadConfiguration->isResizeEnabled()) {
            return;
        }

        $config = (array)$subject->getData('config');
        $config['imageResize'] = [
            'maxWidth' => $this->uploadResizeConfig->getMaxWidth(),
            'maxHeight' => $this->uploadResizeConfig->getMaxHeight()
        ];

        $subject->setData('config', $config);
    }
}

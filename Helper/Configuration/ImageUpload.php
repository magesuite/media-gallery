<?php

declare(strict_types=1);

namespace MageSuite\MediaGallery\Helper\Configuration;

class ImageUpload
{
    public const XML_PATH_IS_RESIZE_ENABLED = 'media_gallery/image_upload/is_resize_enabled';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isResizeEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_IS_RESIZE_ENABLED);
    }
}

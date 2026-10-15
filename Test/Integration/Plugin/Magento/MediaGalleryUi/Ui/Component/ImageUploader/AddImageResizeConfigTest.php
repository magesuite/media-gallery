<?php

declare(strict_types=1);

namespace MageSuite\MediaGallery\Test\Integration\Plugin\Magento\MediaGalleryUi\Ui\Component\ImageUploader;

class AddImageResizeConfigTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\Framework\ObjectManagerInterface $objectManager = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
    }

    #[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
    #[\Magento\TestFramework\Fixture\Config('media_gallery/image_upload/is_resize_enabled', '1')]
    #[\Magento\TestFramework\Fixture\Config('system/upload_configuration/max_width', '1234')]
    #[\Magento\TestFramework\Fixture\Config('system/upload_configuration/max_height', '567')]
    public function testItAddsResizeDimensionsFromUploadConfigurationWhenEnabled(): void
    {
        $configuration = $this->getPreparedImageUploaderConfiguration();

        $this->assertEquals(['maxWidth' => 1234, 'maxHeight' => 567], $configuration['imageResize']);
    }

    #[\Magento\TestFramework\Fixture\AppArea('adminhtml')]
    public function testItDoesNotAddResizeDimensionsByDefault(): void
    {
        $configuration = $this->getPreparedImageUploaderConfiguration();

        $this->assertArrayHasKey('imageUploadUrl', $configuration);
        $this->assertArrayNotHasKey('imageResize', $configuration);
    }

    protected function getPreparedImageUploaderConfiguration(): array
    {
        $context = $this->objectManager->create(
            \Magento\Framework\View\Element\UiComponent\ContextInterface::class,
            ['namespace' => 'media_gallery_listing']
        );
        $imageUploader = $this->objectManager->create(
            \Magento\MediaGalleryUi\Ui\Component\ImageUploader::class,
            [
                'context' => $context,
                'data' => ['name' => 'media_gallery_image_uploader']
            ]
        );

        $imageUploader->prepare();

        return $imageUploader->getConfiguration();
    }
}

# MageSuite_MediaGallery

## Overview

- Module: `MageSuite_MediaGallery`
- Namespace: `MageSuite\MediaGallery`
- Package: `creativestyle/magesuite-media-gallery`
- GitLab repo: `magesuite/media-gallery`
- Project: reusable MageSuite module
- Depends on (no `<sequence>` declared in `etc/module.xml`, see Gotchas):
  - `Magento_MediaGallerySynchronization`: preference target for the storage sync batches
  - `Magento_MediaGalleryIntegration`: extension list of `SaveImageInformation`
  - `Magento_MediaGalleryUi`: plugin and JS mixin target (new Media Gallery uploader)
  - `Magento_Cms`: plugin target `Wysiwyg\Images\Storage`
  - `Magento_Backend`: `UploadResizeConfigInterface` (max width/height)
- Admin config: tab `magesuite` (declared by other MageSuite modules, not this one), section `media_gallery`
- ACL: `MageSuite_MediaGallery::media_gallery`
- Config reader: `Helper/Configuration/ImageUpload.php`

## Summary

Tweaks for Magento's new (enhanced) Media Gallery: lets mp4 videos be synchronised into and uploaded through the gallery, restricts the storage-to-gallery synchronisation to the configured gallery folders and skips `.thumbs`, and optionally resizes and compresses JPEG/PNG images in the browser before upload in the new gallery, like the legacy gallery does.

## Features

### 1. Video (mp4) support in the gallery (RK-727)

- Why: allow admins to see and upload videos in the Media Gallery
- Entry: `etc/di.xml` (global) adds `mp4` to `fileExtensions` of `\Magento\MediaGallerySynchronization\Model\FetchMediaStorageFileBatches` and to `imageExtensions` of `\Magento\MediaGalleryIntegration\Plugin\SaveImageInformation`
- Entry: `Plugin/Magento/Cms/Model/Wysiwyg/Images/Storage/UnsetUploadedFileType.php`, `beforeUploadFile` on `\Magento\Cms\Model\Wysiwyg\Images\Storage`, global, no sort order
- Logic:
  - plugin forces `$type = null`, so `Storage::uploadFile()` validates against the generic `extensions/allowed` list instead of `image_allowed` / `media_allowed`
- Gotchas:
  - this module does not add `mp4` to the `Storage` `extensions` argument; mp4 uploads only pass when another module does (in MageSuite: `creativestyle/magesuite-file-upload`, `etc/di.xml`)
  - `magesuite-file-upload` registers an identical plugin (`\MageSuite\FileUpload\Plugin\Cms\Model\Wysiwyg\Images\Storage\UnsetUploadedFileType`, name `set_file_uploaded_type_to_null`) and the same `mp4` extensions; with both installed the logic runs twice, harmlessly

### 2. Storage sync limited to gallery folders (HAAR-4917, HAAR-5175)

- Why: core sync walks the whole `pub/media` tree recursively (slow on large media dirs, picks up `.thumbs` copies)
- Entry: `Model/MediaGallerySynchronization/FetchMediaStorageInAllowedFolders.php`, preference for `\Magento\MediaGallerySynchronization\Model\FetchMediaStorageFileBatches`, global `etc/di.xml`
- Config: `system/media_storage_configuration/allowed_resources/media_gallery_image_folders` (core; `wysiwyg` from Magento_Cms, `catalog/category` from Magento_Catalog), read at `default` scope
- Logic:
  - reads recursively only each configured folder that exists, in batches of `batchSize` (core default 100)
  - skips any path containing `.thumbs`, paths excluded by `IsPathExcludedInterface`, and extensions outside `fileExtensions`
- Gotchas:
  - overrides `execute()` and re-implements the parent's private `isApplicable()` as a private method; re-check against core on Magento upgrades
  - DI arguments (`fileExtensions`, `batchSize`) are configured on the parent class and inherited by the preference
  - files outside the configured folders are never synchronised into `media_gallery_asset`

### 3. Resize and compress images before upload in the new gallery (KRG-3586)

- Why: the new Media Gallery (Uppy-based uploader) uploads originals unchanged, unlike the legacy gallery which resizes in the browser
- Entry: `Plugin/Magento/MediaGalleryUi/Ui/Component/ImageUploader/AddImageResizeConfig.php`, `afterPrepare` on `\Magento\MediaGalleryUi\Ui\Component\ImageUploader`, `etc/adminhtml/di.xml`, sortOrder 10
- Entry: `view/adminhtml/web/js/image-uploader-mixin.js`, mixin on `Magento_MediaGalleryUi/js/image-uploader`
- Config: `media_gallery/image_upload/is_resize_enabled`, default `0`, default scope only
- Config: max width/height from core `system/upload_configuration/max_width` / `max_height` (Advanced > System > Images Upload Configuration)
- Logic:
  - plugin adds `imageResize: {maxWidth, maxHeight}` to the component config only when enabled
  - mixin temporarily swaps `window.Uppy` with a wrapper whose `Uppy` constructor attaches `Uppy.Compressor` (quality 0.92), then restores it after `initializeFileUpload()`
  - only `image/jpeg` and `image/png` are compressed; other types abort the compressor and upload unchanged
- Gotchas:
  - relies on core `image-uploader.js` calling the global `new Uppy.Uppy(...)` inside `initializeFileUpload()` and on the core `uppy.min.js` bundle containing `Compressor`; breaks silently (no resize) if core changes that

## Tests

- `Test/Integration/Plugin/Magento/MediaGalleryUi/Ui/Component/ImageUploader/AddImageResizeConfigTest.php`: resize config added when enabled with configured dimensions, absent by default
- Run: `vendor/bin/phing tests:integration -Dfolder=vendor/creativestyle/magesuite-media-gallery/Test/Integration/`
- Not covered: sync preference, `UnsetUploadedFileType`, JS mixin

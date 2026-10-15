define(function () {
    'use strict';

    const resizableMimeTypes = ['image/jpeg', 'image/png'];

    return function (imageUploader) {
        return imageUploader.extend({
            defaults: {
                imageResize: null,
                imageCompressionQuality: 0.92
            },

            initializeFileUpload: function () {
                const uppyLibrary = window.Uppy;

                if (!this.imageResize) {
                    return this._super();
                }

                window.Uppy = this.createUppyLibraryWithCompressor(uppyLibrary);

                try {
                    return this._super();
                } finally {
                    window.Uppy = uppyLibrary;
                }
            },

            createUppyLibraryWithCompressor: function (uppyLibrary) {
                const compressorOptions = this.getCompressorOptions();

                function UppyWithCompressor(options) {
                    const uppy = Reflect.construct(uppyLibrary.Uppy, [options]);

                    uppy.use(uppyLibrary.Compressor, compressorOptions);

                    return uppy;
                }

                return Object.create(uppyLibrary, {
                    Uppy: {
                        value: UppyWithCompressor
                    }
                });
            },

            getCompressorOptions: function () {
                return {
                    maxWidth: this.imageResize.maxWidth,
                    maxHeight: this.imageResize.maxHeight,
                    quality: this.imageCompressionQuality,
                    convertSize: Infinity,
                    beforeDraw: function () {
                        if (resizableMimeTypes.indexOf(this.file.type) === -1) {
                            this.abort();
                        }
                    }
                };
            }
        });
    };
});

<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components\Upload;

use App\Rules\ExtensionMimeType;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mime\MimeTypesInterface;

class PosterFileField extends SpatieMediaLibraryFileUpload
{
    public static function make(?string $name = null): static
    {
        return parent::make($name)
            ->imageEditor()
            ->imagePreviewHeight('295')
            ->automaticallyResizeImagesMode('cover')
            ->imageAspectRatio('4:1')
            ->automaticallyCropImagesToAspectRatio()
            ->automaticallyResizeImagesToWidth('1920')
            ->automaticallyResizeImagesToHeight('480')
            ->panelAspectRatio('4:1')
            ->panelLayout('integrated')
            ->columnSpanFull()
            ->image()
            ->rules([
                static function (LoggerInterface $logger, MimeTypesInterface $mimeTypes): ExtensionMimeType {
                    return new ExtensionMimeType($logger, $mimeTypes);
                },
                'image',
            ]);
    }
}

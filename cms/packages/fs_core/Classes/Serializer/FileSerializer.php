<?php

declare(strict_types=1);

namespace Falkensund\FsCore\Serializer;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Extbase\Service\ImageService;

/**
 * Turns FAL files into a stable JSON shape: responsive images, consent-ready videos, downloads.
 */
final readonly class FileSerializer
{
    private const WIDTHS = [480, 960, 1600];
    private const RASTER = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public function __construct(
        private ImageService $imageService,
        private OnlineMediaHelperRegistry $onlineMedia,
        private LoggerInterface $logger,
    ) {}

    /**
     * @return array<string, mixed>|null null if the physical file is missing
     */
    public function serialize(FileInterface $file): ?array
    {
        $original = $file instanceof FileReference ? $file->getOriginalFile() : $file;
        if ($original instanceof \TYPO3\CMS\Core\Resource\File && $original->isMissing()) {
            return null;
        }
        $extension = strtolower($file->getExtension());
        $data = [
            'type' => 'file',
            'url' => $this->rootRelative($file->getPublicUrl()),
            'title' => $this->property($file, 'title'),
            'description' => $this->property($file, 'description'),
            'copyright' => $this->property($file, 'copyright'),
        ];
        if (in_array($extension, self::RASTER, true)) {
            return ['type' => 'image', 'alt' => (string)$this->property($file, 'alternative')] + $this->responsive($file) + $data;
        }
        if ($extension === 'svg') {
            return ['type' => 'image', 'alt' => (string)$this->property($file, 'alternative'), 'srcset' => [],
                'width' => (int)$file->getProperty('width'), 'height' => (int)$file->getProperty('height'), ] + $data;
        }
        if ($original instanceof \TYPO3\CMS\Core\Resource\File && ($helper = $this->onlineMedia->getOnlineMediaHelper($original)) !== false) {
            return ['type' => 'video', 'provider' => $extension, 'videoId' => $helper->getOnlineMediaId($original)] + $data;
        }
        return $data + [
            'name' => $file->getName(),
            'extension' => $extension,
            'mimeType' => $file->getMimeType(),
            'size' => (int)$file->getSize(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function responsive(FileInterface $file): array
    {
        $crop = CropVariantCollection::create((string)$file->getProperty('crop'));
        $sourceWidth = (int)$file->getProperty('width');
        $area = $crop->getCropArea('default');
        $absoluteCrop = $area->isEmpty() ? null : $area->makeAbsoluteBasedOnFile($file);
        if ($absoluteCrop !== null) {
            $sourceWidth = (int)$absoluteCrop->asArray()['width'];
        }
        $widths = array_values(array_filter(self::WIDTHS, static fn(int $width): bool => $width < $sourceWidth));
        $widths[] = min($sourceWidth, 2200);
        $srcset = [];
        $largest = null;
        foreach (array_unique($widths) as $width) {
            $processed = $this->processImage($file, ['width' => $width, 'crop' => $absoluteCrop, 'fileExtension' => 'webp']);
            if ($processed === null) {
                continue;
            }
            $srcset[] = ['url' => $this->rootRelative($processed->getPublicUrl()), 'width' => (int)$processed->getProperty('width')];
            $largest = $processed;
        }
        return [
            'url' => $srcset === [] ? $this->rootRelative($file->getPublicUrl()) : $srcset[array_key_last($srcset)]['url'],
            'width' => (int)($largest?->getProperty('width') ?? $file->getProperty('width')),
            'height' => (int)($largest?->getProperty('height') ?? $file->getProperty('height')),
            'srcset' => $srcset,
        ];
    }

    /**
     * @param array<string, mixed> $instructions
     */
    private function processImage(FileInterface $file, array $instructions): ?ProcessedFile
    {
        try {
            return $this->imageService->applyProcessingInstructions($file, array_filter($instructions));
        } catch (\RuntimeException $exception) {
            $this->logger->warning('Image could not be processed', ['file' => $file->getIdentifier(), 'exception' => $exception]);
            return null;
        }
    }

    /**
     * @param non-empty-string $name
     */
    private function property(FileInterface $file, string $name): ?string
    {
        $value = $file->hasProperty($name) ? trim((string)$file->getProperty($name)) : '';
        return $value === '' ? null : $value;
    }

    /**
     * Assets are served same-origin by the frontend host, so host prefixes must not leak into the contract.
     */
    private function rootRelative(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        $path = (string)parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        return '/' . ltrim($path, '/') . (is_string($query) ? '?' . $query : '');
    }
}

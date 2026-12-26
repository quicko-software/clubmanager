<?php

declare(strict_types=1);

namespace Quicko\Clubmanager\ViewHelpers;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Extbase\Service\ImageService;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Absolute address of the configured mail logo. A missing or unreadable file must never stop a mail:
 * the result is then empty and the mail shows the default logo.
 */
final class MailLogoUriViewHelper extends AbstractViewHelper
{
  public function __construct(
    private readonly ImageService $imageService,
    private readonly LoggerInterface $logger,
  ) {
  }

  public function initializeArguments(): void
  {
    $this->registerArgument('file', 'string', 'EXT: path, path below the public folder or combined identifier (1:/...)', true);
    $this->registerArgument('width', 'int', 'Maximum width in pixels', true);
    $this->registerArgument('baseUrl', 'string', 'Base address of the site; mails are also sent without a web request', false, '');
  }

  public function render(): string
  {
    $file = trim((string)$this->arguments['file']);
    if ($file === '') {
      return '';
    }
    try {
      $image = $this->imageService->applyProcessingInstructions(
        $this->imageService->getImage($file, null, false),
        ['maxWidth' => $this->arguments['width']]
      );
      $uri = $this->imageService->getImageUri($image);
    } catch (\Throwable $exception) {
      $this->logger->warning('The configured mail logo cannot be used, the default logo is shown', [
        'file' => $file,
        'exception' => $exception,
      ]);

      return '';
    }
    if ($uri === '' || preg_match('~^(https?:)?//~', $uri) === 1) {
      return $uri;
    }
    $baseUrl = trim((string)$this->arguments['baseUrl']);

    return $baseUrl === '' ? '' : rtrim($baseUrl, '/') . '/' . ltrim($uri, '/');
  }
}

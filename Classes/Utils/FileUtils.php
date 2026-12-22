<?php

namespace Quicko\Clubmanager\Utils;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;

class FileUtils
{
  public static function generateTempFilename(string $prefix = 'temp', string $ext = '.tmp'): string
  {
    $varPath = Environment::getVarPath();
    $filename = '';
    while (true) {
      $filename = $varPath . '/' . uniqid($prefix, true) . $ext;
      if (!file_exists($filename)) {
        break;
      }
    }

    return $filename;
  }

  /**
   * Runs $callback without checking the backend user's file mounts on the storages of the given files.
   *
   * For files that belong to a record the caller has already checked (e.g. the signature image of a
   * settlement or cover letter): editors may use them in the document without a file mount of their own.
   * Keep $callback small and never evaluate user-supplied templates in it. The checks are restored afterwards.
   *
   * @template T
   *
   * @param iterable<FileReference|null> $files
   * @param callable(): T                $callback
   *
   * @return T
   */
  public static function withoutFileMountCheck(iterable $files, callable $callback): mixed
  {
    $storages = [];
    try {
      foreach ($files as $file) {
        $storage = $file?->getOriginalResource()->getStorage();
        if ($storage !== null && $storage->getEvaluatePermissions()) {
          $storages[] = $storage;
          $storage->setEvaluatePermissions(false);
        }
      }

      return $callback();
    } finally {
      foreach ($storages as $storage) {
        $storage->setEvaluatePermissions(true);
      }
    }
  }
}

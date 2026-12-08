<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\GeneratedFileFinder;

use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

class DirectoryFileFinder implements GeneratedFileFinderInterface
{
    /**
     * @var \Symfony\Component\Finder\Finder
     */
    protected $finder;

    public function __construct(Finder $finder)
    {
        $this->finder = $finder;
    }

    /**
     * @param array<string> $excludedFileNames
     */
    public function findFiles(string $directoryPath, array $excludedFileNames = []): Finder
    {
        $excludedFileNames = array_flip($excludedFileNames);

        $finder = clone $this->finder;
        $finder
            ->in($directoryPath)
            ->depth(0)
            ->filter(function (SplFileInfo $fileEntry) use ($excludedFileNames) {
                return !isset($excludedFileNames[$fileEntry->getFilename()]);
            });

        return $finder;
    }
}

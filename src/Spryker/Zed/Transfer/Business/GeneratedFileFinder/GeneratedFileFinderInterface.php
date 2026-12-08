<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\GeneratedFileFinder;

use Symfony\Component\Finder\Finder;

interface GeneratedFileFinderInterface
{
    /**
     * @param array<string> $excludedFileNames File names to skip before any other check.
     */
    public function findFiles(string $directoryPath, array $excludedFileNames = []): Finder;
}

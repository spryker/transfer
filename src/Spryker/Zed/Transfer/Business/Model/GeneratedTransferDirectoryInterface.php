<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\Model;

interface GeneratedTransferDirectoryInterface
{
    public function clear(): void;

    /**
     * @param array<string> $fileNamesToKeep
     *
     * @return array<string> The names of the removed files.
     */
    public function removeFilesExcept(array $fileNamesToKeep): array;
}

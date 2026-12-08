<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\Generator;

class GeneratedClassFile
{
    public const string STATUS_CREATED = 'created';

    public const string STATUS_UPDATED = 'updated';

    public const string STATUS_UNCHANGED = 'unchanged';

    public function __construct(
        protected readonly string $fileName,
        protected readonly string $status
    ) {
    }

    public function getFileName(): string
    {
        return $this->fileName;
    }

    public function getStatus(): string
    {
        return $this->status;
    }
}

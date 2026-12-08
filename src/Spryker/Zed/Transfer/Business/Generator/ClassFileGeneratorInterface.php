<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\Generator;

use Spryker\Zed\Transfer\Business\Model\Generator\DefinitionInterface;
use Spryker\Zed\Transfer\Business\Model\Generator\GeneratorInterface;

interface ClassFileGeneratorInterface extends GeneratorInterface
{
    public function generateClassFile(DefinitionInterface $definition): GeneratedClassFile;
}

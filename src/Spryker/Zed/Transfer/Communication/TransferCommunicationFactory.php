<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Communication;

use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Spryker\Zed\Kernel\Communication\AbstractCommunicationFactory;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * @method \Spryker\Zed\Transfer\TransferConfig getConfig()
 * @method \Spryker\Zed\Transfer\Business\TransferFacadeInterface getFacade()
 */
class TransferCommunicationFactory extends AbstractCommunicationFactory
{
    public function createGeneratorMessenger(OutputInterface $output): LoggerInterface
    {
        // The generation summary is logged as notice. It must be visible without -v.
        return new ConsoleLogger($output, [LogLevel::NOTICE => OutputInterface::VERBOSITY_NORMAL]);
    }
}

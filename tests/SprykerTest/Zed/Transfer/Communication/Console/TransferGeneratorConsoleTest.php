<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Communication\Console;

use Codeception\Test\Unit;
use Psr\Log\LoggerInterface;
use Spryker\Zed\Transfer\Business\TransferFacade;
use Spryker\Zed\Transfer\Communication\Console\TransferGeneratorConsole;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Communication
 * @group Console
 * @group TransferGeneratorConsoleTest
 * Add your own group annotations below this line
 */
class TransferGeneratorConsoleTest extends Unit
{
    protected const string SUMMARY_MESSAGE = 'Transfer files: 0 created, 0 updated, 0 removed, 1 up to date.';

    protected const string FILE_MESSAGE = 'FooTransfer.php was updated';

    public function testExecuteGeneratesDataTransfersWithoutDeletingThemFirst(): void
    {
        // Arrange
        $transferFacadeMock = $this->createMock(TransferFacade::class);
        $transferFacadeMock
            ->expects($this->never())
            ->method('deleteGeneratedDataTransferObjects');
        $transferFacadeMock
            ->expects($this->once())
            ->method('generateTransferObjects');

        $commandTester = $this->createCommandTester($transferFacadeMock);

        // Act
        $commandTester->execute([]);

        // Assert
        $this->assertSame(TransferGeneratorConsole::CODE_SUCCESS, $commandTester->getStatusCode());
    }

    public function testExecuteShowsGenerationSummaryAtNormalVerbosity(): void
    {
        // Arrange
        $transferFacadeMock = $this->createMock(TransferFacade::class);
        $transferFacadeMock
            ->method('generateTransferObjects')
            ->willReturnCallback(function (LoggerInterface $messenger): void {
                $messenger->notice(static::SUMMARY_MESSAGE);
                $messenger->info(static::FILE_MESSAGE);
            });

        $commandTester = $this->createCommandTester($transferFacadeMock);

        // Act
        $commandTester->execute([], ['verbosity' => OutputInterface::VERBOSITY_NORMAL]);

        // Assert
        $this->assertStringContainsString(static::SUMMARY_MESSAGE, $commandTester->getDisplay());
        $this->assertStringNotContainsString(static::FILE_MESSAGE, $commandTester->getDisplay());
    }

    protected function createCommandTester(TransferFacade $transferFacade): CommandTester
    {
        $transferGeneratorConsole = new TransferGeneratorConsole();
        $transferGeneratorConsole->setFacade($transferFacade);

        return new CommandTester($transferGeneratorConsole);
    }
}

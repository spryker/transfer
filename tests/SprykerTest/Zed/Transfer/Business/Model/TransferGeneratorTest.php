<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Business\Model;

use Codeception\Test\Unit;
use Psr\Log\AbstractLogger;
use Psr\Log\LogLevel;
use Spryker\Service\UtilEncoding\UtilEncodingService;
use Spryker\Zed\Transfer\Business\Generator\ClassFileGeneratorInterface;
use Spryker\Zed\Transfer\Business\Model\GeneratedTransferDirectoryInterface;
use Spryker\Zed\Transfer\Business\Model\Generator\ClassDefinition;
use Spryker\Zed\Transfer\Business\Model\Generator\ClassGenerator;
use Spryker\Zed\Transfer\Business\Model\Generator\DefinitionBuilderInterface;
use Spryker\Zed\Transfer\Business\Model\Generator\DefinitionNormalizer;
use Spryker\Zed\Transfer\Business\Model\Generator\TransferDefinitionBuilder;
use Spryker\Zed\Transfer\Business\Model\Generator\TransferDefinitionFinder;
use Spryker\Zed\Transfer\Business\Model\Generator\TransferDefinitionLoader;
use Spryker\Zed\Transfer\Business\Model\Generator\TransferDefinitionMerger;
use Spryker\Zed\Transfer\Business\Model\TransferGenerator;
use Spryker\Zed\Transfer\TransferConfig;
use Stringable;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Business
 * @group Model
 * @group TransferGeneratorTest
 * Add your own group annotations below this line
 * @property \SprykerTest\Zed\Transfer\TransferBusinessTester $tester
 */
class TransferGeneratorTest extends Unit
{
    public function testExecuteShouldGenerateExpectedTransfer(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Test/Transfer/'),
        ];
        $transferDefinitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $this->getTransferConfigMock());
        $this->assertCount(1, $transferDefinitionBuilder->getDefinitions($this->getMessengerMock()), 'Expected to get 1 class definition.');

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $transferDefinitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'CatFaceTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'CatFaceTransfer.php'),
        );
    }

    public function testExecuteRemovesStaleFilesExceptGeneratedOnes(): void
    {
        // Arrange
        $sourceDirectories = [
            codecept_data_dir('Project/Test/Transfer/'),
            codecept_data_dir('Vendor/Test2/Transfer/'),
        ];
        $definitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $this->getTransferConfigMock());

        $generatedTransferDirectoryMock = $this->createMock(GeneratedTransferDirectoryInterface::class);
        $generatedTransferDirectoryMock
            ->expects($this->once())
            ->method('removeFilesExcept')
            ->with($this->callback(function (array $fileNamesToKeep): bool {
                sort($fileNamesToKeep);

                return $fileNamesToKeep === ['AnEmptyOneTransfer.php', 'FooBarTransfer.php'];
            }))
            ->willReturn(['StaleTransfer.php']);

        $transferGenerator = new TransferGenerator(
            $this->getMessenger(),
            $this->getClassGenerator(),
            $definitionBuilder,
            $generatedTransferDirectoryMock,
        );

        // Act
        $transferGenerator->execute();

        // Assert
        $this->assertFileExists($this->getTargetDirectory() . 'FooBarTransfer.php');
        $this->assertFileExists($this->getTargetDirectory() . 'AnEmptyOneTransfer.php');
    }

    public function testExecuteLogsUpToDateFilesAndSummaryWhenNothingChanged(): void
    {
        // Arrange
        $definitionBuilder = $this->getTransferDefinitionBuilder($this->getMergedSourceDirectories(), $this->getTransferConfigMock());
        (new TransferGenerator($this->getMessenger(), $this->getClassGenerator(), $definitionBuilder))->execute();

        $recordingLogger = $this->createRecordingLogger();
        $transferGenerator = new TransferGenerator($recordingLogger, $this->getClassGenerator(), $definitionBuilder);

        // Act
        $transferGenerator->execute();

        // Assert
        $this->assertSame([], $recordingLogger->getMessages(LogLevel::INFO));
        $this->assertSame([
            '<info>FooBarTransfer.php</info> is up to date',
            '<info>AnEmptyOneTransfer.php</info> is up to date',
        ], $recordingLogger->getMessages(LogLevel::DEBUG));
        $this->assertSame(
            ['Transfer files: 0 created, 0 updated, 0 removed, 2 up to date.'],
            $recordingLogger->getMessages(LogLevel::NOTICE),
        );
    }

    public function testExecuteLogsCreatedUpdatedAndRemovedFilesWithSummary(): void
    {
        // Arrange
        $definitionBuilder = $this->getTransferDefinitionBuilder($this->getMergedSourceDirectories(), $this->getTransferConfigMock());
        (new TransferGenerator($this->getMessenger(), $this->getClassGenerator(), $definitionBuilder))->execute();
        unlink($this->getTargetDirectory() . 'AnEmptyOneTransfer.php');
        file_put_contents($this->getTargetDirectory() . 'FooBarTransfer.php', 'outdated content');

        $generatedTransferDirectoryMock = $this->createMock(GeneratedTransferDirectoryInterface::class);
        $generatedTransferDirectoryMock->method('removeFilesExcept')->willReturn(['StaleTransfer.php']);

        $recordingLogger = $this->createRecordingLogger();
        $transferGenerator = new TransferGenerator(
            $recordingLogger,
            $this->getClassGenerator(),
            $definitionBuilder,
            $generatedTransferDirectoryMock,
        );

        // Act
        $transferGenerator->execute();

        // Assert
        $this->assertSame([
            '<info>FooBarTransfer.php</info> was updated',
            '<info>AnEmptyOneTransfer.php</info> was created',
            '<info>StaleTransfer.php</info> was removed',
        ], $recordingLogger->getMessages(LogLevel::INFO));
        $this->assertSame(
            ['Transfer files: 1 created, 1 updated, 1 removed, 0 up to date.'],
            $recordingLogger->getMessages(LogLevel::NOTICE),
        );
    }

    public function testExecuteWithStrictnessTransfer(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Test/Transfer/'),
        ];
        $config = $this->getTransferConfigMock();
        $config->expects($this->any())->method('isTransferNameValidated')->willReturn(true);

        $definitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $config);
        $this->assertCount(1, $definitionBuilder->getDefinitions($this->getMessengerMock()), 'Expected to get 1 class definition.');

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $definitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'CatFaceTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'CatFaceTransfer.php'),
        );
    }

    public function testExecuteShouldGenerateExpectedMergedTransfer(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Project/Test/Transfer/'),
            codecept_data_dir('Vendor/Test2/Transfer/'),
        ];
        $definitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $this->getTransferConfigMock());
        $this->assertCount(2, $definitionBuilder->getDefinitions($this->getMessengerMock()), 'Expected to get 2 class definitions.');

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $definitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'FooBarTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.merged.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'FooBarTransfer.php'),
        );

        $this->assertFileExists($this->getTargetDirectory() . 'AnEmptyOneTransfer.php');
    }

    public function testExecuteShouldGenerateExpectedDeprecatedTransfer(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Deprecated/Transfer/'),
        ];
        $definitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $this->getTransferConfigMock());
        $this->assertCount(1, $definitionBuilder->getDefinitions($this->getMessengerMock()), 'Expected to get 1 class definition.');

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $definitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'DeprecatedFooBarTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.deprecated.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'DeprecatedFooBarTransfer.php'),
        );
    }

    public function testExecuteShouldGenerateExpectedMergedDeprecatedTransfer(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Vendor/Deprecated/Transfer/'),
            codecept_data_dir('Project/Deprecated/Transfer/'),
        ];
        $definitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $this->getTransferConfigMock());
        $this->assertCount(1, $definitionBuilder->getDefinitions($this->getMessengerMock()), 'Expected to get 1 class definition.');

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $definitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'MergedDeprecatedFooBarTransfer.php');

        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.merged.deprecated.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'MergedDeprecatedFooBarTransfer.php'),
        );
    }

    public function testTypeShimShouldBeAppliedToDocblock(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Test/Transfer/'),
        ];
        $configMock = $this->getTransferConfigMock();
        $configMock->method('getTypeShims')->willReturn([
            'CatFace' => [
                'name' => [
                    'string' => 'int',
                ],
                'typedArray' => [
                    'string[]' => 'int[]',
                ],
            ],
        ]);
        $transferDefinitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $configMock);

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $transferDefinitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'CatFaceTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.shimmed.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'CatFaceTransfer.php'),
        );
    }

    public function testTypeAssertionShouldBeInjectedIfConfigured(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Test/Transfer/'),
        ];
        $configMock = $this->createMock(TransferConfig::class);
        $configMock->method('isDebugEnabled')->willReturn(true);
        $transferDefinitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $configMock);

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $transferDefinitionBuilder);
        $transferGenerator->execute();

        $this->assertFileExists($this->getTargetDirectory() . 'CatFaceTransfer.php');
        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.typecheck.transfer.php')),
            file_get_contents($this->getTargetDirectory() . 'CatFaceTransfer.php'),
        );
    }

    public function testStrictTransferCodeLayoutIsCorrect(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Strict/Transfer/'),
        ];

        $transferDefinitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories);
        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $transferDefinitionBuilder);
        $transferGenerator->execute();

        $this->assertTransferClassContent(
            'expected.partially_strict.transfer.php',
            'PartiallyStrictTransfer.php',
            'Partially strict transfer has incorrect content',
        );
        $this->assertTransferClassContent(
            'expected.fully_strict.transfer.php',
            'FullyStrictTransfer.php',
            'Fully strict transfer has incorrect content',
        );
    }

    public function testArrayRequireShouldBeChecked(): void
    {
        $sourceDirectories = [
            codecept_data_dir('test_files/Generated/'),
        ];
        $configMock = $this->getTransferConfigMock();
        $configMock->method('isArrayRequireValidationEnabled')->willReturn(true);
        $transferDefinitionBuilder = $this->getTransferDefinitionBuilder($sourceDirectories, $configMock);

        $messenger = $this->getMessenger();
        $generator = $this->getClassGenerator();

        $transferGenerator = new TransferGenerator($messenger, $generator, $transferDefinitionBuilder);
        $transferGenerator->execute();

        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/expected.arrayrequire.transfer.php')),
            file_get_contents(codecept_data_dir('test_files/Generated/GeneratedTransfer.php')),
        );
    }

    protected function assertTransferClassContent(
        string $expectedTransferFileName,
        string $actualTransferClassName,
        string $message = ''
    ): void {
        $generatedTransferFilePath = $this->getTargetDirectory() . $actualTransferClassName;
        $this->assertFileExists($generatedTransferFilePath);

        $this->assertSame(
            file_get_contents(codecept_data_dir('test_files/' . $expectedTransferFileName)),
            file_get_contents($generatedTransferFilePath),
            $message,
        );
    }

    /**
     * @return array<string>
     */
    protected function getMergedSourceDirectories(): array
    {
        return [
            codecept_data_dir('Project/Test/Transfer/'),
            codecept_data_dir('Vendor/Test2/Transfer/'),
        ];
    }

    protected function createRecordingLogger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /**
             * @var array<string, array<string>>
             */
            protected array $messagesByLevel = [];

            /**
             * @param mixed $level
             * @param \Stringable|string $message
             * @param array<mixed> $context
             */
            public function log($level, Stringable|string $message, array $context = []): void
            {
                $this->messagesByLevel[$level][] = (string)$message;
            }

            /**
             * @return array<string>
             */
            public function getMessages(string $level): array
            {
                return $this->messagesByLevel[$level] ?? [];
            }
        };
    }

    protected function getTargetDirectory(): string
    {
        return codecept_output_dir();
    }

    protected function getMessenger(): ConsoleLogger
    {
        $messenger = new ConsoleLogger(new ConsoleOutput(OutputInterface::VERBOSITY_QUIET));

        return $messenger;
    }

    protected function getClassGenerator(): ClassFileGeneratorInterface
    {
        $targetDirectory = $this->getTargetDirectory();

        return new ClassGenerator($targetDirectory);
    }

    protected function getTransferDefinitionBuilder(array $sourceDirectories, ?TransferConfig $config = null): DefinitionBuilderInterface
    {
        if ($config === null) {
            $config = new TransferConfig();
        }
        $finder = new TransferDefinitionFinder($sourceDirectories);
        $normalizer = new DefinitionNormalizer();
        $loader = new TransferDefinitionLoader($finder, $normalizer, $config, new UtilEncodingService());
        $definitionBuilder = new TransferDefinitionBuilder(
            $loader,
            new TransferDefinitionMerger(new TransferConfig(), $this->getMessengerMock()),
            new ClassDefinition($config),
        );

        return $definitionBuilder;
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Transfer\TransferConfig
     */
    protected function getTransferConfigMock(): TransferConfig
    {
        $configMock = $this->createMock(TransferConfig::class);
        $configMock->method('isDebugEnabled')->willReturn(false);

        return $configMock;
    }

    /**
     * @return \Symfony\Component\Console\Logger\ConsoleLogger|\PHPUnit\Framework\MockObject\MockObject
     */
    protected function getMessengerMock(): ConsoleLogger
    {
        return $this->getMockBuilder(ConsoleLogger::class)->disableOriginalConstructor()->getMock();
    }
}

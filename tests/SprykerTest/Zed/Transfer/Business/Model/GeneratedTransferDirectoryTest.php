<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Business\Model;

use Codeception\Test\Unit;
use Spryker\Zed\Transfer\Business\GeneratedFileFinder\DirectoryFileFinder;
use Spryker\Zed\Transfer\Business\GeneratedFileFinder\GeneratedFileFinderInterface;
use Spryker\Zed\Transfer\Business\Model\GeneratedTransferDirectory;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Business
 * @group Model
 * @group GeneratedTransferDirectoryTest
 * Add your own group annotations below this line
 */
class GeneratedTransferDirectoryTest extends Unit
{
    public function testClearAbortsOnNonExistingDirectory(): void
    {
        $fileSystemMock = $this->getFileSystemMock();
        $fileSystemMock
            ->expects($this->once())
            ->method('exists')
            ->willReturn(false);
        $fileSystemMock
            ->expects($this->never())
            ->method('remove');

        $finderMock = $this->createGeneratedFileFinderMock();
        $finderMock
            ->expects($this->never())
            ->method('findFiles');

        $generatedDirectory = new GeneratedTransferDirectory('/foo/bar/baz', $fileSystemMock, $finderMock);
        $generatedDirectory->clear();
    }

    public function testRemoveFilesExceptRemovesOnlyFilesNotInKeepList(): void
    {
        // Arrange
        $directoryPath = $this->createDirectoryWithFiles(['KeptTransfer.php', 'StaleTransfer.php']);
        $generatedDirectory = new GeneratedTransferDirectory(
            $directoryPath,
            new Filesystem(),
            new DirectoryFileFinder(new Finder()),
        );

        // Act
        $removedFileNames = $generatedDirectory->removeFilesExcept(['KeptTransfer.php']);

        // Assert
        $this->assertSame(['StaleTransfer.php'], $removedFileNames);
        $this->assertFileExists($directoryPath . 'KeptTransfer.php');
        $this->assertFileDoesNotExist($directoryPath . 'StaleTransfer.php');
    }

    public function testRemoveFilesExceptReturnsEmptyListForNonExistingDirectory(): void
    {
        // Arrange
        $fileSystemMock = $this->getFileSystemMock();
        $fileSystemMock->method('exists')->willReturn(false);
        $fileSystemMock->expects($this->never())->method('remove');

        $finderMock = $this->createGeneratedFileFinderMock();
        $finderMock->expects($this->never())->method('findFiles');

        $generatedDirectory = new GeneratedTransferDirectory('/foo/bar/baz', $fileSystemMock, $finderMock);

        // Act
        $removedFileNames = $generatedDirectory->removeFilesExcept([]);

        // Assert
        $this->assertSame([], $removedFileNames);
    }

    protected function tearDown(): void
    {
        $directoryPath = $this->getFixtureDirectory();
        if (is_dir($directoryPath)) {
            (new Filesystem())->remove($directoryPath);
        }
    }

    /**
     * @param array<string> $fileNames
     */
    protected function createDirectoryWithFiles(array $fileNames): string
    {
        $directoryPath = $this->getFixtureDirectory();
        $fileSystem = new Filesystem();
        $fileSystem->mkdir($directoryPath);

        foreach ($fileNames as $fileName) {
            $fileSystem->dumpFile($directoryPath . $fileName, '<?php');
        }

        return $directoryPath;
    }

    protected function getFixtureDirectory(): string
    {
        return codecept_output_dir('GeneratedTransferDirectoryTest/');
    }

    /**
     * @return \Spryker\Zed\Transfer\Business\GeneratedFileFinder\GeneratedFileFinderInterface|\PHPUnit\Framework\MockObject\MockObject
     */
    protected function createGeneratedFileFinderMock(): GeneratedFileFinderInterface
    {
        return $this->createMock(GeneratedFileFinderInterface::class);
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Symfony\Component\Filesystem\Filesystem
     */
    protected function getFileSystemMock(): Filesystem
    {
        return $this
            ->getMockBuilder(Filesystem::class)
            ->getMock();
    }
}

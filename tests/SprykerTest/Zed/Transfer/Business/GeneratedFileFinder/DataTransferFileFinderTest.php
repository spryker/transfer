<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Business\GeneratedFileFinder;

use Codeception\Test\Unit;
use Spryker\Zed\Transfer\Business\GeneratedFileFinder\DataTransferFileFinder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Business
 * @group GeneratedFileFinder
 * @group DataTransferFileFinderTest
 * Add your own group annotations below this line
 */
class DataTransferFileFinderTest extends Unit
{
    protected const string EXISTING_DATA_TRANSFER_FILE_NAME = 'AddressTransfer.php';

    protected const string EXCLUDED_FILE_NAME = 'ExcludedTransfer.php';

    protected function tearDown(): void
    {
        $directoryPath = $this->getFixtureDirectory();
        if (is_dir($directoryPath)) {
            (new Filesystem())->remove($directoryPath);
        }
    }

    public function testFindFilesReturnsDataTransferFiles(): void
    {
        // Arrange
        $directoryPath = $this->createDirectoryWithFiles([static::EXISTING_DATA_TRANSFER_FILE_NAME]);

        // Act
        $fileNames = $this->getFileNames((new DataTransferFileFinder(new Finder()))->findFiles($directoryPath));

        // Assert
        $this->assertSame([static::EXISTING_DATA_TRANSFER_FILE_NAME], $fileNames);
    }

    public function testFindFilesSkipsExcludedFilesBeforeClassCheck(): void
    {
        // Arrange
        $directoryPath = $this->createDirectoryWithFiles([
            static::EXISTING_DATA_TRANSFER_FILE_NAME,
            static::EXCLUDED_FILE_NAME,
        ]);
        $dataTransferFileFinder = $this->createClassCheckRecordingFinder();

        // Act
        $fileNames = $this->getFileNames(
            $dataTransferFileFinder->findFiles($directoryPath, [static::EXCLUDED_FILE_NAME]),
        );

        // Assert
        $this->assertSame([static::EXISTING_DATA_TRANSFER_FILE_NAME], $fileNames);
        $this->assertSame([static::EXISTING_DATA_TRANSFER_FILE_NAME], $dataTransferFileFinder->classCheckedFileNames);
    }

    protected function createClassCheckRecordingFinder(): DataTransferFileFinder
    {
        return new class (new Finder()) extends DataTransferFileFinder {
            /**
             * @var array<string>
             */
            public array $classCheckedFileNames = [];

            protected function filterTransferFileEntry(SplFileInfo $fileEntry): bool
            {
                $this->classCheckedFileNames[] = $fileEntry->getFilename();

                return parent::filterTransferFileEntry($fileEntry);
            }
        };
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

    /**
     * @param iterable<\Symfony\Component\Finder\SplFileInfo> $files
     *
     * @return array<string>
     */
    protected function getFileNames(iterable $files): array
    {
        $fileNames = [];

        foreach ($files as $file) {
            $fileNames[] = $file->getFilename();
        }

        sort($fileNames);

        return $fileNames;
    }

    protected function getFixtureDirectory(): string
    {
        return codecept_output_dir('DataTransferFileFinderTest/');
    }
}

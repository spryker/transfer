<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\Transfer\Business\Model;

use Psr\Log\LoggerInterface;
use Spryker\Zed\Transfer\Business\Generator\ClassFileGeneratorInterface;
use Spryker\Zed\Transfer\Business\Generator\GeneratedClassFile;
use Spryker\Zed\Transfer\Business\Model\Generator\DefinitionBuilderInterface;

class TransferGenerator implements TransferGeneratorInterface
{
    /**
     * @var \Psr\Log\LoggerInterface
     */
    protected $messenger;

    /**
     * @var \Spryker\Zed\Transfer\Business\Generator\ClassFileGeneratorInterface
     */
    protected $generator;

    /**
     * @var \Spryker\Zed\Transfer\Business\Model\Generator\DefinitionBuilderInterface
     */
    protected $definitionBuilder;

    protected ?GeneratedTransferDirectoryInterface $generatedTransferDirectory;

    public function __construct(
        LoggerInterface $messenger,
        ClassFileGeneratorInterface $generator,
        DefinitionBuilderInterface $definitionBuilder,
        ?GeneratedTransferDirectoryInterface $generatedTransferDirectory = null
    ) {
        $this->messenger = $messenger;
        $this->generator = $generator;
        $this->definitionBuilder = $definitionBuilder;
        $this->generatedTransferDirectory = $generatedTransferDirectory;
    }

    /**
     * @return void
     */
    public function execute()
    {
        $definitions = $this->definitionBuilder->getDefinitions($this->messenger);
        $generatedFileNames = [];
        $fileCountByStatus = [
            GeneratedClassFile::STATUS_CREATED => 0,
            GeneratedClassFile::STATUS_UPDATED => 0,
            GeneratedClassFile::STATUS_UNCHANGED => 0,
        ];

        foreach ($definitions as $classDefinition) {
            $generatedClassFile = $this->generator->generateClassFile($classDefinition);
            $generatedFileNames[] = $generatedClassFile->getFileName();
            $fileCountByStatus[$generatedClassFile->getStatus()]++;

            $this->logGeneratedClassFile($generatedClassFile);
        }

        $removedFileNames = $this->removeStaleFiles($generatedFileNames);

        $this->messenger->notice(sprintf(
            'Transfer files: %d created, %d updated, %d removed, %d up to date.',
            $fileCountByStatus[GeneratedClassFile::STATUS_CREATED],
            $fileCountByStatus[GeneratedClassFile::STATUS_UPDATED],
            count($removedFileNames),
            $fileCountByStatus[GeneratedClassFile::STATUS_UNCHANGED],
        ));
    }

    protected function logGeneratedClassFile(GeneratedClassFile $generatedClassFile): void
    {
        if ($generatedClassFile->getStatus() === GeneratedClassFile::STATUS_UNCHANGED) {
            $this->messenger->debug(sprintf('<info>%s</info> is up to date', $generatedClassFile->getFileName()));

            return;
        }

        $this->messenger->info(sprintf(
            '<info>%s</info> was %s',
            $generatedClassFile->getFileName(),
            $generatedClassFile->getStatus(),
        ));
    }

    /**
     * @param array<string> $generatedFileNames
     *
     * @return array<string>
     */
    protected function removeStaleFiles(array $generatedFileNames): array
    {
        if ($this->generatedTransferDirectory === null) {
            return [];
        }

        $removedFileNames = $this->generatedTransferDirectory->removeFilesExcept($generatedFileNames);

        foreach ($removedFileNames as $removedFileName) {
            $this->messenger->info(sprintf('<info>%s</info> was removed', $removedFileName));
        }

        return $removedFileNames;
    }
}

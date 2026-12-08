<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Business\Model\Generator;

use Codeception\Test\Unit;
use RuntimeException;
use Spryker\Zed\Transfer\Business\Generator\GeneratedClassFile;
use Spryker\Zed\Transfer\Business\Model\Generator\ClassDefinition;
use Spryker\Zed\Transfer\Business\Model\Generator\ClassGenerator;
use Spryker\Zed\Transfer\Business\Model\Generator\DataBuilderClassGenerator;
use Spryker\Zed\Transfer\Business\Model\Generator\DataBuilderDefinition;
use Spryker\Zed\Transfer\TransferConfig;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Business
 * @group Model
 * @group Generator
 * @group ClassGeneratorTest
 * Add your own group annotations below this line
 */
class ClassGeneratorTest extends Unit
{
    protected const int MODIFICATION_TIME_OFFSET_SECONDS = 3600;

    public function setUp(): void
    {
        $this->removeTargetDirectory();
    }

    public function tearDown(): void
    {
        $this->removeTargetDirectory();
    }

    public function testGenerateShouldCreateTargetDirectoryIfNotExist(): void
    {
        $transferGenerator = new DataBuilderClassGenerator($this->getFixtureDirectory());
        $transferDefinition = new DataBuilderDefinition();
        $transferDefinition->setDefinition([
            'name' => 'Name',
        ]);
        $transferGenerator->generate($transferDefinition);

        $this->assertTrue(is_dir($this->getFixtureDirectory()));
    }

    public function testGenerateDoesNotRewriteFileWhenContentIsUnchanged(): void
    {
        // Arrange
        $classGenerator = new ClassGenerator($this->getFixtureDirectory());
        $fileName = $classGenerator->generate($this->createClassDefinition());
        $filePath = $this->getFixtureDirectory() . $fileName;
        $pastModificationTime = time() - static::MODIFICATION_TIME_OFFSET_SECONDS;
        touch($filePath, $pastModificationTime);
        clearstatcache(true, $filePath);

        // Act
        $classGenerator->generate($this->createClassDefinition());

        // Assert
        clearstatcache(true, $filePath);
        $this->assertSame($pastModificationTime, filemtime($filePath));
    }

    public function testGenerateRewritesFileWhenContentIsChanged(): void
    {
        // Arrange
        $classGenerator = new ClassGenerator($this->getFixtureDirectory());
        $fileName = $classGenerator->generate($this->createClassDefinition());
        $filePath = $this->getFixtureDirectory() . $fileName;
        $expectedContent = file_get_contents($filePath);
        file_put_contents($filePath, 'outdated content');

        // Act
        $classGenerator->generate($this->createClassDefinition());

        // Assert
        $this->assertSame($expectedContent, file_get_contents($filePath));
    }

    public function testGenerateClassFileReportsCreatedForNewFile(): void
    {
        // Arrange
        $classGenerator = new ClassGenerator($this->getFixtureDirectory());

        // Act
        $generatedClassFile = $classGenerator->generateClassFile($this->createClassDefinition());

        // Assert
        $this->assertSame('UnchangedFooTransfer.php', $generatedClassFile->getFileName());
        $this->assertSame(GeneratedClassFile::STATUS_CREATED, $generatedClassFile->getStatus());
    }

    public function testGenerateClassFileReportsUnchangedForIdenticalContent(): void
    {
        // Arrange
        $classGenerator = new ClassGenerator($this->getFixtureDirectory());
        $classGenerator->generateClassFile($this->createClassDefinition());

        // Act
        $generatedClassFile = $classGenerator->generateClassFile($this->createClassDefinition());

        // Assert
        $this->assertSame(GeneratedClassFile::STATUS_UNCHANGED, $generatedClassFile->getStatus());
    }

    public function testGenerateClassFileReportsUpdatedForChangedContent(): void
    {
        // Arrange
        $classGenerator = new ClassGenerator($this->getFixtureDirectory());
        $fileName = $classGenerator->generateClassFile($this->createClassDefinition())->getFileName();
        file_put_contents($this->getFixtureDirectory() . $fileName, 'outdated content');

        // Act
        $generatedClassFile = $classGenerator->generateClassFile($this->createClassDefinition());

        // Assert
        $this->assertSame(GeneratedClassFile::STATUS_UPDATED, $generatedClassFile->getStatus());
    }

    public function testClassGeneratorInitializesWithNewTemplatesPath(): void
    {
        $generator = new ClassGenerator($this->getFixtureDirectory());

        $this->assertInstanceOf(ClassGenerator::class, $generator);
    }

    public function testClassGeneratorFallsBackToLegacyTemplatesPath(): void
    {
        $generator = new class ($this->getFixtureDirectory()) extends ClassGenerator {
            public const TWIG_TEMPLATES_LOCATION = '/non-existent-primary/';

            // Fallback points to the same real templates location
            public const TWIG_TEMPLATES_LOCATION_FALLBACK = '/../../../../../../../templates/generator/';
        };

        $this->assertInstanceOf(ClassGenerator::class, $generator);
    }

    public function testClassGeneratorThrowsExceptionWhenBothTemplatePathsNotFound(): void
    {
        $this->expectException(RuntimeException::class);

        new class ($this->getFixtureDirectory()) extends ClassGenerator {
            public const TWIG_TEMPLATES_LOCATION = '/non-existent-primary/';

            public const TWIG_TEMPLATES_LOCATION_FALLBACK = '/non-existent-fallback/';
        };
    }

    public function testDataBuilderClassGeneratorInitializesWithNewTemplatesPath(): void
    {
        $generator = new DataBuilderClassGenerator($this->getFixtureDirectory());

        $this->assertInstanceOf(DataBuilderClassGenerator::class, $generator);
    }

    public function testDataBuilderClassGeneratorFallsBackToLegacyTemplatesPath(): void
    {
        $generator = new class ($this->getFixtureDirectory()) extends DataBuilderClassGenerator {
            public const TWIG_TEMPLATES_LOCATION = '/non-existent-primary/';

            public const TWIG_TEMPLATES_LOCATION_FALLBACK = '/../../../../../../../templates/generator/';
        };

        $this->assertInstanceOf(DataBuilderClassGenerator::class, $generator);
    }

    public function testDataBuilderClassGeneratorThrowsExceptionWhenBothTemplatePathsNotFound(): void
    {
        $this->expectException(RuntimeException::class);

        new class ($this->getFixtureDirectory()) extends DataBuilderClassGenerator {
            public const TWIG_TEMPLATES_LOCATION = '/non-existent-primary/';

            public const TWIG_TEMPLATES_LOCATION_FALLBACK = '/non-existent-fallback/';
        };
    }

    private function createClassDefinition(): ClassDefinition
    {
        $classDefinition = new ClassDefinition(new TransferConfig());
        $classDefinition->setDefinition([
            'name' => 'UnchangedFoo',
            'property' => [
                [
                    'name' => 'bar',
                    'type' => 'string',
                    'bundles' => ['Test'],
                ],
            ],
        ]);

        return $classDefinition;
    }

    private function removeTargetDirectory(): void
    {
        if (is_dir($this->getFixtureDirectory())) {
            $filesystem = new Filesystem();
            $filesystem->remove($this->getFixtureDirectory());
        }
    }

    private function getFixtureDirectory(): string
    {
        return __DIR__ . '/FixturesTest/';
    }
}

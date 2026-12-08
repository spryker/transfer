<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Transfer\Business\Model;

use Codeception\Stub;
use Codeception\Test\Unit;
use Psr\Log\LoggerInterface;
use Spryker\Service\UtilEncoding\UtilEncodingService;
use Spryker\Zed\Transfer\Business\Model\Generator\TransferDefinitionFinder;
use Spryker\Zed\Transfer\Business\Model\TransferValidator;
use Spryker\Zed\Transfer\Business\XmlValidator\XmlValidatorInterface;
use Spryker\Zed\Transfer\TransferConfig;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Transfer
 * @group Business
 * @group Model
 * @group TransferValidatorTest
 * Add your own group annotations below this line
 */
class TransferValidatorTest extends Unit
{
    /**
     * @var \Symfony\Component\Console\Output\OutputInterface
     */
    protected $output;

    public function testValidate(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Test/Transfer/'),
        ];
        $definitionFinder = $this->getDefinitionFinder($sourceDirectories);
        $messenger = $this->getMessengerMock();
        $config = new TransferConfig();
        $xmlValidator = $this->getXmlValidatorMock();
        $transferValidator = new TransferValidator($messenger, $definitionFinder, $config, $xmlValidator, new UtilEncodingService());

        $options = [
            'bundle' => null,
            'verbose' => true,
        ];
        $result = $transferValidator->validate($options);

        $this->assertTrue($result);
    }

    public function testValidateWithBC(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Error/Transfer/'),
        ];
        $definitionFinder = $this->getDefinitionFinder($sourceDirectories);
        $messenger = $this->getMessengerMock();
        $config = new TransferConfig();
        $xmlValidator = $this->getXmlValidatorMock();
        $transferValidator = new TransferValidator($messenger, $definitionFinder, $config, $xmlValidator, new UtilEncodingService());

        $options = [
            'bundle' => null,
            'verbose' => true,
        ];
        $result = $transferValidator->validate($options);

        $this->assertTrue($result);
    }

    public function testValidateWithoutBC(): void
    {
        $sourceDirectories = [
            codecept_data_dir('Shared/Error/Transfer/'),
        ];
        $definitionFinder = $this->getDefinitionFinder($sourceDirectories);
        $messenger = $this->getMessengerMock();
        $config = $this->getTransferConfigMock();
        $config->expects($this->any())->method('isTransferNameValidated')->willReturn(true);
        $xmlValidator = $this->getXmlValidatorMock();

        $transferValidator = new TransferValidator($messenger, $definitionFinder, $config, $xmlValidator, new UtilEncodingService());

        $options = [
            'bundle' => null,
            'verbose' => true,
        ];
        $result = $transferValidator->validate($options);

        $this->assertFalse($result);
    }

    public function testValidateReportsInvalidPropertyType(): void
    {
        // Arrange
        $warnings = [];
        $transferValidator = $this->createTransferValidator('Shared/PropertyValidation/InvalidType/Transfer/', $warnings);

        // Act
        $isValid = $transferValidator->validate(['bundle' => null, 'verbose' => true]);

        // Assert
        $this->assertFalse($isValid);
        $this->assertSame(['Test.PropertyValidation.name: unknownType is an invalid simple type'], $warnings);
    }

    public function testValidateReportsDuplicateSingularNamesOfValidProperties(): void
    {
        // Arrange
        $warnings = [];
        $transferValidator = $this->createTransferValidator('Shared/PropertyValidation/DuplicateSingular/Transfer/', $warnings);

        // Act
        $isValid = $transferValidator->validate(['bundle' => null, 'verbose' => true]);

        // Assert
        $this->assertFalse($isValid);
        $this->assertSame(['Test.PropertyValidation: has same singular name used for different properties'], $warnings);
    }

    public function testValidateIgnoresSingularNameOfInvalidPropertyInDuplicateCheck(): void
    {
        // Arrange
        $warnings = [];
        $transferValidator = $this->createTransferValidator('Shared/PropertyValidation/InvalidPropertySingular/Transfer/', $warnings);

        // Act
        $isValid = $transferValidator->validate(['bundle' => null, 'verbose' => true]);

        // Assert
        $this->assertFalse($isValid);
        $this->assertSame(['Test.PropertyValidation.otherItem: unknownType is an invalid simple type'], $warnings);
    }

    public function testValidateReportsInvalidPropertyNameWhenCaseIsValidated(): void
    {
        // Arrange
        $warnings = [];
        $transferConfigMock = $this->getMockBuilder(TransferConfig::class)->onlyMethods(['isCaseValidated'])->getMock();
        $transferConfigMock->method('isCaseValidated')->willReturn(true);
        $transferValidator = $this->createTransferValidator(
            'Shared/PropertyValidation/InvalidPropertyName/Transfer/',
            $warnings,
            $transferConfigMock,
        );

        // Act
        $isValid = $transferValidator->validate(['bundle' => null, 'verbose' => true]);

        // Assert
        $this->assertFalse($isValid);
        $this->assertSame(['Test.PropertyValidation.Invalid_name is an invalid property name'], $warnings);
    }

    /**
     * @param array<string> $warnings
     */
    protected function createTransferValidator(string $sourceDirectory, array &$warnings, ?TransferConfig $transferConfig = null): TransferValidator
    {
        $messengerMock = $this->createMock(LoggerInterface::class);
        $messengerMock
            ->method('warning')
            ->willReturnCallback(function (string $message) use (&$warnings): void {
                $warnings[] = $message;
            });

        return new TransferValidator(
            $messengerMock,
            $this->getDefinitionFinder([codecept_data_dir($sourceDirectory)]),
            $transferConfig ?? new TransferConfig(),
            $this->getXmlValidatorMock(),
            new UtilEncodingService(),
        );
    }

    protected function getDefinitionFinder(array $sourceDirectories): TransferDefinitionFinder
    {
        $this->output = new ConsoleOutput();
        $definitionFinder = new TransferDefinitionFinder(
            $sourceDirectories,
        );

        return $definitionFinder;
    }

    /**
     * @return \Symfony\Component\Console\Logger\ConsoleLogger|\PHPUnit\Framework\MockObject\MockObject
     */
    protected function getMessengerMock(): ConsoleLogger
    {
        return $this->getMockBuilder(ConsoleLogger::class)->disableOriginalConstructor()->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Transfer\TransferConfig
     */
    protected function getTransferConfigMock(): TransferConfig
    {
        return $this->getMockBuilder(TransferConfig::class)->onlyMethods(['isTransferNameValidated'])->getMock();
    }

    /**
     * @return \PHPUnit\Framework\MockObject\MockObject|\Spryker\Zed\Transfer\Business\XmlValidator\XmlValidatorInterface
     */
    protected function getXmlValidatorMock(): XmlValidatorInterface
    {
        return Stub::makeEmpty(XmlValidatorInterface::class, [
            'isValid' => true,
        ]);
    }
}

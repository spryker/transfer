<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Shared\Transfer\Log\Processor;

use Spryker\Service\UtilSanitize\UtilSanitizeServiceInterface;
use Spryker\Shared\Kernel\Transfer\TransferInterface;

class TransferSanitizerProcessor
{
    public const string EXTRA = 'transfer';

    public const string CONTEXT_KEY = 'transfer';

    public const string RECORD_EXTRA = 'extra';

    public const string RECORD_CONTEXT = 'context';

    /**
     * @param array<string> $sanitizeKeys
     */
    public function __construct(
        protected UtilSanitizeServiceInterface $utilSanitizeService,
        protected array $sanitizeKeys,
        protected string $sanitizedValue,
    ) {
    }

    /**
     * @param \Monolog\LogRecord|array<string, array> $record
     *
     * @return \Monolog\LogRecord|array<string, array>
     */
    public function __invoke($record)
    {
        $transfer = $this->findTransfer((array)$record[static::RECORD_CONTEXT]);
        if (!($transfer instanceof TransferInterface)) {
            return $record;
        }

        $contextData = $this->transferToArray($transfer);
        $contextData['class'] = get_class($transfer);
        $sanitizedData = $this->utilSanitizeService->sanitizeArray($contextData, $this->sanitizeKeys, $this->sanitizedValue);

        if (is_array($record)) {
            unset($record[static::RECORD_CONTEXT][static::CONTEXT_KEY]);
            $record[static::RECORD_EXTRA][static::EXTRA] = $sanitizedData;

            return $record;
        }

        $record->extra[static::EXTRA] = $sanitizedData;

        return $record;
    }

    protected function transferToArray(TransferInterface $transfer): array
    {
        $transferArray = $transfer->toArray();

        foreach ($transferArray as $key => $value) {
            if (is_array($value) && (current($value) instanceof TransferInterface)) {
                foreach ($value as $position => $transfer) {
                    $value[$position] = $this->transferToArray($transfer);
                }
            }
        }

        return $transferArray;
    }

    protected function findTransfer(array $context): ?TransferInterface
    {
        if (!empty($context[static::CONTEXT_KEY])) {
            return $context[static::CONTEXT_KEY];
        }
        if (current($context) instanceof TransferInterface) {
            return current($context);
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace Xver\MiCartera\Domain\Stock\Domain\Transaction;

use Xver\MiCartera\Domain\Number\Domain\Number;

/**
 * @psalm-api
 */
class TransactionAmountVO extends Number
{
    /** @var numeric-string */
    final public const string VALUE_MIN = '0.000000001';

    /** @var numeric-string */
    final public const string VALUE_MAX = '999999999.999999999';

    /** @var numeric-string */
    #[\Override]
    protected string $valueMin = self::VALUE_MIN;

    /** @var numeric-string */
    #[\Override]
    protected string $valueMax = self::VALUE_MAX;
    #[\Override]
    protected int $maxDecimals = 9;

    public function __construct(Number $value)
    {
        parent::__construct($value->getValue());
    }
}

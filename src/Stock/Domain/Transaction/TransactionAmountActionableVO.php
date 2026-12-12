<?php

declare(strict_types=1);

namespace Xver\MiCartera\Domain\Stock\Domain\Transaction;

use Xver\MiCartera\Domain\Number\Domain\Number;

/**
 * @psalm-api
 */
class TransactionAmountActionableVO extends Number
{
    /** @var numeric-string */
    #[\Override]
    protected string $valueMin = '0';

    /** @var numeric-string */
    #[\Override]
    protected string $valueMax = '999999999.999999999';
    #[\Override]
    protected int $maxDecimals = 9;

    public function __construct(Number $value)
    {
        parent::__construct($value->getValue());
    }
}

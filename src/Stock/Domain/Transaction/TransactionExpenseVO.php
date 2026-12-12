<?php

declare(strict_types=1);

namespace Xver\MiCartera\Domain\Stock\Domain\Transaction;

use Xver\MiCartera\Domain\Currency\Domain\Currency;
use Xver\MiCartera\Domain\Money\Domain\MoneyVO;
use Xver\MiCartera\Domain\Number\Domain\Number;

/**
 * @psalm-api
 */
class TransactionExpenseVO extends MoneyVO
{
    /** @var numeric-string */
    #[\Override]
    protected string $valueMin = '0';
    #[\Override]
    protected string $numberPropertyName = 'expense';

    public function __construct(Number $value, Currency $currency)
    {
        $this->maxDecimals = $currency->getDecimals();
        parent::__construct($value, $currency);
    }
}

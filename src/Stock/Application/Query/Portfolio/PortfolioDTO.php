<?php

declare(strict_types=1);

namespace Xver\MiCartera\Domain\Stock\Application\Query\Portfolio;

use Xver\MiCartera\Domain\Account\Domain\Account;
use Xver\MiCartera\Domain\Money\Domain\MoneyVO;
use Xver\MiCartera\Domain\Number\Domain\Number;
use Xver\MiCartera\Domain\Number\Domain\NumberOperation;
use Xver\MiCartera\Domain\Stock\Domain\Portfolio\SummaryVO;
use Xver\MiCartera\Domain\Stock\Domain\StockPriceVO;
use Xver\MiCartera\Domain\Stock\Domain\StockProfitVO;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Accounting\MovementPriceVO;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Acquisition;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\AcquisitionCollection;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\TransactionAmountActionableVO;
use Xver\PhpAppCoreBundle\Entity\Application\Query\EntityCollectionQueryResponse;

/**
 * @template-extends EntityCollectionQueryResponse<Acquisition>
 */
final class PortfolioDTO extends EntityCollectionQueryResponse
{
    private NumberOperation $numberOperation;

    public function __construct(
        private readonly Account $account,
        AcquisitionCollection $outstandingPositionsCollection,
        private readonly SummaryVO $summary,
        int $limit = 0,
        public readonly int $page = 0
    ) {
        parent::__construct($outstandingPositionsCollection, $limit, $page);
        $this->numberOperation = new NumberOperation();
    }

    public function getAccount(): Account
    {
        return $this->account;
    }

    public function getSummary(): SummaryVO
    {
        return $this->summary;
    }

    public function getPositionAcquisitionPrice(int $offset): StockProfitVO
    {
        return $this->calculateTotalPrice(
            $this->getCollection()->offsetGetOrThrow($offset)->getPrice(),
            $this->getCollection()->offsetGetOrThrow($offset)->getAmountActionable()
        );
    }

    public function getPositionMarketPrice(int $offset): StockProfitVO
    {
        return $this->calculateTotalPrice(
            $this->getCollection()->offsetGetOrThrow($offset)->getStock()->getPrice(),
            $this->getCollection()->offsetGetOrThrow($offset)->getAmountActionable()
        );
    }

    private function calculateTotalPrice(StockPriceVO $stockPrice, TransactionAmountActionableVO $amount): StockProfitVO
    {
        $totalPrice = $this->numberOperation->multiply(
            $stockPrice->getMaxDecimals(),
            $stockPrice,
            $amount,
            \RoundingMode::AwayFromZero
        );

        return new StockProfitVO(
            $totalPrice,
            $this->getAccount()->getCurrency()
        );
    }

    public function getPositionAcquisitionExpenses(int $offset): MoneyVO
    {
        return $this->getCollection()->offsetGetOrThrow($offset)->getExpensesUnaccountedFor();
    }

    public function getPositionProfitPrice(int $offset): StockProfitVO
    {
        $acqExpAsStockPrice = new StockProfitVO(
            new Number($this->getPositionAcquisitionExpenses($offset)->getValue()),
            $this->account->getCurrency()
        );

        $totalInvestment = new MovementPriceVO(
            $this->numberOperation->add(
                $acqExpAsStockPrice->getMaxDecimals(),
                $this->getPositionAcquisitionPrice($offset),
                $acqExpAsStockPrice
            ),
            $this->account->getCurrency()
        );

        return new StockProfitVO(
            $this->numberOperation->subtract(
                $totalInvestment->getMaxDecimals(),
                $this->getPositionMarketPrice($offset),
                $totalInvestment
            ),
            $this->account->getCurrency()
        );
    }

    public function getPositionProfitPercentage(int $offset): Number
    {
        $positionInvestment = $this->calculatePositionTotalInvestment($offset);
        $positionMarketPrice = $this->getPositionMarketPrice($offset);
        return $this->numberOperation->percentageDifference(
            $positionMarketPrice->getMaxDecimals(),
            2,
            $positionInvestment,
            $positionMarketPrice,
        );
    }

    private function calculatePositionTotalInvestment(int $offset): StockProfitVO
    {
        $positionExpensesAsStockProfit = new StockProfitVO(
            new Number($this->getPositionAcquisitionExpenses($offset)->getValue()),
            $this->getAccount()->getCurrency()
        );

        return new StockProfitVO(
            $this->numberOperation->add(
                $this->getPositionAcquisitionPrice($offset)->getMaxDecimals(),
                $this->getPositionAcquisitionPrice($offset),
                $positionExpensesAsStockProfit
            ),
            $this->getAccount()->getCurrency()
        );
    }
}

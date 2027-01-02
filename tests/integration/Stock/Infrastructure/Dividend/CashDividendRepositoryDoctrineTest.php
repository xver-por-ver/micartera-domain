<?php

declare(strict_types=1);

namespace Tests\integration\Stock\Infrastructure\Dividend;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Uid\Uuid;
use Tests\integration\IntegrationTestCase;
use Xver\MiCartera\Domain\Account\Domain\Account;
use Xver\MiCartera\Domain\Account\Infrastructure\Doctrine\AccountPersistence;
use Xver\MiCartera\Domain\Account\Infrastructure\Doctrine\AccountRepository;
use Xver\MiCartera\Domain\Currency\Domain\Currency;
use Xver\MiCartera\Domain\Currency\Infrastructure\Doctrine\CurrencyPersistence;
use Xver\MiCartera\Domain\Currency\Infrastructure\Doctrine\CurrencyRepository;
use Xver\MiCartera\Domain\Entity\Infrastructure\Doctrine\EntityPersistence;
use Xver\MiCartera\Domain\Exchange\Domain\Exchange;
use Xver\MiCartera\Domain\Exchange\Infrastructure\Doctrine\ExchangePersistence;
use Xver\MiCartera\Domain\Exchange\Infrastructure\Doctrine\ExchangeRepository;
use Xver\PhpAppCoreBundle\Entity\Domain\EntityNotFoundException;
use Xver\MiCartera\Domain\Money\Domain\MoneyVO;
use Xver\MiCartera\Domain\Number\Domain\Number;
use Xver\MiCartera\Domain\Number\Domain\NumberOperation;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividend;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividendAmountException;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividendAmountVO;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividendCollection;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividendMoneyVO;
use Xver\MiCartera\Domain\Stock\Domain\Dividend\CashDividendPerShareVO;
use Xver\MiCartera\Domain\Stock\Domain\Stock;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Accounting\Movement;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Accounting\MovementCollection;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Acquisition;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\AcquisitionCollection;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Criteria\FiFoCriteria;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\Liquidation;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\TransactionAbstract;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\TransactionAmountActionableVO;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\TransactionAmountVO;
use Xver\MiCartera\Domain\Stock\Domain\Transaction\TransactionExpenseVO;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Dividend\CashDividendPersistence;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Dividend\CashDividendRepository;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\StockPersistence;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\StockRepository;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Transaction\Accounting\MovementPersistence;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Transaction\AcquisitionPersistence;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Transaction\AcquisitionRepository;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Transaction\LiquidationPersistence;
use Xver\MiCartera\Domain\Stock\Infrastructure\Doctrine\Transaction\LiquidationRepository;

/**
 * @internal
 */
#[CoversClass(CashDividendRepository::class)]
#[CoversClass(AcquisitionRepository::class)]
#[CoversClass(LiquidationRepository::class)]
#[UsesClass(Account::class)]
#[UsesClass(AccountRepository::class)]
#[UsesClass(AccountPersistence::class)]
#[UsesClass(CashDividendAmountException::class)]
#[UsesClass(CurrencyPersistence::class)]
#[UsesClass(CurrencyRepository::class)]
#[UsesClass(Exchange::class)]
#[UsesClass(ExchangePersistence::class)]
#[UsesClass(ExchangeRepository::class)]
#[UsesClass(CashDividendAmountVO::class)]
#[UsesClass(CashDividendCollection::class)]
#[UsesClass(Currency::class)]
#[UsesClass(EntityPersistence::class)]
#[UsesClass(MoneyVO::class)]
#[UsesClass(Number::class)]
#[UsesClass(NumberOperation::class)]
#[UsesClass(CashDividend::class)]
#[UsesClass(CashDividendMoneyVO::class)]
#[UsesClass(CashDividendPerShareVO::class)]
#[UsesClass(Movement::class)]
#[UsesClass(Acquisition::class)]
#[UsesClass(AcquisitionCollection::class)]
#[UsesClass(FiFoCriteria::class)]
#[UsesClass(Liquidation::class)]
#[UsesClass(TransactionAbstract::class)]
#[UsesClass(TransactionAmountActionableVO::class)]
#[UsesClass(TransactionExpenseVO::class)]
#[UsesClass(Stock::class)]
#[UsesClass(TransactionAmountVO::class)]
#[UsesClass(CashDividendPersistence::class)]
#[UsesClass(StockRepository::class)]
#[UsesClass(StockPersistence::class)]
#[UsesClass(MovementPersistence::class)]
#[UsesClass(AcquisitionPersistence::class)]
#[UsesClass(LiquidationPersistence::class)]
#[UsesClass(MovementCollection::class)]
class CashDividendRepositoryDoctrineTest extends IntegrationTestCase
{
    private CashDividendPersistence $cashDividentPersistence;
    private AcquisitionPersistence $acquisitionPersistence;
    private LiquidationPersistence $liquidationPersistence;
    private Account $account;
    private Stock $stock;

    protected function resetEntityManager(): void
    {
        parent::resetEntityManager();
        $this->cashDividentPersistence = new CashDividendPersistence(self::$registry);
        $this->acquisitionPersistence = new AcquisitionPersistence(self::$registry);
        $this->liquidationPersistence = new LiquidationPersistence(self::$registry);
        $repoAccount = new AccountRepository(self::$registry);
        $this->account = $repoAccount->findByIdentifier('test@example.com');
        $repoStock = new StockRepository(self::$registry);
        $this->stock = $repoStock->findById('CABK');
    }

    public function testFindByIdOrThrowException(): void
    {
        $cashDividend = $this->createCashDividend(new \DateTime('yesterday', new \DateTimeZone('UTC')));

        $this->assertSame(
            $cashDividend,
            $this->cashDividentPersistence->getRepository()->findByIdOrThrowException($cashDividend->getId())
        );
    }

    public function testDividendPerSharePersistsAndReloadsWithTenDecimalPlaces(): void
    {
        $cashDividend = $this->createCashDividend(
            new \DateTime('yesterday', new \DateTimeZone('UTC')),
            '0.1234567891'
        );
        $cashDividendId = $cashDividend->getId();
        parent::detachEntity($cashDividendId);

        $reloaded = $this->cashDividentPersistence->getRepository()->findById($cashDividendId);

        $this->assertInstanceOf(CashDividend::class, $reloaded);
        $this->assertSame('0.1234567891', $reloaded->getDividendPerShare()->getValue());
    }

    public function testFindByIdOrThrowExceptionThrowsForMissingDividend(): void
    {
        $this->expectException(EntityNotFoundException::class);
        $this->cashDividentPersistence->getRepository()->findByIdOrThrowException(Uuid::v4());
    }

    public function testAssertNoCashDividendOnDateTime(): void
    {
        $date = new \DateTime('yesterday', new \DateTimeZone('UTC'));
        $repository = $this->cashDividentPersistence->getRepository();

        $this->assertTrue($repository->assertNoCashDividendOnDateTime($this->account, $this->stock, $date));
        $this->createCashDividend($date);
        $this->assertFalse($repository->assertNoCashDividendOnDateTime($this->account, $this->stock, $date));
        $differentTime = clone $date;
        $differentTime->modify('+1 second');
        $this->assertTrue($repository->assertNoCashDividendOnDateTime($this->account, $this->stock, $differentTime));
    }

    public function testFindByAccountStockAtOrAfterReturnsMatchingDividendsInDateOrder(): void
    {
        $firstDate = new \DateTime('yesterday', new \DateTimeZone('UTC'));
        $secondDate = clone $firstDate;
        $secondDate->modify('+1 hour');
        $this->createCashDividend($secondDate);
        $this->createCashDividend($firstDate);

        $dividends = $this->cashDividentPersistence->getRepository()->findByAccountStockAtOrAfter(
            $this->account,
            $this->stock,
            $firstDate
        );

        $this->assertCount(2, $dividends);
        $this->assertSame($firstDate->format('Y-m-d H:i:s'), $dividends->first()->getDateTimeUtc()->format('Y-m-d H:i:s'));
    }

    public function testFindByAccountReturnsAllAccountDividendsInReverseDateOrder(): void
    {
        $date = new \DateTime('yesterday', new \DateTimeZone('UTC'));
        $laterDate = clone $date;
        $laterDate->modify('+1 hour');
        $this->createCashDividend($date);
        $this->createCashDividend($laterDate);

        $dividends = $this->cashDividentPersistence->getRepository()->findByAccount($this->account);

        $this->assertCount(2, $dividends);
        $this->assertSame($date->format('Y-m-d H:i:s'), $dividends->first()->getDateTimeUtc()->format('Y-m-d H:i:s'));
    }

    public function testFindByAccountStockReturnsAllMatchingDividendsInReverseDateOrder(): void
    {
        $firstDate = new \DateTime('yesterday', new \DateTimeZone('UTC'));
        $secondDate = clone $firstDate;
        $secondDate->modify('+1 hour');
        $this->createCashDividend($firstDate);
        $this->createCashDividend($secondDate);

        $dividends = $this->cashDividentPersistence->getRepository()->findByAccountStock($this->account, $this->stock);

        $this->assertCount(2, $dividends);
        $this->assertSame($secondDate->format('Y-m-d H:i:s'), $dividends->first()->getDateTimeUtc()->format('Y-m-d H:i:s'));
    }

    public function testfindById(): void
    {
        $cashDividend = new CashDividend(
            $this->cashDividentPersistence,
            $this->acquisitionPersistence,
            $this->liquidationPersistence,
            $this->stock,
            $this->account,
            new \DateTime('yesterday', new \DateTimeZone('UTC')),
            new CashDividendPerShareVO(new Number('145'), $this->account->getCurrency()),
            new CashDividendMoneyVO(new Number('3'), $this->account->getCurrency())
        );
        $cashDividendId = $cashDividend->getId();
        parent::detachEntity($cashDividendId);
        $cashDividend = $this->cashDividentPersistence->getRepository()->findById($cashDividendId);
        $this->assertInstanceOf(CashDividend::class, $cashDividend);
        $this->assertEquals($cashDividendId, $cashDividend->getId());
    }

    private function createCashDividend(\DateTime $date, string $dividendPerShare = '145'): CashDividend
    {
        return new CashDividend(
            $this->cashDividentPersistence,
            $this->acquisitionPersistence,
            $this->liquidationPersistence,
            $this->stock,
            $this->account,
            $date,
            new CashDividendPerShareVO(new Number($dividendPerShare), $this->account->getCurrency()),
            new CashDividendMoneyVO(new Number('3'), $this->account->getCurrency())
        );
    }
}

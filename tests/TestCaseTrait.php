<?php

declare(strict_types=1);

namespace Tests;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\StringInput;

trait TestCaseTrait
{
    protected static ManagerRegistry $registry;
    protected static bool $fixturesInitialized = false;

    public static function _setUpBeforeClass(): void
    {
        static::bootKernel(['debug' => false]);
        static::$registry = static::getContainer()->get('doctrine');

        if (!static::$fixturesInitialized) {
            static::loadFixtures();
            static::$fixturesInitialized = true;
        }
    }

    public function _setUp(): void
    {
        static::bootKernel(['debug' => false]);
        static::$registry = static::getContainer()->get('doctrine');
        static::loadFixtures();
        $this->resetEntityManager();
    }

    private static function runConsoleCommand(string $command): void
    {
        $kernel = static::$kernel;
        if ($kernel === null) {
            throw new \LogicException('The test kernel must be booted before running a console command.');
        }

        $application = new Application($kernel);
        $application->setAutoExit(false);
        $application->run(new StringInput(sprintf('%s --quiet --env=test', $command)));
    }

    private static function loadFixtures(): void
    {
        static::runConsoleCommand('doctrine:fixtures:load');
    }

    protected function resetEntityManager(): void
    {
        static::$registry->resetManager();
    }

    protected function detachEntity(object $entity): void
    {
        static::$registry->getManager()->detach($entity);
    }
}

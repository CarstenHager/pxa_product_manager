<?php

declare(strict_types=1);

namespace Pixelant\PxaProductManager\Hook\ProcessDatamap;

use Pixelant\PxaProductManager\Domain\Repository\AttributeRepository;
use Pixelant\PxaProductManager\Domain\Repository\OptionRepository;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Leert den TCA-Cache, sobald Attribute oder deren Optionen geändert,
 * angelegt, gelöscht, verschoben oder wiederhergestellt wurden.
 *
 * Die TCA-Typen der Attributwerte (inkl. der Auswahl-Optionen) werden beim
 * Aufbau des TCA erzeugt, siehe
 * {@see \Pixelant\PxaProductManager\EventListener\AttributeTcaListener}.
 * TCA und TCA-Schema liegen beide im Cache "core"; es genügt daher, diesen
 * Cache zu leeren – erst nachdem alle Datensätze geschrieben sind.
 */
class AttributeSaveProcessDatamap
{
    private const TABLES = [
        AttributeRepository::TABLE_NAME,
        OptionRepository::TABLE_NAME,
    ];

    // phpcs:ignore
    public function processDatamap_afterAllOperations(DataHandler $dataHandler): void
    {
        $this->flushIfAffected(array_keys($dataHandler->datamap));
    }

    // phpcs:ignore
    public function processCmdmap_afterFinish(DataHandler $dataHandler): void
    {
        $this->flushIfAffected(array_keys($dataHandler->cmdmap));
    }

    /**
     * @param list<string|int> $tables
     */
    private function flushIfAffected(array $tables): void
    {
        if (array_intersect(self::TABLES, $tables) === []) {
            return;
        }
        GeneralUtility::makeInstance(CacheManager::class)->getCache('core')->flush();
    }
}

<?php

declare(strict_types=1);

namespace Pixelant\PxaProductManager\EventListener;

use Doctrine\DBAL\Exception as DbalException;
use Pixelant\PxaProductManager\Attributes\ConfigurationProvider\ConfigurationProviderFactory;
use Pixelant\PxaProductManager\Domain\Repository\AttributeRepository;
use Pixelant\PxaProductManager\Domain\Repository\AttributeValueRepository;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\BeforeTcaOverridesEvent;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Legt für jedes Attribut einen eigenen TCA-Typ der Attributwert-Tabelle an.
 *
 * Läuft beim Aufbau des TCA (nicht pro Request). Dadurch landen die Typen im
 * TCA-Cache und im TCA-Schema, das der DataHandler in TYPO3 v14 zum Speichern
 * verwendet. Weil das Ereignis vor Migration und Preparation des Cores
 * ausgelöst wird, werden auch die Dateifelder (type=file) korrekt aufbereitet.
 *
 * Ändern sich Attribute oder Optionen, leert
 * {@see \Pixelant\PxaProductManager\Hook\ProcessDatamap\AttributeSaveProcessDatamap}
 * den TCA-Cache, damit die Typen beim nächsten Request neu erzeugt werden.
 */
#[AsEventListener(identifier: 'pxa-product-manager/attribute-tca-types')]
final readonly class AttributeTcaListener
{
    public function __construct(private ConnectionPool $connectionPool) {}

    public function __invoke(BeforeTcaOverridesEvent $event): void
    {
        $tca = $event->getTca();
        $table = AttributeValueRepository::TABLE_NAME;
        if (!isset($tca[$table])) {
            return;
        }

        try {
            $attributes = $this->findAttributes();
        } catch (DbalException) {
            // Keine Datenbank bzw. Tabelle noch nicht angelegt (Installation,
            // Install-Tool, Cache-Warmup ohne DB): nur den Basistyp verwenden.
            return;
        }

        $tca[$table]['types'] = ['0' => ['showitem' => 'value']];
        foreach ($attributes as $attribute) {
            $tca[$table]['types'][(string)$attribute['uid']] = [
                'showitem' => 'value',
                'columnsOverrides' => [
                    'value' => $this->buildValueConfiguration($attribute),
                ],
            ];
        }

        $event->setTca($tca);
    }

    /**
     * Während des TCA-Aufbaus ist $GLOBALS['TCA'] noch nicht gesetzt. Die
     * Restriktionen des QueryBuilders (die das TCA lesen) greifen hier also
     * nicht; gelöschte Datensätze werden deshalb explizit ausgeschlossen.
     *
     * @return list<array<string, mixed>>
     */
    private function findAttributes(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(AttributeRepository::TABLE_NAME);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder
            ->select('*')
            ->from(AttributeRepository::TABLE_NAME)
            ->where($queryBuilder->expr()->eq('deleted', 0))
            ->executeQuery()
            ->fetchAllAssociative();
    }

    private function buildValueConfiguration(array $attribute): array
    {
        try {
            $configuration = ConfigurationProviderFactory::create((int)$attribute['uid'], $attribute)->get();
        } catch (\UnexpectedValueException) {
            // Attributtyp aus einer älteren Version, den diese Version nicht
            // mehr kennt: als einfaches Textfeld bearbeitbar lassen.
            $configuration = ['config' => ['type' => 'input']];
        }

        // Die FormEngine erwartet für jede überschriebene Spalte ein Label.
        $configuration['label'] ??= (string)($attribute['name'] ?? 'Value');
        $configuration['config'] ??= ['type' => 'input'];

        return $configuration;
    }
}

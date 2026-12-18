<?php

declare(strict_types=1);

namespace App\Tests\Compat;

use App\ApiPlatform\HideMissingModulePropertiesFactory;
use App\Kernel;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ControleOnline\Entity\Document;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * api-ia keeps only part of the ControleOnline modules (api-community#562).
 * These checks lock the compatibility layer: the core services of the kept
 * modules stay wired and only commerce features of absent modules are pruned.
 */
final class MissingModulesWiringTest extends TestCase
{
    private static ?Kernel $kernel = null;

    public static function setUpBeforeClass(): void
    {
        self::$kernel = new Kernel('test', false);
        self::$kernel->boot();
    }

    public static function tearDownAfterClass(): void
    {
        self::$kernel?->shutdown();
        self::$kernel = null;
    }

    public function testCoreServicesOfKeptModulesStayWired(): void
    {
        // Private services are inlined in the compiled container, so the check
        // is made against the pruned list instead of Container::has().
        $pruned = self::$kernel->getContainer()->getParameter('app.pruned_services');

        foreach ([
            'ControleOnline\Service\ConfigService',
            'ControleOnline\Service\McpServerService',
            'ControleOnline\Service\Server\WebsocketServer',
            'ControleOnline\Service\IntegrationService',
            'ControleOnline\State\HydratedReadProvider',
            'ControleOnline\Command\TenantConsumeCommand',
        ] as $serviceId) {
            self::assertNotContains($serviceId, $pruned, $serviceId . ' must stay wired in api-ia');
        }
    }

    public function testOnlyServicesOfAbsentModulesArePruned(): void
    {
        $pruned = self::$kernel->getContainer()->getParameter('app.pruned_services');

        self::assertIsArray($pruned);
        foreach ($pruned as $serviceId) {
            self::assertDoesNotMatchRegularExpression(
                '/Tenant|Mcp(Server|Chat)|Websocket|ConfigService|Security|Login|OAuth\\\\Default/',
                $serviceId,
                'core service pruned: ' . $serviceId,
            );
        }
        self::assertContains('ControleOnline\Service\iFoodService', $pruned);
    }

    public function testDoctrineDropsAssociationsToAbsentEntities(): void
    {
        $manager = self::$kernel->getContainer()->get('doctrine')->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $manager);

        $metadata = $manager->getClassMetadata(Document::class);

        self::assertFalse($metadata->hasAssociation('vehicle'), 'logistic DeliveryCourierVehicle is absent');
        self::assertTrue($metadata->hasAssociation('people'));
    }

    public function testApiHidesPropertiesTypedWithAbsentEntities(): void
    {
        $decorated = $this->createStub(PropertyMetadataFactoryInterface::class);
        $decorated->method('create')->willReturn((new ApiProperty())->withReadable(true)->withWritable(true));
        $factory = new HideMissingModulePropertiesFactory($decorated);

        $vehicle = $factory->create(Document::class, 'vehicle');
        self::assertFalse($vehicle->isReadable());
        self::assertFalse($vehicle->isWritable());

        $people = $factory->create(Document::class, 'people');
        self::assertTrue($people->isReadable());
    }
}

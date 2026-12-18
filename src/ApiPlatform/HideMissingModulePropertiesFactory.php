<?php

namespace App\ApiPlatform;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;

/**
 * api-ia installs only part of the ControleOnline modules. Some entities of
 * the installed modules expose properties typed with entities of absent
 * modules (e.g. people Document::$vehicle -> logistic DeliveryCourierVehicle).
 * Those properties are hidden from the API (not readable, not writable), the
 * same way PruneMissingAssociationsListener hides them from Doctrine.
 */
#[AsDecorator(decorates: 'api_platform.metadata.property.metadata_factory', priority: -1000)]
final class HideMissingModulePropertiesFactory implements PropertyMetadataFactoryInterface
{
    public function __construct(
        #[AutowireDecorated]
        private readonly PropertyMetadataFactoryInterface $decorated,
    ) {
    }

    public function create(string $resourceClass, string $property, array $options = []): ApiProperty
    {
        $metadata = $this->decorated->create($resourceClass, $property, $options);

        if (!$this->isTypedWithMissingClass($resourceClass, $property)
            && !$this->inferredTypeHasMissingClass($metadata)) {
            return $metadata;
        }

        return $metadata
            ->withReadable(false)
            ->withWritable(false)
            ->withReadableLink(false)
            ->withWritableLink(false)
            ->withNativeType(null);
    }

    /**
     * Covers types inferred by PropertyInfo from accessors/adders, e.g.
     * People::addProductPeople(ProductPeople) -> Collection<ProductPeople>.
     */
    private function inferredTypeHasMissingClass(ApiProperty $metadata): bool
    {
        $nativeType = $metadata->getNativeType();
        if ($nativeType === null) {
            return false;
        }

        preg_match_all('/[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)+/', (string) $nativeType, $matches);
        foreach ($matches[0] as $class) {
            if (!class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
                return true;
            }
        }

        return false;
    }

    private function isTypedWithMissingClass(string $resourceClass, string $property): bool
    {
        if (!class_exists($resourceClass) || !property_exists($resourceClass, $property)) {
            return false;
        }

        $type = (new \ReflectionProperty($resourceClass, $property))->getType();
        $named = match (true) {
            $type instanceof \ReflectionNamedType => [$type],
            $type instanceof \ReflectionUnionType, $type instanceof \ReflectionIntersectionType => $type->getTypes(),
            default => [],
        };

        foreach ($named as $item) {
            if ($item instanceof \ReflectionNamedType && !$item->isBuiltin()) {
                $class = $item->getName();
                if (!in_array($class, ['self', 'static', 'parent'], true)
                    && !class_exists($class) && !interface_exists($class) && !enum_exists($class)) {
                    return true;
                }
            }
        }

        return false;
    }
}

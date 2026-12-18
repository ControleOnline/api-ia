<?php

namespace App\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Argument\ArgumentInterface;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * api-ia installs only a subset of the ControleOnline modules (users, people,
 * multi-tenancy, integration, websocket-server, mcp, report, common).
 * Several of those packages still ship services that type-hint classes from
 * modules that are not installed here (orders, products, financial, ...).
 *
 * Instead of forking every package, this pass runs after autowiring and
 * before the container is validated:
 *  1. removes every service whose autowiring failed because a class does not exist;
 *  2. removes, in cascade, services that take a removed service as a direct
 *     required argument/property/factory;
 *  3. drops only the entry (not the owner) when the removed service appears
 *     inside a collection: argument arrays, tagged iterators, service
 *     locators and method calls (e.g. event listener registrations).
 *
 * Removed ids are exposed in the `app.pruned_services` parameter:
 *   bin/console debug:container --parameter=app.pruned_services
 */
final class PruneMissingModuleServicesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $pruned = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            if ($this->failsOnMissingClass($id, $definition)) {
                $pruned[$id] = true;
            }
        }

        do {
            foreach (array_keys($pruned) as $id) {
                if ($container->hasDefinition($id)) {
                    $container->removeDefinition($id);
                }
            }
            foreach ($container->getAliases() as $aliasId => $alias) {
                if (!$container->has((string) $alias)) {
                    $container->removeAlias($aliasId);
                    $pruned[$aliasId] = true;
                }
            }

            $changed = false;
            foreach ($container->getDefinitions() as $id => $definition) {
                if ($definition->isSynthetic() || $definition->isAbstract()) {
                    continue;
                }
                if ($this->isBroken($container, $definition)) {
                    $pruned[$id] = true;
                    $changed = true;
                }
            }
        } while ($changed);

        // The console command map stores service ids as plain strings.
        if ($container->hasDefinition('console.command_loader')) {
            $loader = $container->getDefinition('console.command_loader');
            $loader->replaceArgument(1, array_filter(
                $loader->getArgument(1),
                static fn (mixed $serviceId): bool => !is_string($serviceId) || $container->has($serviceId),
            ));
        }

        if ($container->hasParameter('console.command.ids')) {
            $container->setParameter('console.command.ids', array_values(array_filter(
                (array) $container->getParameter('console.command.ids'),
                static fn (mixed $serviceId): bool => !is_string($serviceId) || $container->has($serviceId),
            )));
        }

        $ids = array_keys($pruned);
        sort($ids);
        $container->setParameter('app.pruned_services', $ids);
    }

    private function failsOnMissingClass(string $id, Definition $definition): bool
    {
        if ($definition->isSynthetic() || $definition->isAbstract()) {
            return false;
        }
        if (str_starts_with($id, '.errored.')) {
            return true;
        }

        foreach ($definition->getErrors() as $error) {
            $error = (string) $error;
            if (str_contains($error, 'was not found') || str_contains($error, 'does not exist')) {
                return true;
            }
        }

        $class = $definition->getClass();

        return is_string($class)
            && !str_contains($class, '%')
            && $definition->getFactory() === null
            && !class_exists($class)
            && !interface_exists($class);
    }

    /**
     * Filters collections in place and reports whether a direct, required
     * dependency of the definition is gone.
     */
    private function isBroken(ContainerBuilder $container, Definition $definition): bool
    {
        $calls = $definition->getMethodCalls();
        $keptCalls = array_values(array_filter(
            $calls,
            fn (array $call): bool => !$this->isBrokenValue($container, $call[1] ?? []),
        ));
        if (count($keptCalls) !== count($calls)) {
            $definition->setMethodCalls($keptCalls);
        }

        foreach ($definition->getArguments() as $key => $argument) {
            if (is_array($argument)) {
                $definition->replaceArgument($key, $this->filterCollection($container, $argument));
            } elseif ($this->isBrokenValue($container, $argument)) {
                return true;
            }
        }

        foreach ($definition->getProperties() as $property) {
            if ($this->isBrokenValue($container, $property)) {
                return true;
            }
        }

        return $this->isBrokenValue($container, $definition->getFactory())
            || $this->isBrokenValue($container, $definition->getConfigurator());
    }

    private function filterCollection(ContainerBuilder $container, array $items): array
    {
        foreach ($items as $key => $item) {
            if (is_array($item)) {
                $items[$key] = $this->filterCollection($container, $item);
            } elseif ($this->isBrokenValue($container, $item)) {
                unset($items[$key]);
            }
        }

        return $items;
    }

    private function isBrokenValue(ContainerBuilder $container, mixed $value): bool
    {
        if ($value instanceof Reference) {
            // RUNTIME_EXCEPTION (0) and EXCEPTION (1) both fail when the target is gone.
            return $value->getInvalidBehavior() <= ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE
                && !$container->has((string) $value);
        }
        if ($value instanceof Definition) {
            return $this->isBroken($container, $value);
        }
        if ($value instanceof ServiceClosureArgument) {
            return $this->isBrokenValue($container, $value->getValues());
        }
        if ($value instanceof IteratorArgument || $value instanceof ServiceLocatorArgument) {
            $value->setValues($this->filterCollection($container, $value->getValues()));

            return false;
        }
        if ($value instanceof ArgumentInterface) {
            return $this->isBrokenValue($container, $value->getValues());
        }
        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->isBrokenValue($container, $item)) {
                    return true;
                }
            }
        }

        return false;
    }
}

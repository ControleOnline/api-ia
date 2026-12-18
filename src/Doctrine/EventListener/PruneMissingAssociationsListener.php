<?php

namespace App\Doctrine\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * api-ia installs only part of the ControleOnline modules. Entities of the
 * installed modules still map relations to entities of absent modules
 * (e.g. people Document#vehicle -> logistic DeliveryCourierVehicle,
 * tasks Task#order -> orders Order).
 *
 * Doctrine validates association targets right after this event, so the
 * associations whose target class is not installed are dropped here. The
 * database columns stay untouched; the ORM simply does not see them.
 */
#[AsDoctrineListener(event: Events::loadClassMetadata)]
final class PruneMissingAssociationsListener
{
    public function loadClassMetadata(LoadClassMetadataEventArgs $event): void
    {
        $metadata = $event->getClassMetadata();
        if (!$metadata instanceof ClassMetadata) {
            return;
        }

        foreach ($metadata->associationMappings as $field => $mapping) {
            $target = $mapping->targetEntity;
            if (!class_exists($target) && !interface_exists($target)) {
                unset($metadata->associationMappings[$field]);
                unset($metadata->reflFields[$field], $metadata->propertyAccessors[$field]);
            }
        }
    }
}

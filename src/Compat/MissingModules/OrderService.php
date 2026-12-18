<?php

namespace ControleOnline\Service;

/**
 * api-ia compatibility stub for controleonline/orders, which is NOT installed
 * in this fork.
 *
 * controleonline/common's HydratedReadProvider (the read provider of People
 * and other core resources) requires OrderService in its constructor but only
 * calls it when the loaded item is an Order, which cannot exist here.
 * Without this stub the provider is pruned and People reads break.
 *
 * Loaded through composer "classmap"; remove it if controleonline/orders is
 * ever required here (the real class would then collide).
 */
class OrderService
{
    public function prepareOrderDetailsRead(mixed ...$arguments): mixed
    {
        throw new \LogicException('OrderService is unavailable in api-ia: controleonline/orders is not installed.');
    }
}

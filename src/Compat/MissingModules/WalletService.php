<?php

namespace ControleOnline\Service;

/**
 * api-ia compatibility stub for controleonline/financial, which is NOT
 * installed in this fork.
 *
 * controleonline/common's ConfigService takes WalletService as a required
 * constructor argument, but only uses it inside the PDV payment-wallet setup
 * helpers (Caixa, Reserva, Infine Pay, Cielo). Without this stub the
 * container drops ConfigService and, in cascade, the MCP server, the
 * websocket server and the multi-tenancy commands.
 *
 * Any call fails loudly: wallets are out of scope for api-ia. Not final so
 * the vendored module tests can still double it.
 * Loaded through composer "classmap"; remove it if controleonline/financial
 * is ever required here (the real class would then collide).
 */
class WalletService
{
    public function discoverWallet(mixed ...$arguments): mixed
    {
        throw self::unavailable(__FUNCTION__);
    }

    public function discoverPaymentType(mixed ...$arguments): mixed
    {
        throw self::unavailable(__FUNCTION__);
    }

    public function discoverWalletPaymentType(mixed ...$arguments): mixed
    {
        throw self::unavailable(__FUNCTION__);
    }

    private static function unavailable(string $method): \LogicException
    {
        return new \LogicException(sprintf(
            'WalletService::%s() is unavailable in api-ia: controleonline/financial is not installed.',
            $method,
        ));
    }
}

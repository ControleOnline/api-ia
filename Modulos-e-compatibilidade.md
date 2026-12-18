# Módulos e compatibilidade

## Módulos instalados

`users`, `people`, `multi-tenancy`, `integration`, `websocket-server`, `mcp`, `report`, `common`, mais os SDKs `healthcheck-sdk` e `messages-sdk`.
O `tasks` entra como dependência do `mcp`.

Saíram: `orders`, `products`, `financial`, `accounting`, `logistic`, `contract`, `ead`, `queue`, `smoke-tests-playground`, `spc-sdk` e `whatsapp-sdk`.

## Por que existe uma camada de compatibilidade

Os módulos que ficaram ainda referenciam classes dos módulos que saíram. Exemplos:
- o `ConfigService` do `common` recebe o `WalletService` do `financial`;
- o `HydratedReadProvider` (leitura de People) recebe o `OrderService`;
- o `Document#vehicle` do `people` aponta para uma entidade do `logistic`;
- o `integration` tem iFood, Food99 e marketplace, que dependem de pedidos e produtos.

Em vez de alterar cada pacote, o api-ia tem quatro peças:

| Peça | Arquivo | O que faz |
| --- | --- | --- |
| Poda de serviços | `src/DependencyInjection/Compiler/PruneMissingModuleServicesPass.php` | Remove do container os serviços cujo autowiring falha por classe inexistente e, em cascata, os que dependem deles. Em listas (iterators, locators, chamadas de método) só a entrada sai. A lista fica no parâmetro `app.pruned_services`. |
| Stubs | `src/Compat/MissingModules/{WalletService,OrderService}.php` | Mantêm o `ConfigService` e o `HydratedReadProvider` funcionando. Qualquer chamada lança `LogicException`. São carregados pelo `classmap` do composer. Remova o stub se o módulo real voltar a ser instalado. |
| Doctrine | `src/Doctrine/EventListener/PruneMissingAssociationsListener.php` | Remove associações cujo alvo não está instalado. As colunas do banco não mudam. |
| API Platform | `src/ApiPlatform/HideMissingModulePropertiesFactory.php` | Esconde da API as propriedades tipadas com entidades ausentes. |

Ver o que foi podado:

```bash
php -r 'require "vendor/autoload.php"; (new Symfony\Component\Dotenv\Dotenv())->bootEnv(".env"); $k=new App\Kernel("dev",true); $k->boot(); print_r($k->getContainer()->getParameter("app.pruned_services"));'
```

Hoje só saem serviços de comércio (iFood, Food99, Asaas, Pix, notas de marketplace) e fábricas de transporte do Messenger sem extensão instalada.
O teste `tests/Compat/MissingModulesWiringTest.php` garante que o MCP, o websocket, o multi-tenancy e o `ConfigService` continuam ligados.

## Testes dos módulos

O `phpunit.xml.dist` roda os testes de `tests/` e os testes dos pacotes em `vendor/controleonline`. Ficam de fora (lista `<exclude>`) os testes de funções dos módulos ausentes. Eles continuam rodando na CI de cada módulo.

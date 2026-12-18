# Instalação

Mesmo processo da [api-community](https://github.com/ControleOnline/api-community/wiki/Instalacao): PHP 8.5, Composer 2 e MySQL (um banco por empresa via `controleonline/multi-tenancy`).

```bash
git clone --recurse-submodules https://github.com/ControleOnline/api-ia.git
cd api-ia
composer install
php bin/console about
```

## Ambientes

| Ambiente | Branch | Caminho | Situação |
| --- | --- | --- | --- |
| dev | dev | `/var/www/api-ia-dev` | o deploy (`.github/workflows/deploy.yml`) clona o repositório na primeira vez; precisa dos secrets `DEV_HOST`, `DEV_USER`, `DEV_PASS` no environment `dev`, do banco, do `.env.local` e do vhost (DevOps) |
| staging / master | staging / master | — | bloqueados no workflow até o DevOps criar alvos próprios do api-ia. O alvo master usaria os secrets de produção da org |

## Histórico

O repositório nasceu de um único commit com a árvore de `api-community@05310f5`, sem o histórico. O histórico da api-community tem um token antigo do Google no Postman (já removido da árvore em api-community#536), e o push protection do GitHub bloqueia esse histórico.
Para trazer mudanças da api-community, aplique os commits com cherry-pick ou faça `git merge --allow-unrelated-histories` numa branch de task.

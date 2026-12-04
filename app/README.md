# UnTraXX Data — operação local da V1

Para objetivo, funcionalidades e permissões, consulte o [README principal](../README.md). Este arquivo concentra os procedimentos operacionais. Os [documentos aprovados e relatórios](../docs/README.md) preservam as decisões e evidências de cada etapa.

## Requisitos

- PHP 8.3+ e Composer 2. Use `composer check-platform-reqs` para conferir os requisitos exatos do lock e das ferramentas de teste.
- Extensões usadas pelo stack: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `phar`, `session`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter` e `zip`; algumas já são integradas ao PHP.
- MySQL com InnoDB e `utf8mb4`, validado localmente com 8.4.11. Dois bancos separados: desenvolvimento e **untraxx_data_test**.
- `sqlite3`/`pdo_sqlite` não são usados pela configuração MySQL da V1. `fileinfo` é exigida por Flysystem/MIME e OpenSpout; `zip` é exigida por `openspout/openspout`, instalado via Filament. Ambas são necessárias para satisfazer o lock, mesmo sem funcionalidades de exportação expostas na V1.
- Não é necessário Node, worker, Redis ou cron para o painel. Os assets nativos são publicados pelo Composer; o CSS complementar está em `public/css/untraxx-panel.css`.

Versões resolvidas: [composer.lock](composer.lock). PHP 8.3.35, Laravel 13.36.0 e Filament 5.10.2 são as versões validadas localmente. Os scripts genéricos `composer setup`/`dev` do esqueleto Laravel não são o procedimento deste painel: siga os comandos explícitos abaixo, sem instalar Node ou migrar implicitamente uma base existente.

## Instalação em ambiente novo

Todos os comandos desta seção partem de `app/`, com PHP e Composer disponíveis no terminal.

1. Crie `untraxx_data` e `untraxx_data_test` em MySQL com `utf8mb4`. Use credenciais próprias, sem usuário `root` na aplicação; preferencialmente conceda ao usuário de testes acesso somente à base descartável.
2. Execute `composer install`, preservando o lock.
3. Execute `Copy-Item .env.example .env` no PowerShell (ou `cp .env.example .env` em shell compatível). **Não sobrescreva um .env existente.**
4. Configure `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT`, `DB_DATABASE=untraxx_data`, `DB_USERNAME` e `DB_PASSWORD`. A porta do exemplo é 3306; o ambiente portátil atual usa 3307.
5. Ajuste `APP_URL=http://127.0.0.1:8000`. Mantenha `APP_ENV=local`, `SESSION_DRIVER=file` e `CACHE_STORE=file`. `APP_DISPLAY_TIMEZONE` é opcional; padrão `America/Sao_Paulo`.
6. Gere a chave **somente na instalação nova**: `php artisan key:generate`. Não substitua a chave de ambiente já utilizado.
7. Execute `php artisan migrate --seed`. Não há dados históricos nem usuários nos seeds.
8. Execute `php artisan untraxx:create-admin`. Informe nome, e-mail e senha com no mínimo 12 caracteres; a senha não aparece no terminal. Não há registro público ou conta com senha fixa.
9. Execute `php artisan serve --host=127.0.0.1 --port=8000` e abra [o painel](http://127.0.0.1:8000/admin). `/` redireciona para `/admin`; encerrar esse terminal com Ctrl+C para o PHP.

Não regenere o Admin nem execute a instalação novamente em uma base já preparada. Leia o procedimento de atualização antes de migrar dados existentes.

## Ambiente portátil existente no Windows

A pasta `.runtime/` fica na raiz do projeto e é inteiramente ignorada. Ela contém ferramentas, configuração PHP, dados MySQL e backups privados; não faz parte de um clone Git. Não reinstale nem inicialize outro datadir para usar o ambiente já existente.

No PowerShell, a partir de `app/`:

```powershell
$phpLocal = (Resolve-Path '..\.runtime\php\php.exe').Path
$env:Path = (Split-Path $phpLocal) + ';' + $env:Path
& $phpLocal -v
& $phpLocal --ini
& $phpLocal '..\.runtime\composer.phar' check-platform-reqs
& $phpLocal artisan list
& $phpLocal artisan serve --host=127.0.0.1 --port=8000
```

O ajuste de PATH acima vale apenas para esse terminal e permite que subprocessos encontrem o mesmo PHP. `php.ini` fica junto ao executável; não copie DLLs para diretórios do Windows. Se houver bloqueio por Controle de Aplicativo, consulte o diagnóstico no [relatório de encerramento](../LOCAL_CLOSURE_REPORT.md) antes de qualquer mudança de ambiente.

MySQL deve estar em execução antes do Artisan. Para iniciar **somente se ainda não houver servidor usando esse datadir/porta**, abra outro terminal na raiz do projeto:

```powershell
$mysqlLocal = (Resolve-Path '.runtime\mysql-8.4.11-winx64').Path
& "$mysqlLocal\bin\mysqld.exe" --no-defaults "--basedir=$mysqlLocal" "--datadir=$mysqlLocal\data" --port=3307 --bind-address=127.0.0.1 --console
```

Preserve os demais parâmetros de uma configuração existente se forem diferentes. O datadir atual contém as bases persistidas. Nunca use `--initialize` nesse diretório.

Para encerrar: Ctrl+C no terminal do Artisan; depois, com uma conta MySQL que tenha permissão SHUTDOWN:

```powershell
& "$mysqlLocal\bin\mysqladmin.exe" --protocol=tcp --host=127.0.0.1 --port=3307 --user=root --password shutdown
```

A senha é solicitada interativamente. Não a coloque no comando, em scripts versionados ou no relatório. Não finalize MySQL à força. Não inicie uma segunda instância nem remova o mapeamento de unidade usado por processos existentes enquanto estiverem em execução.

## Testes seguros

A suíte recria tabelas **exclusivamente em untraxx_data_test**. Nenhum roteiro destrutivo deve usar a base de desenvolvimento.

1. Prepare `.env.testing` a partir do exemplo sem sobrescrever arquivo existente; configure `APP_ENV=testing`, uma `APP_KEY` válida e credenciais/porta MySQL da base descartável.
2. Confirme que `DB_DATABASE=untraxx_data_test`, `DB_CONNECTION=mysql` e `DB_URL` está vazio. Não deixe configuração Laravel em cache durante os testes.
3. Em `app/`, execute:

```powershell
php artisan test
php vendor/bin/pint --test
```

`phpunit.xml` força ambiente, conexão e nome da base. Antes de `RefreshDatabase` ou de migrations destrutivas, `Tests\Support\SafeTestDatabase` recusa ambiente diferente de testing, configuração em cache, conexão diferente de mysql, nome diferente de untraxx_data_test, URL alternativa ou divergência no resultado real de `SELECT DATABASE()`.

Para a execução direta sem cache de resultados:

```powershell
php vendor/phpunit/phpunit/phpunit --do-not-cache-result --no-logging
```

A suíte inclui cenários de falha/transação, três perfis, sessão inativa, último Administrador, vocabulários, criação contextual e migration de Tipos de fonte. Os resultados atuais e sua comparação com **63 testes / 872 asserções** estão no [relatório de encerramento](../LOCAL_CLOSURE_REPORT.md).

Não remova a proteção para contornar uma falha. Não use `migrate:fresh`, `db:wipe` ou `truncate` na base de trabalho. Para repetição manual com gravações fictícias, use ambiente separado e banco descartável, nunca registros históricos locais.

## Migrations, seeds e bases existentes

Os oito catálogos originais recebem 69 valores com IDs fixos. O seeder é idempotente e não sobrescreve nomes renomeados pelo Administrador. Tipos de fonte não recebe uma lista arbitrária.

Antes de atualizar uma base com dados:

1. Confirme ambiente e conexão, faça backup consistente e reserve uma janela sem gravações concorrentes.
2. Confira `php artisan migrate:status` e execute somente `php artisan migrate`; em implantação autorizada, use `--force`. Execute seeds estruturais apenas quando previstos para a versão.
3. A migration `2026_12_02_000001_create_source_types.php` acrescenta `source_types` e `sources.source_type_id` com FK `RESTRICT`. Preserva exatamente o texto legado `sources.source_type`, IDs, autoria, datas e referências.
4. NULL/vazios continuam sem tipo. Espaços, capitalização e Unicode equivalentes reutilizam o tipo; colisões que poderiam misturar significados interrompem o preflight. Não há mesclagem automática de sinônimos ou correção de grafia.
5. Confira contagens, tipos associados, referências e dados originais após migrar. Mantenha a coluna legada para conferência.
6. MySQL confirma DDL implicitamente: falha pode deixar as estruturas aditivas criadas. O backfill de dados é transacional e admite retomada. O rollback recusa descartar tipos ou escolhas posteriores; planeje reversão explícita ou restauração testada.

A migration já foi aplicada ao desenvolvimento local no incremento de vocabulários. Esta preparação de encerramento não exige reaplicá-la. Veja [as evidências anteriores de backup e preservação](../VOCABULARY_REPORT.md).

## Manutenção e limites operacionais

- IDs prefixados + ULID não são editáveis. FKs físicas usam `RESTRICT`; referências polimórficas dependem também de validação/travas na aplicação. Não exclua alvos por SQL direto.
- Arquivar mantém a história. Exclusão física por Administrador é excepcional; dependências e proveniência bloqueiam a operação com mensagem.
- Datas incompletas não são inventadas. Ano isolado de Fonte deve ser registrado em notas, deixando a data vazia. Ocorrência que atravessa a meia-noite precisa de data final posterior.
- Timestamps de auditoria são persistidos em UTC e apresentados no fuso configurado; DATE/TIME de programação preservam os valores informados.
- “Quem atravessa” é uma consulta de domínio derivada, sem aba administrativa. Outros nomes, status e papéis têm rótulos em português.
- Reset de senha exige correio configurado/testado antes de uso operacional; `MAIL_MAILER=log` não envia e-mails reais.
- Mantenha `.env`, `.env.testing`, credenciais Composer, datadir, backups e logs fora do Git e do diretório público.

## Próximos ambientes

Staging e produção não foram realizados. A HostGator Plano M requer autorização e verificação real de PHP/extensões, MySQL, SSH/Composer/Artisan, HTTPS, assets, permissões de `storage/` e `bootstrap/cache/`, document root exclusivamente em `public/`, `APP_DEBUG=false` e sessão/cookies adequados.

Teste restauração de backup em base isolada antes de carga oficial; depois execute o roteiro funcional nos três perfis em staging, incluindo proveniência, arquivamento e revogação de sessão. Código/migrations/seeds podem ser promovidos; dados fictícios não. A prontidão local não substitui esse aceite.
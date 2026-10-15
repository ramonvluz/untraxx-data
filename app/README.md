# UnTraXX Data — V1

Sistema administrativo interno de gestão de dados históricos e institucionais. Esta implementação segue o `UnTraXX_Data_System_Design_V1_Revisado.md` em `../docs/`, com o roteiro do handoff G2. Os cinco módulos centrais são **Agentes, Projetos, Ocorrências, Lugares e Fontes**. A base oficial começa sem registros históricos; o seeder inclui somente os oito vocabulários estruturais aprovados.

## Requisitos

- PHP 8.3 ou superior, com `curl`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql` e `zip` habilitados.
- Composer 2, MySQL com InnoDB e `utf8mb4` (validado localmente com MySQL 8.4.11).
- Acesso ao MySQL para criar dois bancos separados: aplicação e testes.
- Não é necessário Node, fila, Redis, cron ou serviço residente para o painel Filament desta V1. Os assets do Filament são publicados pelo Composer.

As versões resolvidas no desenvolvimento estão travadas em `composer.lock`: PHP 8.3.35, Laravel 13.36.0 e Filament 5.10.2 foram usados na validação local. Verifique os requisitos de PHP e extensões reais da hospedagem antes do staging.

## Instalação local

No diretório `app/`:

1. Crie um banco MySQL vazio `untraxx_data` e um usuário com acesso a ele. Crie **outro banco isolado** `untraxx_data_test` para os testes.
2. Execute `composer install`.
3. Copie `.env.example` para `.env` e configure `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`. Mantenha `.env` fora de Git.
4. Execute `php artisan key:generate` e `php artisan migrate --seed`.
5. Execute `php artisan untraxx:create-admin`. O comando solicita nome, e-mail e senha de no mínimo 12 caracteres; nenhuma conta com senha conhecida é criada por seed.
6. Execute `php artisan serve --host=127.0.0.1 --port=8000` e abra `http://127.0.0.1:8000/admin`.

`/` redireciona para o painel. Não há cadastro público. Os papéis fixos são **Admin** (inclusive usuários, vocabulários e exclusão física excepcional), **Editor** (curadoria) e **Viewer** (leitura). Inativar uma conta derruba seu acesso inclusive em sessões já abertas.

Nesta máquina, a validação usou binários locais em `../../.runtime/`, fora do repositório Git: PHP em `../../.runtime/php/php.exe`, Composer em `../../.runtime/composer.phar` e MySQL em `../../.runtime/mysql-8.4.11-winx64/`. O `.env` local já aponta para a porta MySQL `3307`. Esses processos temporários não são serviços instalados e precisam ser iniciados novamente após encerrados. Em outras máquinas, use as instalações normais de PHP/Composer/MySQL e ajuste o `.env`.

Para reabrir esta instalação local, em um PowerShell no diretório `app/`, inicie o MySQL em primeiro plano:

```powershell
$mysqlRoot = (Resolve-Path '..\..\.runtime\mysql-8.4.11-winx64').Path
& (Join-Path $mysqlRoot 'bin\mysqld.exe') --no-defaults "--basedir=$mysqlRoot" "--datadir=$mysqlRoot\data" --bind-address=127.0.0.1 --port=3307 --console
```

Em outro PowerShell no mesmo diretório, crie o Admin inicial se ainda não existir e inicie o painel:

```powershell
& '..\..\.runtime\php\php.exe' artisan untraxx:create-admin
& '..\..\.runtime\php\php.exe' artisan serve --host=127.0.0.1 --port=8000
```

Mantenha os dois processos abertos durante o uso. As senhas ficam apenas nos arquivos locais ignorados pelo Git; o comando de Admin recebe a senha sem exibi-la no terminal.

### Testes

Copie `.env.example` para `.env.testing` e configure nele `APP_ENV=testing`, `APP_KEY` e a conexão MySQL de testes. O `phpunit.xml` fixa `DB_DATABASE=untraxx_data_test`; confira que ela é diferente da base de trabalho. Então execute:

```sh
php artisan test
```

Os testes recriam as tabelas do banco de testes e usam apenas nomes e dados fictícios. Nunca aponte `.env.testing` para a base oficial. Para demonstrar uma reconstrução integral **somente em banco local descartável**, use `php artisan migrate:fresh --seed --force`; esse comando apaga todas as tabelas do banco selecionado.

### Roteiro de verificação humana

1. Entrar como Admin; criar um agente e um projeto fictícios.
2. Criar uma ocorrência do projeto, um lugar e uma participação usando o cadastro rápido de agente. Confirmar que o agente recém-criado foi selecionado.
3. Adicionar funções e linguagens separadamente, um link do tipo Acervo e uma fonte ligada ao registro.
4. Buscar o agente por nome e alias; abrir “Quem atravessa” e confirmar a derivação via participação → ocorrência → projeto.
5. Complementar um registro em preenchimento, marcá-lo como verificado, arquivar um projeto/agente/lugar e conferir que o histórico continua legível.
6. Conferir a navegação como Editor e Viewer e o bloqueio após inativação da conta.

Use dados fictícios e o banco local para esse roteiro. A verificação equivalente em staging depende de autorização específica.

## Uso e integridade

- Datas parciais não são inventadas. Se uma fonte tiver apenas ano conhecido, deixe `source_date` vazio e registre o ano em `notes`.
- Os IDs canônicos prefixados e ULIDs não são editáveis. Todas as FKs físicas usam `RESTRICT` em exclusão e atualização.
- Agentes, projetos, lugares e usuários podem ser inativados/arquivados conforme a entidade; a relação histórica continua consultável.
- “Quem atravessa” é uma consulta derivada, sem tabela ou flag própria.
- O vínculo polimórfico de fontes usa um morph map fechado. Criação e exclusão física do alvo usam a mesma trava de linha no MySQL. Não exclua esses registros com SQL direto.
- Hard delete é reservado a Admin e a registros criados por engano; referências, histórico e dependências impedem a operação até uma decisão explícita de curadoria. As ações auxiliares (aliases, links e pivots) são individuais.
- Os seeds estruturais possuem IDs literais estáveis, são idempotentes e não sobrescrevem renomeações feitas por Admin. Não importe a tabela do site nem dados históricos automaticamente.

## Manutenção e preparação para staging

- Evolua o schema somente por migrations versionadas. Em bases com dados, use `php artisan migrate --force` e rode os seeds estruturais de forma controlada; **nunca** `migrate:fresh` em staging ou produção.
- Configure `APP_DEBUG=false`, `APP_URL` com HTTPS, sessão/cookies adequados e document root apontando exclusivamente para `public/`. Guarde `.env` e backups fora do diretório público.
- Confirme na HostGator Plano M: versão de PHP, todas as extensões, MySQL/InnoDB/`utf8mb4`, acesso SSH, Composer/Artisan, permissões de `storage/` e `bootstrap/cache/`, publicação dos assets Filament, HTTPS e a capacidade de restaurar backup.
- Faça backup fora da hospedagem e teste restauração antes da primeira carga oficial e antes de migrations de risco. Frequência semanal é proposta inicial, a rever conforme o volume de curadoria.
- O reset de senha só deve ser habilitado operacionalmente quando o correio de saída for configurado e testado; no local, `MAIL_MAILER=log` não envia mensagens reais.

O staging e a produção são fases posteriores, sujeitas a autorização e validação próprias. Consulte `../IMPLEMENTATION_REPORT.md` para o estado das fases A–F e as evidências de teste.

# UnTraXX Data

Sistema administrativo interno para registrar, relacionar, consultar e manter dados históricos e institucionais da UnTraXX. A V1 foi implementada e validada **localmente**. Staging e produção ainda não foram executados.

## Stack e arquitetura

- PHP 8.3+, Laravel 13, Filament 5, Livewire 4 e MySQL/InnoDB com `utf8mb4`.
- Aplicação Laravel única com painel Filament em `/admin`, Eloquent e Policies/Gates.
- MySQL é a fonte oficial; migrations definem o schema e seeds carregam apenas vocabulários estruturais.
- Sem API pública, serviços residentes, Redis, filas ou sincronização automática com o site na V1.

As versões exatas de dependências PHP estão em [`app/composer.lock`](app/composer.lock). A validação local usou PHP 8.3.35, Laravel 13.36.0, Filament 5.10.2 e MySQL 8.4.11. A compatibilidade da hospedagem precisa ser confirmada antes do staging.

## Funcionalidades implementadas

- Cinco módulos principais: **Agentes, Projetos, Ocorrências, Lugares e Fontes**.
- Aliases, linguagens, vínculos institucionais, categorias, contribuições em projetos, participações, links externos e referências de fontes em contexto.
- Cadastros rápidos de Agente, Lugar e Fonte; busca global convencional; consulta derivada **“Quem atravessa”**.
- Curadoria em preenchimento/verificado, arquivamento onde previsto e histórico preservado.
- Acesso por três papéis fixos: Admin, Editor e Viewer; contas inativas perdem acesso inclusive em sessões já abertas.
- Exclusão física excepcional com confirmação, autorização, transação e bloqueios de integridade. FKs físicas usam `RESTRICT`; referências polimórficas seguem morph map fechado e trava de linha.

## Estrutura

| Caminho | Conteúdo |
|---|---|
| [`app/`](app/) | Aplicação Laravel/Filament, migrations, modelos, recursos, políticas, seeds e testes. |
| [`app/README.md`](app/README.md) | Operação, manutenção e roteiro de verificação funcional. |
| [`docs/`](docs/) | Pacote G2 aprovado, incluindo o System Design revisado e o handoff. |
| [`IMPLEMENTATION_REPORT.md`](IMPLEMENTATION_REPORT.md) | Resultado local das fases A–F, evidências e condições para staging. |

## Instalação local

Requer PHP 8.3+ com `curl`, `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql` e `zip`, Composer 2 e MySQL com InnoDB/`utf8mb4`. Crie dois bancos separados, por exemplo `untraxx_data` e `untraxx_data_test`, e conceda acesso ao usuário MySQL da aplicação. Não use uma base com dados oficiais para testes.

No diretório `app/`:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan untraxx:create-admin
php artisan serve --host=127.0.0.1 --port=8000
```

Antes de migrar, configure no `.env` a conexão `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`. O comando de Admin solicita nome, e-mail e senha; não há conta inicial com senha fixa nem registro público. Acesse `http://127.0.0.1:8000/admin`. Em PowerShell, copie o arquivo de ambiente com `Copy-Item .env.example .env` no lugar de `cp`.

### Testes

Copie `.env.example` para `.env.testing`, configure `APP_ENV=testing`, `APP_KEY` e a conexão MySQL de teste. `app/phpunit.xml` fixa `DB_DATABASE=untraxx_data_test`; confirme que esse banco é **isolado e descartável**, pois os testes recriam tabelas. Então execute em `app/`:

```sh
php artisan test
```

Na validação de implementação, **23 testes e 186 asserções passaram** no MySQL. Para detalhes de seeds idempotentes, reconstrução local, operação e roteiro humano, consulte o [README operacional](app/README.md). Use dados fictícios em desenvolvimento e testes.

## Limites da V1 e próximo ambiente

A V1 não inclui uploads ou gestão de mídias, Google Drive API, IA, busca semântica, API pública, importação automática de dados legados ou sincronização com o site. Fontes e Acervo usam referências/URLs externas. Não há dados históricos reais no seeder; ele insere apenas os oito vocabulários aprovados.

O staging na HostGator Plano M depende de autorização específica e validação real de PHP/extensões, MySQL, SSH/Composer/Artisan, `public/` como document root, HTTPS, assets, permissões, backup/restauração e smoke test. **Não houve deploy.** A especificação normativa é o [System Design V1 revisado](docs/UnTraXX_Data_System_Design_V1_Revisado.md).

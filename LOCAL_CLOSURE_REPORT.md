# UnTraXX Data — preparação para encerramento da V1 local

Data: 04/12/2026. Base: `main`, commit `c2f6d9d`. Este relatório registra verificações efetivamente executadas nesta etapa; os relatórios anteriores permanecem como evidências históricas.

## 1. Resultado e limites da etapa

A V1 está funcional no ambiente local e apta à revisão dos commits e ao encerramento formal desta etapa. A regressão completa repetiu **63 testes e 872 asserções aprovados**. Não há bloqueio funcional reproduzido nesta verificação.

Foram alterados somente documentos. Código, configurações persistentes, credenciais, schema e registros de desenvolvimento foram preservados. Não houve instalação, alteração de políticas do Windows, staging, deploy, commit, staging de arquivos ou push. O único contato Git autorizado com alteração de referências foi `git fetch origin`.

O aceite completo para staging/produção continua separado: exige autorização, compatibilidade real da hospedagem e restauração exercitada de backup. O resultado local não substitui os critérios do System Design.

## 2. Documentação atualizada

| Arquivo | Alteração desta etapa |
|---|---|
| `README.md` | Apresentação atual da V1, stack, funcionalidades, três perfis, nove vocabulários, limites e links operacionais. |
| `app/README.md` | Procedimento único de instalação/operação, MySQL, PHP portátil, testes protegidos, migrations e manutenção. |
| `docs/README.md` (novo) | Índice simples: referência aprovada, histórico, incrementos posteriores e operação atual. |
| `IMPLEMENTATION_REPORT.md` | Identificação do marco histórico de 15/10/2026 e link para o estado consolidado. |
| `REFINEMENT_REPORT.md` | Identificação do registro histórico, preservando evidências por incremento. |
| `VOCABULARY_REPORT.md` | Identificação do marco de 02/12/2026, preservando os resultados e a migração anteriormente executada. |
| `LOCAL_CLOSURE_REPORT.md` (novo) | Este diagnóstico, resultados finais e proposta de commits com manifesto de arquivos. |

Correções documentais: os 23 testes/186 asserções pertencem ao marco inicial; “Quem atravessa” permanece no domínio e não possui aba administrativa; papéis são apresentados como Administrador/Editor/Leitor; Status dos dados, Outros nomes e Contribuições no projeto refletem a interface atual. A instalação nova foi distinguida da atualização de uma base existente. Nenhum comando de reconstrução foi recomendado para a base de trabalho.

Os cinco documentos aprovados do pacote G2 não foram modificados, removidos ou movidos. A extensão posterior de Tipos de fonte, expressamente solicitada, é identificada no índice e no relatório de vocabulários, sem reescrever o System Design.

## 3. Diagnóstico PHP e Controle de Aplicativo

### Evidência da causa

O log `Microsoft-Windows-CodeIntegrity/Operational` contém eventos **3033 e 3077 em 02/12/2026** para:

- `php_sqlite3.dll`
- `php_zip.dll`
- `php_fileinfo.dll`

O evento identifica a política **VerifiedAndReputableDesktop**, GUID `{0283ac0f-fff1-49ae-ada1-8a933130cad6}`, e status `0xc0e90002`. Essa política corresponde ao Smart App Control ativado, conforme o [inventário oficial da Microsoft](https://learn.microsoft.com/en-us/windows/security/application-security/application-control/app-control-for-business/operations/inbox-appcontrol-policies). Os pares de eventos são evidência de bloqueio por integridade/assinatura, conforme a [documentação de eventos](https://learn.microsoft.com/en-us/windows/security/application-security/application-control/app-control-for-business/operations/event-id-explanations).

A leitura de `VerifiedAndReputablePolicyState` retornou 1. PHP e as três DLLs retornaram `NotSigned` em Authenticode; nenhum deles possui stream `Zone.Identifier`. O hash completo atual de fileinfo coincide com o hash completo registrado no evento de bloqueio:

```text
1BE7DBEC3AA8CEF2AC20F2E0B96FDA26468A782D0FE3EAB5F4EDE0E598FA241F
```

Assim, o bloqueio documentado foi de política, sem evidência de DLL ausente ou incompatibilidade de versão nessa ocorrência. Ausência de assinatura, isoladamente, não comprova que um arquivo seja malicioso nem autentica sua origem.

A consulta adicional `CiTool -lp -json` foi recusada por acesso (`0x80070005`); não se elevou o contexto administrativo para listar políticas. O evento, o GUID e a leitura do estado foram suficientes para identificar a política envolvida.

### Estado efetivamente observado agora

- PHP CLI **8.3.35 NTS, x64, Visual C++ 2019** iniciou com código 0, sem os avisos relatados.
- `php --ini` confirmou o arquivo junto ao executável: `.runtime/php/php.ini`; não há INIs adicionais.
- `extension_dir="ext"`; DLLs examinadas têm versão 8.3.35.
- `php -m` confirmou `sqlite3`, `pdo_sqlite`, `zip` e `fileinfo`, além das extensões MySQL e demais requisitos.
- O mesmo carregamento foi confirmado pelo PHP da unidade mapeada já existente `U:`, usada pelos processos locais; ela aponta para esta raiz de projeto. O mapeamento não foi criado, alterado ou removido.
- `finfo` identificou uma string como `text/plain`; `ZipArchive` pôde ser instanciado.
- `php artisan list --raw` terminou com código 0.
- `composer check-platform-reqs` terminou com código 0.
- A consulta final não encontrou bloqueios PHP/DLL 3077 nas três horas anteriores.

**Os avisos não foram reproduzidos nesta sessão.** Não há evidência suficiente para explicar por que a mesma DLL antes bloqueada é aceita agora; não se atribui a melhora a uma correção executada nesta etapa. O ambiente está funcional, mas isso não garante que uma decisão futura de reputação/política seja idêntica.

### Extensões necessárias e orientação

| Extensão | Necessidade nesta V1 |
|---|---|
| `fileinfo` | Requisito de `league/flysystem-local`, `league/mime-type-detection` e `openspout/openspout`. Necessária ao conjunto instalado. |
| `zip` | Requisito de `openspout/openspout`, dependência instalada via Filament. Deve permanecer habilitada para satisfazer o lock, mesmo sem exportação exposta na V1. |
| `sqlite3` / `pdo_sqlite` | Não exigidas pelo lock nem utilizadas pelas conexões MySQL da aplicação/testes. Dispensáveis para a V1, mas não foram desabilitadas. |
| `pdo_mysql` | Driver utilizado pela aplicação e pela suíte. |
| `intl` e demais extensões | Verificadas com sucesso; requisitos completos e comandos de conferência estão no README operacional. |

**Correção mais simples neste momento: nenhuma alteração de ambiente**, pois as extensões e a aplicação estão funcionando. Não reinstalar PHP, copiar DLLs avulsas, remover bloqueios de arquivo ou editar políticas para tentar resolver um aviso atualmente ausente.

Se o bloqueio retornar:

1. Repetir `php -v`, `php --ini`, `php -m` e `composer check-platform-reqs`, registrando o executável e o contexto usados.
2. Correlacionar novos eventos 3077/3033 com arquivo, hash e política; verificar a procedência e integridade da distribuição PHP por canais oficiais. Não misturar builds, arquiteturas ou versões de DLL.
3. Não desabilitar `fileinfo`/`zip` para esconder o problema. Não tratar `Unblock-File` como correção da política: os arquivos examinados já não têm marca de origem.
4. Apresentar a evidência e um plano específico antes de qualquer troca/instalação ou mudança de ambiente, solicitando aprovação. Smart App Control não oferece exceção individual de aplicativo, segundo a [FAQ oficial](https://support.microsoft.com/en-gb/windows/security/threat-malware-protection/smart-app-control-frequently-asked-questions); não recomendar contornar a proteção.

O [manual PHP para extensões Windows](https://www.php.net/manual/en/install.pecl.windows.php) orienta compatibilidade e diagnóstico de carregamento. Nenhuma ação corretiva de Windows foi executada.

## 4. Auditoria dos arquivos e Git

### Escopo e achados

Foram examinados os **131 arquivos pendentes originais**, todos os arquivos documentais acrescidos nesta etapa e as árvores/histórico dos três commits alcançáveis pelas referências. Houve varredura de conteúdo, credenciais literais e padrões de tokens/chaves, conferência de caminhos/tipos de arquivo, ignore rules e inspeção dos componentes críticos.

- Nenhum segredo real, chave privada, token de acesso ou dado institucional privado foi identificado no material destinado ao Git.
- Literais de senha encontrados são fixtures de teste fictícias. Outros alertas correspondiam ao cast `hashed`, traduções/validação e diretórios de recursos `Users`; não foram tratados como credenciais.
- Nenhum caminho pessoal absoluto foi encontrado na documentação/código destinado ao Git.
- Não há dumps, datadir, logs, caches, arquivos temporários, executáveis portáteis ou dependências vendorizadas entre os pendentes.
- `git ls-files` não inclui `.env`, `.env.testing` nem `.runtime`.
- `git check-ignore -v` confirmou proteção dos dois ambientes, executável PHP, arquivos de senha local, datadir, backup SQL, vendor, logs Laravel e cache de bootstrap.
- A regra raiz `/.runtime/` já existia e permanece suficiente para toda a pasta. Os ignores internos cobrem vendor/assets gerados/cache/logs; não foi necessário modificar `.gitignore`.
- Novos modelos, policy, migration, helpers/componentes Filament, traduções, testes, views de marca e Início e CSS próprio estão no manifesto proposto. Devem ser incluídos nos commits; os assets nativos ignorados são reproduzidos pelo Composer.
- `composer.json` e `composer.lock` não foram modificados e declaram o conjunto instalado. Os scripts genéricos de setup/dev do esqueleto Laravel não são o procedimento recomendado no README; nenhum deles foi executado.
- Nenhuma licença foi adicionada.

Esta é uma verificação dos arquivos/histórico disponíveis e dos padrões examinados; não representa garantia absoluta de detecção de qualquer segredo possível.

### Estado remoto atualizado

`git fetch origin` e a consulta do head remoto terminaram com sucesso:

| Referência | Commit |
|---|---|
| `main` / HEAD local | `c2f6d9db4bb09b3d52716d2cfd86741a67fde068` |
| `origin/main` e head remoto consultado | `978cf73edacd09be281635aa96a7293b05faf34a` |
| Commit inicial anterior | `b3a09fe308e0ab9fd3ff50fcbd2c90a41e9bc948` |

Relação: **1 commit local à frente, 0 atrás**. `c2f6d9d` é descendente direto de `978cf73` e acrescenta somente a regra raiz de exclusão de `.runtime`. Os refinamentos acumulados continuam no working tree, ainda não publicados.

Remoto: [ramonvluz/untraxx-data](https://github.com/ramonvluz/untraxx-data). Nenhum arquivo/código foi publicado nesta etapa. Não houve pull, merge, rebase, reset, commit ou push.

Estado final esperado e conferido ao fechar este relatório: **102 arquivos modificados e 32 novos, total 134**, sem staged, excluídos ou conflitos. O acréscimo em relação aos 131 iniciais é a identificação histórica em IMPLEMENTATION_REPORT, o índice docs/README e este relatório. Alterações adicionais desta etapa nos demais documentos já pendentes não aumentam a contagem.

## 5. Validação técnica final

| Verificação executada | Resultado real |
|---|---|
| PHP `-v`, `--ini`, `-m` e uso de fileinfo/ZipArchive | Funcionando; sem avisos de DLL reproduzidos. |
| `php artisan list --raw` | Código 0. |
| `composer check-platform-reqs` | Código 0; todos os requisitos instalados satisfeitos. |
| `composer validate --strict --no-check-publish` | Manifesto válido, mas código **1** por aviso de licença ausente. Não considerado aprovado em modo estrito. Não foi adicionada licença sem autorização. |
| Suíte PHPUnit completa | **63/63 testes, 872 asserções, 84,341 s**, código 0. Mesma contagem da referência anterior. |
| `php vendor/bin/pint --test` na aplicação inteira | Aprovado, código 0; sem aplicar formatação. |
| `git diff --check` | Código 0; sem erros. Avisos de conversão LF/CRLF permanecem identificados abaixo. |
| `php artisan migrate:status` | Quatro migrations aplicadas; nenhuma pendente. |
| `php artisan route:list --path=admin --json` | 53 rotas do painel listadas. |
| HTTP local | `/admin/login`: 200, campos de e-mail/senha e marca presentes; `/admin` levou ao login; CSS próprio: 200. |

PHPUnit foi executado diretamente, sem cache de resultados/log de PHPUnit, com ambiente testing, `DB_DATABASE=untraxx_data_test`, `DB_URL` vazio, cache/sessão em array e views compiladas no temporário. Não foi usado o banco de desenvolvimento para testes destrutivos.

`Tests\TestCase::createApplication` chama `SafeTestDatabase::assertSafe` antes de `RefreshDatabase` ou migrations destrutivas. Foram confirmadas as recusas previstas no código: ambiente/configuração em cache/conexão/nome/URL inadequados e divergência no banco realmente conectado. O teste de regressão de destino incorreto confirma recusa ao configurar `untraxx_data`, sem executar destruição.

Os cinco testes de SourceTypeMigrationTest passaram dentro da suíte: preservação de campos e referências, agrupamento sem perda semântica, colisão ambígua antes de DDL, falha simulada com reversão de todo o backfill e retomada, execução repetida e rollback protegido. As operações destrutivas desses testes foram restritas à base descartável.

Avisos Git de normalização de finais de linha ocorreram em `README.md`, `IMPLEMENTATION_REPORT.md`, na tradução filament-forms e no widget home-overview. Não houve erro de whitespace; não foi feita conversão em massa de arquivos.

Esta etapa verificou inicialização/rotas e HTTP do login. Não repetiu toda a inspeção visual desktop/mobile nem os fluxos manuais já concluídos; as evidências correspondentes estão nos relatórios históricos. Nenhum login com gravação funcional ou formulário de dados foi submetido.

## 6. Migrations e preservação dos dados

A migration aditiva de Tipos de fonte já estava aplicada em batch 2. Nesta etapa **não foi executada migration na base de desenvolvimento**, nem criado/alterado usuário ou registro.

Duas leituras de todas as tabelas, antes e depois da regressão, foram realizadas dentro de transação `READ ONLY`, encerrada com rollback. Somente hashes, metadados e contagens foram registrados fora do repositório.

| Impressão digital | Antes e depois, idênticos |
|---|---|
| Conteúdo de todas as tabelas | `3f6fea6bbdf03c7e250b16d03591fb0bad76d476ed0fa2f9ade162b43bfb7061` |
| Schema de todas as tabelas | `8dba65962cc8b730e9f50b84fde7c9b01d33f6f200f4725666fc654db38cc56d` |

Contagens deste início/fim: uma Fonte, três Tipos de fonte, três Usuários e quatro migrations. Zero tipos órfãos; FK de Fontes para Tipos de fonte com `RESTRICT` para exclusão e atualização. O catálogo atual contém mais tipos que no marco de 02/12; este relatório utiliza a fotografia atual como base e não reverte alterações anteriores do operador.

Todas as alterações de código existentes no início foram preservadas, verificadas por SHA-256 por arquivo; somente os sete documentos relacionados nesta etapa mudaram/foram acrescentados. A evidência temporária não inclui exportação de conteúdo de credenciais.

O backup documentado em VOCABULARY_REPORT permanece um marco anterior; sua restauração não foi exercitada por esta tarefa. Isso é pendência antes de staging/carga oficial, sem necessidade de alterar agora a base local.

## 7. Proposta de commits — não executada

Recomenda-se esta ordem, trabalhando com arquivos inteiros e sem incluir runtime, ambientes ou backups:

1. **`test: proteger a execução contra banco de dados incorreto`** — proteção de destino e seu teste. Independente dos refinamentos funcionais.
2. **`feat: consolidar os refinamentos e vocabulários da V1`** — demais componentes da aplicação e respectivos testes, incluindo segurança, navegação, traduções, identidade e migration aditiva. Recursos/formulários, classes compartilhadas e provider com referências a CSS/view têm dependências cruzadas; mantê-los juntos evita um commit intermediário incompleto sem exigir staging parcial de trechos.
3. **`docs: consolidar a operação e o encerramento local da V1`** — apresentação, operação, índice e relatórios.

O commit local já existente `c2f6d9d` deve ser preservado. Não é necessário reescrever o histórico remoto. Após aprovação futura, os commits devem ser revisados e a regressão mantida; publicação requer autorização própria.

Abaixo estão os arquivos exatos de cada grupo, relativos à raiz do repositório. Nenhum `git add` ou commit foi executado.

### Commit 1 — proteção dos testes (4 arquivos)

~~~text
app/phpunit.xml
app/tests/Feature/TestDatabaseGuardTest.php
app/tests/Support/SafeTestDatabase.php
app/tests/TestCase.php
~~~

### Commit 2 — aplicação e regressão (123 arquivos)

~~~text
app/app/Actions/UpdateSourceReferenceNote.php
app/app/Filament/Forms/AgentSelect.php
app/app/Filament/Forms/VocabularyFields.php
app/app/Filament/Pages/EditDomainRecord.php
app/app/Filament/Pages/EditVocabulary.php
app/app/Filament/RelationManagers/LinksRelationManager.php
app/app/Filament/RelationManagers/SourceReferencesRelationManager.php
app/app/Filament/Resources/Agents/AgentResource.php
app/app/Filament/Resources/Agents/Pages/CreateAgent.php
app/app/Filament/Resources/Agents/Pages/ListAgents.php
app/app/Filament/Resources/Agents/RelationManagers/AliasesRelationManager.php
app/app/Filament/Resources/Agents/RelationManagers/ContributionsHistoryRelationManager.php
app/app/Filament/Resources/Agents/RelationManagers/MembershipsRelationManager.php
app/app/Filament/Resources/Agents/RelationManagers/ParticipationsHistoryRelationManager.php
app/app/Filament/Resources/Agents/Schemas/AgentForm.php
app/app/Filament/Resources/Agents/Tables/AgentsTable.php
app/app/Filament/Resources/AgentTypes/AgentTypeResource.php
app/app/Filament/Resources/AgentTypes/Pages/CreateAgentType.php
app/app/Filament/Resources/AgentTypes/Pages/ListAgentTypes.php
app/app/Filament/Resources/AgentTypes/Schemas/AgentTypeForm.php
app/app/Filament/Resources/Categories/CategoryResource.php
app/app/Filament/Resources/Categories/Pages/CreateCategory.php
app/app/Filament/Resources/Categories/Pages/ListCategories.php
app/app/Filament/Resources/Categories/Schemas/CategoryForm.php
app/app/Filament/Resources/Languages/LanguageResource.php
app/app/Filament/Resources/Languages/Pages/CreateLanguage.php
app/app/Filament/Resources/Languages/Pages/ListLanguages.php
app/app/Filament/Resources/Languages/Schemas/LanguageForm.php
app/app/Filament/Resources/LinkTypes/LinkTypeResource.php
app/app/Filament/Resources/LinkTypes/Pages/CreateLinkType.php
app/app/Filament/Resources/LinkTypes/Pages/ListLinkTypes.php
app/app/Filament/Resources/LinkTypes/Schemas/LinkTypeForm.php
app/app/Filament/Resources/MembershipRoles/MembershipRoleResource.php
app/app/Filament/Resources/MembershipRoles/Pages/CreateMembershipRole.php
app/app/Filament/Resources/MembershipRoles/Pages/ListMembershipRoles.php
app/app/Filament/Resources/MembershipRoles/Schemas/MembershipRoleForm.php
app/app/Filament/Resources/OccurrenceFormats/OccurrenceFormatResource.php
app/app/Filament/Resources/OccurrenceFormats/Pages/CreateOccurrenceFormat.php
app/app/Filament/Resources/OccurrenceFormats/Pages/ListOccurrenceFormats.php
app/app/Filament/Resources/OccurrenceFormats/Schemas/OccurrenceFormatForm.php
app/app/Filament/Resources/Occurrences/OccurrenceResource.php
app/app/Filament/Resources/Occurrences/Pages/CreateOccurrence.php
app/app/Filament/Resources/Occurrences/Pages/ListOccurrences.php
app/app/Filament/Resources/Occurrences/RelationManagers/ParticipationsRelationManager.php
app/app/Filament/Resources/Occurrences/Schemas/OccurrenceForm.php
app/app/Filament/Resources/Occurrences/Tables/OccurrencesTable.php
app/app/Filament/Resources/Places/Pages/CreatePlace.php
app/app/Filament/Resources/Places/Pages/ListPlaces.php
app/app/Filament/Resources/Places/PlaceResource.php
app/app/Filament/Resources/Places/RelationManagers/OccurrencesRelationManager.php
app/app/Filament/Resources/Places/Schemas/PlaceForm.php
app/app/Filament/Resources/Places/Tables/PlacesTable.php
app/app/Filament/Resources/PlaceTypes/Pages/CreatePlaceType.php
app/app/Filament/Resources/PlaceTypes/Pages/ListPlaceTypes.php
app/app/Filament/Resources/PlaceTypes/PlaceTypeResource.php
app/app/Filament/Resources/PlaceTypes/Schemas/PlaceTypeForm.php
app/app/Filament/Resources/Projects/Pages/CreateProject.php
app/app/Filament/Resources/Projects/Pages/ListProjects.php
app/app/Filament/Resources/Projects/ProjectResource.php
app/app/Filament/Resources/Projects/RelationManagers/ContributionsRelationManager.php
app/app/Filament/Resources/Projects/RelationManagers/OccurrencesRelationManager.php
app/app/Filament/Resources/Projects/Schemas/ProjectForm.php
app/app/Filament/Resources/Projects/Tables/ProjectsTable.php
app/app/Filament/Resources/Roles/Pages/CreateRole.php
app/app/Filament/Resources/Roles/Pages/ListRoles.php
app/app/Filament/Resources/Roles/RoleResource.php
app/app/Filament/Resources/Roles/Schemas/RoleForm.php
app/app/Filament/Resources/Sources/Pages/CreateSource.php
app/app/Filament/Resources/Sources/Pages/ListSources.php
app/app/Filament/Resources/Sources/RelationManagers/ReferencesRelationManager.php
app/app/Filament/Resources/Sources/Schemas/SourceForm.php
app/app/Filament/Resources/Sources/SourceResource.php
app/app/Filament/Resources/Sources/Tables/SourcesTable.php
app/app/Filament/Resources/SourceTypes/Pages/CreateSourceType.php
app/app/Filament/Resources/SourceTypes/Pages/EditSourceType.php
app/app/Filament/Resources/SourceTypes/Pages/ListSourceTypes.php
app/app/Filament/Resources/SourceTypes/SourceTypeResource.php
app/app/Filament/Resources/Users/Pages/CreateUser.php
app/app/Filament/Resources/Users/Pages/EditUser.php
app/app/Filament/Resources/Users/Pages/ListUsers.php
app/app/Filament/Resources/Users/Schemas/UserForm.php
app/app/Filament/Resources/Users/Tables/UsersTable.php
app/app/Filament/Resources/Users/UserResource.php
app/app/Filament/Support/DeletionFeedback.php
app/app/Filament/Support/RecordPresentation.php
app/app/Filament/Widgets/HomeOverview.php
app/app/Http/Middleware/EnsureActiveUser.php
app/app/Models/AgentType.php
app/app/Models/Category.php
app/app/Models/Language.php
app/app/Models/LinkType.php
app/app/Models/MembershipRole.php
app/app/Models/OccurrenceFormat.php
app/app/Models/PlaceType.php
app/app/Models/Role.php
app/app/Models/Source.php
app/app/Models/SourceType.php
app/app/Models/User.php
app/app/Models/Vocabulary.php
app/app/Policies/SourceTypePolicy.php
app/app/Providers/AppServiceProvider.php
app/app/Providers/Filament/AdminPanelProvider.php
app/bootstrap/app.php
app/config/app.php
app/database/migrations/2026_12_02_000001_create_source_types.php
app/lang/pt_BR/validation.php
app/lang/vendor/filament-forms/pt_BR/components.php
app/lang/vendor/filament-panels/pt_BR/resources/pages/edit-record.php
app/lang/vendor/filament-panels/pt_BR/resources/pages/list-records.php
app/lang/vendor/filament-panels/pt_BR/resources/pages/view-record.php
app/lang/vendor/filament-schemas/pt_BR/components.php
app/public/css/untraxx-panel.css
app/resources/views/filament/brand.blade.php
app/resources/views/filament/widgets/home-overview.blade.php
app/tests/Feature/CompoundWritesTest.php
app/tests/Feature/FilamentFlowTest.php
app/tests/Feature/FinalValidationTest.php
app/tests/Feature/FunctionalRefinementTest.php
app/tests/Feature/PresentationRefinementTest.php
app/tests/Feature/RelationManagerTest.php
app/tests/Feature/SecurityRefinementTest.php
app/tests/Feature/SourceTypeMigrationTest.php
app/tests/Feature/VocabularyRefinementTest.php
~~~

### Commit 3 — documentação (7 arquivos)

~~~text
app/README.md
docs/README.md
IMPLEMENTATION_REPORT.md
LOCAL_CLOSURE_REPORT.md
README.md
REFINEMENT_REPORT.md
VOCABULARY_REPORT.md
~~~

## 8. Pendências e parecer

- Revisão e autorização dos commits/publicação: alterações continuam locais, preservadas e sem staging.
- Ausência deliberada de licença gera aviso em Composer strict. Definir uma licença depende do titular; não foi inferida uma autorização.
- Bloqueio PHP histórico identificado como Smart App Control, mas não reproduzido agora. Manter as proteções; qualquer mudança de ambiente deve ser apresentada e aprovada antes da execução.
- Restauração do backup em base isolada e validação real da HostGator permanecem pendentes.
- Inspeções móveis anteriores foram emuladas, sem aparelho físico; não há certificação integral de acessibilidade.
- Sem staging, produção ou deploy nesta etapa.

**Parecer:** documentação consolidada, aplicação local funcional, regressão aprovada e base preservada. O repositório está preparado para revisão dos commits e encerramento formal local. Iniciar staging exige as verificações e autorizações próprias descritas no README operacional; não equivale a autorização de deploy.
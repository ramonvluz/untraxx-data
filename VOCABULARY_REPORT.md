# UnTraXX Data — Auditoria e padronização dos vocabulários da V1

> Estado documental: Registro do incremento aprovado de vocabulários (02/12/2026). Para o estado consolidado e a regressão atual, consulte [LOCAL_CLOSURE_REPORT.md](LOCAL_CLOSURE_REPORT.md) e o [README operacional](app/README.md). As evidências abaixo permanecem vinculadas às respectivas datas.

Data: 02/12/2026. Base Git: c2f6d9d, com alterações anteriores do working tree preservadas.
Escopo: solicitação de padronização dos vocabulários, incluindo a extensão explícita de Tipos de fonte ao schema anterior.

## Resultado

Etapas 1–5 concluídas: inventário, solução relacional aditiva, criação contextual padronizada, validação funcional no navegador e regressão completa.

- Nove vocabulários mantidos pela Administração.
- Quinze pontos de seleção compartilham o mesmo comportamento nativo do Filament.
- Administrador cria e mantém vocabulários, inclusive em modais contextuais. Editor utiliza valores existentes; Leitor consulta o domínio.
- O tipo recém-criado é selecionado automaticamente, sem limpar os formulários pais.
- Fonte passou a utilizar tipo relacional, incluindo cadastro principal, cadastro rápido, busca de tipos, filtro, rótulos e navegação.
- Nenhuma dependência, serviço permanente, módulo de domínio adicional ou alteração visual foi introduzida.

## 1. Inventário

| Vocabulário / tabela / prefixo | Contextos examinados e padronizados | Administração / pesquisa / criação contextual |
|---|---|---|
| Tipos de agente / agent_types / ATP | Agente principal e Agente rápido nas participações/contribuições | Sim / sim / Administrador |
| Linguagens / languages / LNG | Agentes e participações; seleção múltipla | Sim / sim / Administrador |
| Categorias / categories / CAT | Projetos; seleção múltipla | Sim / sim / Administrador |
| Formatos de ocorrência / occurrence_formats / OFM | Ocorrência principal e ocorrência no contexto de Projeto | Sim / sim / Administrador |
| Tipos de lugar / place_types / PLT | Lugar principal e Lugar rápido no contexto de Ocorrência | Sim / sim / Administrador |
| Funções / roles / ROL | Participações múltiplas e contribuições no projeto | Sim / sim / Administrador |
| Tipos de vínculo institucional / membership_roles / MRO | Vínculos institucionais do Agente | Sim / sim / Administrador |
| Tipos de link / link_types / LTP | Links de Agentes, Projetos e Ocorrências | Sim / sim / Administrador |
| Tipos de fonte / source_types / STP | Fonte principal e Fonte rápida nas referências de proveniência | Sim / sim / Administrador |

Antes da mudança, os oito catálogos possuíam 69 valores, sem duplicidades normalizadas ou irregularidades de espaços/Unicode na base local. Existia uma Fonte cujo tipo livre era Cartaz.

Papéis de usuário, Status dos dados e tipos permitidos do morph map são listas fixas de regras de domínio; não viraram catálogos editáveis. Cidade, estado, país, títulos, aliases, créditos, referências e notas continuam campos legitimamente livres. Seletores de entidades canônicas não foram confundidos com vocabulários; os cadastros rápidos aprovados de Agente, Lugar e Fonte foram preservados.

## 2. Achados e correções

| Achado | Evidência / intervenção |
|---|---|
| Tipo de fonte era texto livre, sem gerenciamento central | Campo identificado nos dois formulários, na tabela, no filtro e nos rótulos; substituído por source_type_id e relacionamento type |
| Nenhum dos vocabulários dispunha de criação contextual consistente | Componentes Select existentes não configuravam createOption; agora quinze seletores usam o mesmo pequeno componente VocabularyFields |
| Campos equivalentes nem sempre eram pesquisáveis | Vínculo institucional e formato na ocorrência contextual não tinham searchable; todos os seletores de vocabulário passaram a pesquisar e carregar opções nativamente |
| Normalização de nomes ausente na aplicação | Formulários limitavam tamanho e verificavam UNIQUE; espaços internos não eram normalizados. Agora espaços Unicode são aparados/compactados e Unicode normalizado em NFC, na validação e no Model |
| Capitalização e duplicidades | A UNIQUE do MySQL já protegia comparações case-insensitive. Ela foi preservada e complementada pela normalização. Nomes não são automaticamente corrigidos por similaridade, sinônimo ou grafia presumida |
| Autorização contextual precisava acompanhar o catálogo | Botão oculto/não autorizado para não Admin e Gate obrigatório no callback do servidor. Editor seleciona tipos existentes, inclusive ao criar uma Fonte |
| Títulos automáticos capitalizavam preposições | Recurso nativo titleCaseModelLabel desabilitado nos nove catálogos para manter rótulos portugueses como Tipos de fonte |
| Exclusão de vocabulário utilizado | Proteção existente confirmada: DeleteVocabulary e FKs RESTRICT bloqueiam exclusão; valores não utilizados podem ser excluídos por Admin |
| Efeito de timestamp no backfill MySQL | Teste de preservação detectou atualização automática de updated_at. Corrigido passando explicitamente o timestamp original no UPDATE da nova FK |

As classes Vocabulary e VocabularyFields concentram somente a lógica repetida de nove catálogos: normalização/validação do nome e configuração nativa do seletor. Não foram criados repositories, serviços genéricos ou infraestrutura adicional.

## 3. Schema e estratégia de migração

Migration: app/database/migrations/2026_12_02_000001_create_source_types.php.

- source_types: id VARCHAR(30) PK, prefixo STP + ULID; name VARCHAR(160) UNIQUE. Sem status, arquivamento, timestamps ou novos campos.
- sources.source_type_id: VARCHAR(30), nullable, FK para source_types.id, ON DELETE RESTRICT e ON UPDATE RESTRICT.
- sources.source_type: mantido exatamente como texto legado, sem exposição para edição e protegido contra mass assignment.
- Source::type() e SourceType::sources() ligam o catálogo aos registros. Os IDs existentes das fontes e referências não mudam.
- Instalações novas começam com o catálogo de Tipos de fonte vazio. Nenhuma lista arbitrária foi acrescentada aos seeds; os oito seeds originais e seus 69 IDs fixos continuam iguais.
- Bases existentes geram tipos somente dos textos já existentes. O texto normalizado da primeira fonte por ID é o rótulo do grupo; diferenças apenas de espaços/capitalização reutilizam a FK.
- NULL, string vazia e somente espaços continuam sem tipo; os textos originais permanecem intactos.
- O preflight distingue valores por espaços, NFC e capitalização, e verifica a comparação da collation MySQL. Uma colisão entre valores ainda distintos, como Avó e Avô na collation atual, interrompe antes do DDL; não os mescla silenciosamente.
- O backfill abre transação e bloqueia as fontes, preserva textos, autoria, datas, notas, referências e IDs. Mudança concorrente que invalide o planejamento exige nova execução em janela de manutenção.
- MySQL faz commit de DDL. Falha no backfill pode deixar tabela/coluna aditivas criadas, mas seus inserts/updates de dados são revertidos. A migration admite retomada, e nova execução após sucesso não duplica tipos nem troca IDs.
- O down só remove a extensão quando isso não descartaria catálogos ou escolhas novos/renomeados. Após uso posterior, a reversão pode ser bloqueada e exige plano explícito/backup. Não há rollback destrutivo automático.

## 4. Resultados automatizados reais

| Verificação | Resultado |
|---|---|
| Sintaxe PHP dos componentes e migration iniciais | Sem erros |
| Testes específicos após corrigir a preservação de timestamps | 14 testes, 445 asserções, aprovados |
| Cenários aninhados/matriz ampliada | Incluídos e aprovados na suíte final |
| Regressão completa final | **63 testes, 872 asserções, todos aprovados; 81,732 s** |
| Pint --test nos arquivos PHP deste incremento | Aprovado |
| git diff --check | Sem erros; somente avisos de conversão LF/CRLF |
| Destino das operações destrutivas de teste | Exclusivamente untraxx_data_test, verificado pelo SafeTestDatabase antes de RefreshDatabase/migrate:fresh |

Foram adicionados 16 testes, distribuídos em SourceTypeMigrationTest e VocabularyRefinementTest. Fixtures existentes de filtros e Fonte rápida foram adaptadas para a relação.

Cobertura: todos os nove formulários administrativos; criação, edição, espaços, Unicode/capitalização, nomes vazios, seleção simples/múltipla e manutenção de escolhas anteriores; permissão de todos os catálogos e callback forjado; criação contextual nos relacionamentos; três níveis de formulário Fonte/tipo/referência; Agente/tipo/participação e Lugar/tipo/ocorrência; edição de Fonte; rejeição de tipo inexistente; proteção do legado; filtros e pesquisa após renomear tipo; FKs MySQL e exclusão segura de todos os nove vocabulários.

Migração testada com NULL, vazio, espaços, variantes, significados distintos, colisão ambígua, execução repetida, rollback seguro, bloqueio de reversão com catálogo novo e falha simulada no segundo UPDATE. A falha simulada reverteu todo o backfill; a retomada concluiu sem duplicidades.

Não foram declaradas aprovadas as falhas intermediárias: a atualização involuntária de updated_at foi reproduzida e corrigida antes da regressão final. A expectativa do teste de ID inválido foi alinhada à rejeição nativa de opção do Filament, que ocorre antes da regra exists.

## 5. Validação funcional no navegador

Servidor temporário na porta 8001, sessão/cookie próprios e contas/dados exclusivamente fictícios em untraxx_data_test:

1. Admin criou Tipo de fonte dentro de uma Fonte parcialmente preenchida; nome normalizado e seleção automática confirmados.
2. Título, referência e notas permaneceram no formulário e foram persistidos junto à Fonte.
3. Na edição de Fonte, duplicidade por espaços/capitalização mostrou mensagem clara; novo nome válido foi selecionado, preservando os outros campos, e a edição foi salva.
4. O filtro relacional retornou somente a Fonte do tipo escolhido.
5. O catálogo central mostrou os mesmos tipos reutilizáveis, sem duplicação.
6. Categoria foi criada dentro de Projeto, selecionada automaticamente no campo múltiplo e persistida com o projeto.
7. Editor não viu Administração nem criação de Tipo de fonte; conseguiu selecionar tipo existente e criar Fonte.
8. Leitor consultou Fontes com tipos; nenhuma ação Nova fonte/Editar/Administração foi disponibilizada.

A exclusão e os demais catálogos/contextos foram cobertos pelos testes automatizados; não se afirma execução manual de todas as combinações. O PHP temporário da porta 8001 foi encerrado antes da regressão completa.

Após a migração local, houve smoke somente de leitura na porta 8000: Fonte original preservada, data anterior inalterada e catálogo Tipos de fonte com apenas Cartaz.

Capturas locais de evidência foram guardadas fora do repositório; incluem duplicidade contextual e catálogo local. Nenhuma operação de escrita funcional do navegador utilizou a base de desenvolvimento.

## 6. Backup, aplicação local e preservação

Backup consistente com mysqldump --single-transaction, executado com credenciais locais sem imprimi-las:

- Arquivo: .runtime/backups/untraxx_data_before_vocabularies_20261202_230237.sql
- Tamanho: 46.242 bytes.
- SHA-256: fbc962a391cbfd6bb5b786de36060a776896f0a0dcc6a46c5256ece7cb7c8e56
- Comando finalizou com sucesso; estrutura de sources e marcador de conclusão do dump foram verificados. Restauração deste dump não foi exercitada.
- .runtime inteira, incluindo o backup, está ignorada pelo Git. O arquivo temporário com dados de conexão foi removido pelo utilitário.

Apenas a nova migration foi aplicada à base local depois da regressão, por execução Artisan com validação explícita de ambiente/conexão e backup. Nenhuma operação de drop, truncate, migrate:fresh ou correção manual foi executada nela.

Resultado local: um tipo Cartaz criado a partir do texto existente e uma Fonte associada. Zero órfãos; FK RESTRICT em atualização/exclusão confirmada no MySQL.

Foi comparada a projeção de **todas as colunas originais de todas as tabelas**, com suas contagens e IDs, antes e depois. A comparação ignora somente a nova linha esperada do registro de migrations, a nova tabela e a nova coluna derivada:

- Antes: ea32b51293deeca925cab412602256478aebcaf59b5c2ef1b6532a1d279bbb28
- Depois da migration e do smoke final: ea32b51293deeca925cab412602256478aebcaf59b5c2ef1b6532a1d279bbb28

Os hashes são idênticos: textos legados, autoria, credenciais, datas, notas, referências, histórico e demais campos originais foram preservados. As contagens originais permaneceram iguais. Nenhum registro de demonstração foi inserido na base de desenvolvimento.

## 7. Limites e pendências

- Nenhum bloqueio funcional conhecido na padronização.
- Correções de grafia, sinônimos e decisões semanticamente ambíguas continuam humanas. A aplicação não mescla catálogos por aproximação.
- Atualizações de outras instalações exigem backup, janela sem gravações, execução controlada da migration e conferência dos dados. Não utilizar migrate:fresh nessas bases.
- Uma reversão após novos tipos/escolhas pode exigir procedimento explícito, por proteção contra perda de dados.
- Não houve teste em aparelho físico, deploy, commit ou push. Staging/produção permanecem etapas posteriores.
- Nenhum outro projeto foi alterado. As modificações anteriores, inclusive o tema e a marca, permaneceram como estavam no início desta tarefa.

## 8. Roteiro curto de validação manual

No painel local, como Administrador:

1. Administração → Tipos de fonte: conferir Cartaz e a manutenção por Nome.
2. Abrir uma Fonte, preencher parcialmente título/referência/notas e usar Novo tipo de fonte. Conferir seleção automática e manutenção dos campos. Cancelar o formulário se não desejar cadastrar dados reais.
3. Repetir o teste em Categorias de Projeto e Linguagens/Funções; observar que múltiplas escolhas anteriores continuam selecionadas.
4. Tentar um nome existente com caixa/espaços diferentes e conferir a mensagem; não cadastrar sinônimos sem revisão.
5. Na listagem de Fontes, filtrar pelo tipo e pesquisar o nome dele.
6. Conferir Editor sem manutenção de catálogos e Leitor sem escrita. Para testes de gravação/exclusão, utilizar banco isolado, não os registros históricos da base local.

## 9. Arquivos deste incremento

A lista abaixo foi obtida por comparação SHA-256 com o início desta tarefa; não inclui mudanças de tarefas anteriores nem arquivos ignorados de runtime/backup.

- app/app/Filament/Forms/AgentSelect.php
- app/app/Filament/Forms/VocabularyFields.php
- app/app/Filament/RelationManagers/LinksRelationManager.php
- app/app/Filament/RelationManagers/SourceReferencesRelationManager.php
- app/app/Filament/Resources/Agents/RelationManagers/MembershipsRelationManager.php
- app/app/Filament/Resources/Agents/Schemas/AgentForm.php
- app/app/Filament/Resources/AgentTypes/AgentTypeResource.php
- app/app/Filament/Resources/AgentTypes/Schemas/AgentTypeForm.php
- app/app/Filament/Resources/Categories/CategoryResource.php
- app/app/Filament/Resources/Categories/Schemas/CategoryForm.php
- app/app/Filament/Resources/Languages/LanguageResource.php
- app/app/Filament/Resources/Languages/Schemas/LanguageForm.php
- app/app/Filament/Resources/LinkTypes/LinkTypeResource.php
- app/app/Filament/Resources/LinkTypes/Schemas/LinkTypeForm.php
- app/app/Filament/Resources/MembershipRoles/MembershipRoleResource.php
- app/app/Filament/Resources/MembershipRoles/Schemas/MembershipRoleForm.php
- app/app/Filament/Resources/OccurrenceFormats/OccurrenceFormatResource.php
- app/app/Filament/Resources/OccurrenceFormats/Schemas/OccurrenceFormatForm.php
- app/app/Filament/Resources/Occurrences/RelationManagers/ParticipationsRelationManager.php
- app/app/Filament/Resources/Occurrences/Schemas/OccurrenceForm.php
- app/app/Filament/Resources/Places/Schemas/PlaceForm.php
- app/app/Filament/Resources/PlaceTypes/PlaceTypeResource.php
- app/app/Filament/Resources/PlaceTypes/Schemas/PlaceTypeForm.php
- app/app/Filament/Resources/Projects/RelationManagers/ContributionsRelationManager.php
- app/app/Filament/Resources/Projects/RelationManagers/OccurrencesRelationManager.php
- app/app/Filament/Resources/Projects/Schemas/ProjectForm.php
- app/app/Filament/Resources/Roles/RoleResource.php
- app/app/Filament/Resources/Roles/Schemas/RoleForm.php
- app/app/Filament/Resources/Sources/Schemas/SourceForm.php
- app/app/Filament/Resources/Sources/Tables/SourcesTable.php
- app/app/Filament/Resources/SourceTypes/Pages/CreateSourceType.php
- app/app/Filament/Resources/SourceTypes/Pages/EditSourceType.php
- app/app/Filament/Resources/SourceTypes/Pages/ListSourceTypes.php
- app/app/Filament/Resources/SourceTypes/SourceTypeResource.php
- app/app/Filament/Support/RecordPresentation.php
- app/app/Models/AgentType.php
- app/app/Models/Category.php
- app/app/Models/Language.php
- app/app/Models/LinkType.php
- app/app/Models/MembershipRole.php
- app/app/Models/OccurrenceFormat.php
- app/app/Models/PlaceType.php
- app/app/Models/Role.php
- app/app/Models/Source.php
- app/app/Models/SourceType.php
- app/app/Models/Vocabulary.php
- app/app/Policies/SourceTypePolicy.php
- app/database/migrations/2026_12_02_000001_create_source_types.php
- app/README.md
- app/tests/Feature/PresentationRefinementTest.php
- app/tests/Feature/RelationManagerTest.php
- app/tests/Feature/SourceTypeMigrationTest.php
- app/tests/Feature/VocabularyRefinementTest.php
- README.md
- VOCABULARY_REPORT.md

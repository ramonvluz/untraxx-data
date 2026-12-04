# UnTraXX Data — Relatório de refinamento da V1

> Estado documental: Registro histórico dos refinamentos e das verificações de cada incremento. Para o estado consolidado e a regressão atual, consulte [LOCAL_CLOSURE_REPORT.md](LOCAL_CLOSURE_REPORT.md) e o [README operacional](app/README.md). As evidências abaixo permanecem vinculadas às respectivas datas.

Data: 16/10/2026.
Base: commit local c2f6d9d; implementação mantida no working tree para revisão.
Referências: System Design aprovado, auditoria Codex e auditoria independente ChatGPT de 16/10/2026.

## Resultado por fase

| Fase | Resultado final | Última regressão da fase |
|---|---|---|
| 1 — Segurança e integridade | Concluída | 29 testes, 221 asserções |
| 2 — Funcionalidade e navegação | Concluída | 38 testes, 267 asserções |
| 3 — UX, textos e Início | Concluída | 43 testes, 302 asserções |
| 4 — Identidade e responsividade | Concluída | 47 testes, 342 asserções; 23,767 s |

As contagens são de execuções reais da suíte completa em cada marco. As falhas intermediárias foram corrigidas antes de avançar. A primeira simulação de falha em funções deixou uma participação salva, comprovando a gravação parcial anterior.

## Fase 1

- Senha mínima de 12 caracteres na criação e na troca; edição sem senha mantém o hash existente.
- Invalidação da sessão antes da rejeição da conta inativa, com prioridade explícita do middleware e persistência no Livewire.
- Proteção antes de RefreshDatabase/migrate:fresh: ambiente testing, configuração sem cache, conexão MySQL sem URL alternativa, nome configurado e nome efetivamente conectado iguais a untraxx_data_test. PHPUnit força as variáveis críticas.
- Último administrador ativo protegido contra rebaixamento, inativação e exclusão, com transação e bloqueio das linhas de administradores.
- Transações nativas do painel habilitadas para formulários e ações compostas.

## Fase 2

- Notificações legíveis para bloqueios de exclusão em registros, vocabulários e relações históricas.
- Catálogo local de validação pt_BR; complementos das traduções de componentes usados.
- Comparação de horários quando ocorrência começa e termina na mesma data. Datas parciais continuam permitidas; virada de dia funciona com a data final posterior.
- Links históricos levam à visualização, inclusive para Leitor.
- Fontes e registros documentados possuem links diretos; relações históricas levam ao contexto de origem.
- Seletores e pesquisa global recebem contexto de identificação. Nomes iguais continuam permitidos. Nos casos ainda indistinguíveis, uma numeração de apresentação diferencia cadastros/fatos sem expor a PK ou criar colunas.
- Busca por outros nomes na tabela de agentes, no seletor contextual e na seleção de agentes documentados por fontes.
- Notas de referências editáveis nas duas direções sem recriar vínculo, autoria ou data.
- Troca de tipo de alvo limpa o ID anterior; existência do alvo é validada antes de salvar.
- Criação contextual de novos vínculos desabilitada em agente/projeto arquivado. Histórico existente e proveniência de registros arquivados continuam consultáveis/editáveis conforme o papel.

## Fase 3

- Status dos dados; Em preenchimento; Verificado; Outros nomes; Contribuições no projeto.
- Ações, títulos, modais, breadcrumbs e papéis padronizados em português. Administrador/Editor/Leitor são apenas rótulos; códigos persistidos admin/editor/viewer permanecem.
- Curadoria permanece como vocabulário legítimo de função/linguagem.
- Aba administrativa Quem atravessa removida; consulta derivada e testes de domínio preservados.
- Campos de usuário com intenção explícita de autocomplete e estado inicial vazio para senha. No navegador, e-mail e senha abriram vazios; nenhum valor de senha foi impresso.
- Filtros de categoria, formato, cidade, tipo de fonte e período, usando tabelas/campos existentes. Datas desconhecidas não são fabricadas.
- Início com atalhos específicos, contagens filtradas, lista navegável de registros em preenchimento e alterações recentes incluindo relações históricas.
- Corrigido o limite da lista recente para incluir cinco registros mesmo quando pertencem ao mesmo módulo.
- Folha CSS pequena, versionável e carregada diretamente pelo painel; sem build adicional. Grid e espaçamentos confirmados no DOM: 24 px em desktop, 20 px em mobile.
- Salvar alterações/Cancelar continuam ao fim do formulário principal, antes dos relacionamentos.

## Fase 4

- Paleta vermelha com branco, preto e fundo off-white; tipografia nativa preservada e detalhes discretos.
- Ícones semânticos da coleção já instalada.
- Exclusão excepcional movida para Mais ações; confirmação e avisos preservados.
- Fuso de apresentação America/Sao_Paulo, configurável por APP_DISPLAY_TIMEZONE. Persistência continua UTC; DATE e TIME históricos preservam os valores informados. Campos de programação não recebem conversão de fuso.
- Inspeção em desktop e larguras emuladas de 375, 390 e 768 px, nos modos claro/escuro: Início, formulários, menus, tabelas, filtros e modal destrutivo.
- Tabelas usam rolagem horizontal contida. Em 375 px, document.scrollWidth permaneceu igual à largura da viewport.
- Botão primário calibrado após medição: contraste aproximado de 7,02:1; links do Início no escuro aproximadamente 7,53:1. Medições pontuais, sem pretensão de certificação completa de acessibilidade.
- Tema claro e viewport normal restaurados após os testes.

## Riscos investigados

| Risco | Evidência e conclusão |
|---|---|
| Último Admin | Sondagem da classe anterior no banco isolado permitiu rebaixamento e deixou zero administradores ativos. Transação de diagnóstico revertida. Fluxo atual bloqueia perda do último Admin. |
| Gravação parcial | Falha simulada no insert de participation_roles deixava a participação gravada. Com transações nativas, participação e pivots são revertidas. |
| Sessão inativa | Testes incluem usuário recarregado e requisição HTTP real ao endpoint Livewire com snapshot de uma sessão anterior. Acesso negado e sessão invalidada. |
| Banco incorreto nos testes | Teste altera a configuração para untraxx_data e confirma recusa antes de operação destrutiva. Cada criação de aplicação de teste verifica o destino efetivo. |
| Hash de senha hidratado | Não se confirmou exposição do hash, pois o modelo já o oculta. A proteção foi reforçada com estado vazio e autocomplete adequado; salvar sem nova senha mantém o hash. |
| Troca de tipo em Fontes | O componente anterior manteve o ID de agente após mudar o tipo para Lugar. Sondagem no banco isolado revertida. Componente atual limpa e exige nova seleção. |
| Arquivamento e criação contextual | Ações anteriores permitiam novo vínculo no contexto arquivado. Agora ficam desabilitadas, preservando edição da história e proveniência. |
| CSS do Início | Classes utilitárias anteriores eram renderizadas como bloco/gap normal. Folha própria carregada foi comprovada por URL e estilos computados. |
| Fuso e horários | A aplicação do fuso global a TimePicker foi detectada pela regressão. DATE/TIME de domínio ficaram sem conversão; somente timestamps de auditoria são apresentados no fuso local. |

## Preservação

Nenhuma migration, tabela, dependência ou regra estrutural foi adicionada.
Não foram modificados registros do banco de desenvolvimento, criados usuários nele, alteradas credenciais ou realizados deploy/push/commits.

Foi comparado o conteúdo de todas as tabelas de desenvolvimento por impressão digital SHA-256, antes e depois:
384230bd693ba78026999d7fcab626c3764a6f7b45222e3f414214fee7090b1b
As duas leituras foram idênticas. Nenhum conteúdo de credencial ou dump foi incluído neste relatório.

Testes e sondagens destrutivas utilizaram exclusivamente untraxx_data_test. Sondagens adicionais da versão anterior foram integralmente revertidas.

## Validação manual

No painel local, atualizar a página para carregar os novos assets.

1. Início: abrir uma contagem Em preenchimento e um item de alterações recentes; verificar contexto, espaçamento e fuso.
2. Agentes: pesquisar um outro nome já existente; conferir Outros nomes e Status dos dados.
3. Projetos/Ocorrências/Lugares/Fontes: abrir os filtros e conferir opções provenientes dos dados atuais.
4. Fontes: abrir Registros documentados; conferir rótulos distintos, links e modal Editar nota. Cancelar sem salvar na base de desenvolvimento.
5. Usuários: abrir criação sem preencher credenciais; conferir campos vazios e papéis legíveis. Sair sem criar.
6. Edição: conferir posição de Salvar/Cancelar e Mais ações. Abrir/cancelar a confirmação de exclusão.
7. Repetir navegação em claro/escuro e largura móvel. Para cenários de escrita, usar exclusivamente banco isolado.

A suíte cobre as gravações, falhas e permissões. A inspeção com aparelhos físicos e o aceite final do operador permanecem como validação humana. Staging, produção e atualização/reorganização da documentação operacional geral continuam etapas posteriores.

## Arquivos modificados ou adicionados

- app/app/Actions/UpdateSourceReferenceNote.php
- app/app/Filament/Forms/AgentSelect.php
- app/app/Filament/Pages/EditDomainRecord.php
- app/app/Filament/Pages/EditVocabulary.php
- app/app/Filament/RelationManagers/LinksRelationManager.php
- app/app/Filament/RelationManagers/SourceReferencesRelationManager.php
- app/app/Filament/Resources/Agents/AgentResource.php
- app/app/Filament/Resources/Agents/Pages/CreateAgent.php
- app/app/Filament/Resources/Agents/Pages/ListAgents.php
- app/app/Filament/Resources/Agents/RelationManagers/AliasesRelationManager.php
- app/app/Filament/Resources/Agents/RelationManagers/ContributionsHistoryRelationManager.php
- app/app/Filament/Resources/Agents/RelationManagers/MembershipsRelationManager.php
- app/app/Filament/Resources/Agents/RelationManagers/ParticipationsHistoryRelationManager.php
- app/app/Filament/Resources/Agents/Schemas/AgentForm.php
- app/app/Filament/Resources/Agents/Tables/AgentsTable.php
- app/app/Filament/Resources/AgentTypes/AgentTypeResource.php
- app/app/Filament/Resources/AgentTypes/Pages/CreateAgentType.php
- app/app/Filament/Resources/AgentTypes/Pages/ListAgentTypes.php
- app/app/Filament/Resources/Categories/CategoryResource.php
- app/app/Filament/Resources/Categories/Pages/CreateCategory.php
- app/app/Filament/Resources/Categories/Pages/ListCategories.php
- app/app/Filament/Resources/Languages/LanguageResource.php
- app/app/Filament/Resources/Languages/Pages/CreateLanguage.php
- app/app/Filament/Resources/Languages/Pages/ListLanguages.php
- app/app/Filament/Resources/LinkTypes/LinkTypeResource.php
- app/app/Filament/Resources/LinkTypes/Pages/CreateLinkType.php
- app/app/Filament/Resources/LinkTypes/Pages/ListLinkTypes.php
- app/app/Filament/Resources/MembershipRoles/MembershipRoleResource.php
- app/app/Filament/Resources/MembershipRoles/Pages/CreateMembershipRole.php
- app/app/Filament/Resources/MembershipRoles/Pages/ListMembershipRoles.php
- app/app/Filament/Resources/OccurrenceFormats/OccurrenceFormatResource.php
- app/app/Filament/Resources/OccurrenceFormats/Pages/CreateOccurrenceFormat.php
- app/app/Filament/Resources/OccurrenceFormats/Pages/ListOccurrenceFormats.php
- app/app/Filament/Resources/Occurrences/OccurrenceResource.php
- app/app/Filament/Resources/Occurrences/Pages/CreateOccurrence.php
- app/app/Filament/Resources/Occurrences/Pages/ListOccurrences.php
- app/app/Filament/Resources/Occurrences/RelationManagers/ParticipationsRelationManager.php
- app/app/Filament/Resources/Occurrences/Schemas/OccurrenceForm.php
- app/app/Filament/Resources/Occurrences/Tables/OccurrencesTable.php
- app/app/Filament/Resources/Places/Pages/CreatePlace.php
- app/app/Filament/Resources/Places/Pages/ListPlaces.php
- app/app/Filament/Resources/Places/PlaceResource.php
- app/app/Filament/Resources/Places/RelationManagers/OccurrencesRelationManager.php
- app/app/Filament/Resources/Places/Schemas/PlaceForm.php
- app/app/Filament/Resources/Places/Tables/PlacesTable.php
- app/app/Filament/Resources/PlaceTypes/Pages/CreatePlaceType.php
- app/app/Filament/Resources/PlaceTypes/Pages/ListPlaceTypes.php
- app/app/Filament/Resources/PlaceTypes/PlaceTypeResource.php
- app/app/Filament/Resources/Projects/Pages/CreateProject.php
- app/app/Filament/Resources/Projects/Pages/ListProjects.php
- app/app/Filament/Resources/Projects/ProjectResource.php
- app/app/Filament/Resources/Projects/RelationManagers/ContributionsRelationManager.php
- app/app/Filament/Resources/Projects/RelationManagers/OccurrencesRelationManager.php
- app/app/Filament/Resources/Projects/Schemas/ProjectForm.php
- app/app/Filament/Resources/Projects/Tables/ProjectsTable.php
- app/app/Filament/Resources/Roles/Pages/CreateRole.php
- app/app/Filament/Resources/Roles/Pages/ListRoles.php
- app/app/Filament/Resources/Roles/RoleResource.php
- app/app/Filament/Resources/Sources/Pages/CreateSource.php
- app/app/Filament/Resources/Sources/Pages/ListSources.php
- app/app/Filament/Resources/Sources/RelationManagers/ReferencesRelationManager.php
- app/app/Filament/Resources/Sources/SourceResource.php
- app/app/Filament/Resources/Sources/Tables/SourcesTable.php
- app/app/Filament/Resources/Users/Pages/CreateUser.php
- app/app/Filament/Resources/Users/Pages/EditUser.php
- app/app/Filament/Resources/Users/Pages/ListUsers.php
- app/app/Filament/Resources/Users/Schemas/UserForm.php
- app/app/Filament/Resources/Users/Tables/UsersTable.php
- app/app/Filament/Resources/Users/UserResource.php
- app/app/Filament/Support/DeletionFeedback.php
- app/app/Filament/Support/RecordPresentation.php
- app/app/Filament/Widgets/HomeOverview.php
- app/app/Http/Middleware/EnsureActiveUser.php
- app/app/Models/User.php
- app/app/Providers/AppServiceProvider.php
- app/app/Providers/Filament/AdminPanelProvider.php
- app/bootstrap/app.php
- app/config/app.php
- app/lang/pt_BR/validation.php
- app/lang/vendor/filament-forms/pt_BR/components.php
- app/lang/vendor/filament-panels/pt_BR/resources/pages/edit-record.php
- app/lang/vendor/filament-panels/pt_BR/resources/pages/list-records.php
- app/lang/vendor/filament-panels/pt_BR/resources/pages/view-record.php
- app/lang/vendor/filament-schemas/pt_BR/components.php
- app/phpunit.xml
- app/public/css/untraxx-panel.css
- app/resources/views/filament/widgets/home-overview.blade.php
- app/tests/Feature/CompoundWritesTest.php
- app/tests/Feature/FilamentFlowTest.php
- app/tests/Feature/FinalValidationTest.php
- app/tests/Feature/FunctionalRefinementTest.php
- app/tests/Feature/PresentationRefinementTest.php
- app/tests/Feature/SecurityRefinementTest.php
- app/tests/Feature/TestDatabaseGuardTest.php
- app/tests/Support/SafeTestDatabase.php
- app/tests/TestCase.php
- REFINEMENT_REPORT.md

## Refinamento visual institucional — 02/12/2026

### Referência e aplicação

Referência principal: https://untraxx-institucional.ramonluz.chatgpt.site/.
Foram lidos o HTML, styles.css e refinement.css e conferida a página renderizada no Edge.

A identidade observada combina preto #0b0b0b, papel #fffff9, cabeçalho creme #f3f0e8 e vermelho #d7192d. A interface institucional usa Helvetica/Arial, títulos fortes, XX em itálico e um pequeno traço vermelho no cabeçalho. A navegação possui sublinhado vermelho no hover; as chamadas de conteúdo são mais discretas e sem animação na versão atual.

Adaptação proporcional ao painel:

- Cabeçalho nativo com fundo creme e traço vermelho; no escuro, superfície neutra #171717 sobre fundo #0b0b0b.
- Marca tipográfica no slot brandLogo nativo: UNTRAXX com XX em itálico e identificação Data. O nome acessível continua UnTraXX Data, usando fi-sr-only.
- Fundo claro #fffff9, cards nativos brancos e paleta cinza Neutral do Filament. As formas, as tabelas, os modais e os raios nativos foram preservados.
- Fontes de sistema da referência, sem arquivos de fonte ou dependências adicionais; títulos com peso e espaçamento mais próximos ao institucional, mantendo tamanhos administrativos.
- Paleta primary nativa derivada do vermelho institucional: tons mais escuros para botões/links claros e #f34b59 para links escuros. Cores semânticas de perigo, aviso e sucesso preservadas.
- Links primários escurecem e sublinham no hover; foco por teclado mantém sublinhado e contorno sólido de 2 px. A barra lateral ganhou um indicador ativo fino, sem depender só da cor.
- Nenhuma animação personalizada adicionada. Salvar alterações e Cancelar mantêm sua posição.

### Verificações reais deste incremento

- PHP CLI 8.3.35: inicialização confirmada.
- php -l no AdminPanelProvider: sem erro de sintaxe.
- Pint --test no AdminPanelProvider: aprovado.
- PHPUnit, somente PresentationRefinementTest, com destino protegido untraxx_data_test: **5 testes, 32 asserções, aprovados**; duração reportada de 12.877 ms. A suíte completa de 47 testes pertence ao marco anterior e não foi repetida neste incremento visual.
- Browser Edge: Início, tabela de Fontes, formulário existente de Fonte e menu lateral móvel.
- Modos claro e escuro em desktop e em larguras emuladas de 375, 390 e 768 px. Viewport normal e tema claro restaurados.
- Nenhum formulário de dados foi salvo, criado ou excluído durante a inspeção.
- Hover de link confirmado no DOM: #9d1221 com sublinhado. Foco de teclado confirmado com outline sólido de 2 px.
- Contraste calculado do link claro #bf1628 sobre card branco: aproximadamente 6,26:1. Link escuro #f34b59 sobre superfície neutra #171717: aproximadamente 5,09:1.
- Botão Salvar alterações no escuro: contraste aproximado de **5,80:1**, calculado a partir das cores computadas OKLCH, com conversão para luminância sRGB.
- Em 375 px, scrollWidth da página igual a clientWidth; tabela com rolagem interna contida (343 px disponíveis / 622 px de conteúdo).
- A captura do navegador após navegações móveis exigiu reaplicar a emulação da viewport. As dimensões finais foram verificadas no DOM; isso não demandou alteração de código.
- git diff --check: sem erros. Permanecem apenas avisos anteriores de normalização CRLF/LF em arquivos de tradução e no widget, sem mudança neste incremento.
- Comparação SHA-256 dos arquivos de código com o início deste incremento confirmou mudança somente nos dois arquivos visuais abaixo e inclusão da view de marca. Nenhum arquivo de domínio, schema, dependência, configuração de banco ou credencial foi modificado.

### Arquivos deste incremento

- app/public/css/untraxx-panel.css
- app/app/Providers/Filament/AdminPanelProvider.php
- app/resources/views/filament/brand.blade.php (novo)
- REFINEMENT_REPORT.md (este registro)

As alterações anteriores do working tree foram preservadas. Não houve commit, push, deploy ou alteração de registros da base de desenvolvimento. O servidor PHP local foi iniciado em 127.0.0.1:8000 utilizando os executáveis e configurações existentes.

Limite da verificação: responsividade emulada no navegador, sem teste em aparelho físico e sem certificação integral de acessibilidade.


# UNTRAXX DATA — Handoff de implementação para Codex

**Projeto:** UnTraXX Data — Sistema de Gestão de Dados  
**Origem:** 00 Discovery → 01 System Design e Arquitetura  
**Versão deste handoff:** 1.0 — 15/10/2026  
**Estado:** preparado para execução **após aprovação formal do G2**.  
**Atenção:** este documento é uma instrução de implementação, não autorização para deploy.

## 1. Missão

Implementar a V1 do **UnTraXX Data**: um sistema administrativo interno para registrar, relacionar, consultar e manter os dados históricos e institucionais da UnTraXX, por usuários autorizados, sem exigir conhecimento de SQL ou do modelo relacional.

Construir uma aplicação **real**, testável e mantível, mas **estritamente proporcional** ao uso esperado: poucos usuários e operações administrativas convencionais. Não transformar o projeto em infraestrutura corporativa.

## 2. Fonte normativa e precedência

Leia **integralmente, antes de alterar o repositório**:

1. `UnTraXX_Data_System_Design_V1_Revisado.md` — **fonte normativa principal e schema físico integral**.
2. `UnTraXX_Data_Auditoria_Ajustes_Resolvidos.md` — fechamento B1–B7.
3. `UnTraXX_Data_Parecer_Final_G2.md` — revisão de prontidão, limites e verificações futuras.
4. `UnTraXX_Data_Handoff_Discovery_00_01.txt` — handoff do Discovery 00 → 01, como referência de domínio; quando divergir, prevalece a especificação mais recente da etapa 01.

Este handoff resume a execução, **não substitui o dicionário de tabelas, a matriz de FKs ou os vocabulários do System Design**. Se algum arquivo essencial não estiver disponível, informar qual e não inferir seu conteúdo.

## 3. Stack e arquitetura aprovadas

- PHP >= 8.3, Laravel 13 **candidato**, Filament 5 **candidato**; confirmar compatibilidade no início do projeto e em staging.
- MySQL, Eloquent ORM, Composer e Artisan, Git/GitHub.
- **Monólito modular com princípios de Arquitetura Hexagonal (Ports & Adapters)**: separar responsabilidades sem construir interfaces/repositories/DTOs genéricos para CRUD simples.
- Laravel Models, Filament Resources/Relation Managers, Laravel Policies/Gates; Actions/Services apenas para operações compostas que justificarem extração.
- Uma única aplicação/deploy; Filament integra Laravel.
- Local → staging HostGator Plano M → produção HostGator Plano M; bancos separados.

Não adicionar Docker obrigatório, VPS, Redis, Kafka, filas residentes, microsserviços, CI/CD sofisticado, SPA, API pública ou integrações de IA/Drive/site.

## 4. Núcleo do domínio — invariantes

- **Agent** é identidade pública canônica; nome não é chave nem unique.
- **Project** é conceitual; **Occurrence** é realização concreta; **Participation** vincula Agent e Occurrence.
- **Membership** (vínculo institucional) e **ProjectContribution** (contribuição contínua) não são Participation.
- Linguagem e função/papel são diferentes; pivots distintas.
- Uma ocorrência admite vários lugares. O mesmo agente pode ter várias participações numa mesma ocorrência; **não** criar UQ agente+ocorrência.
- **Quem atravessa** deve ser uma consulta `EXISTS`/`DISTINCT` com Agent → Participation → Occurrence → Project; não é cadastro ou tabela.
- `draft` e `verified` são estados de curadoria; no painel: “Em preenchimento” e “Verificado”. `verified` continua editável.
- Registros canônicos podem nascer incompletos; os vínculos essenciais (`project_id`, `agent_id`, `occurrence_id` etc.) continuam obrigatórios.
- Preservar fatos históricos; arquivar apenas Agents/Projects/Places/Users; Admin é o único papel que pode realizar exclusão física segura.

## 5. Persistência obrigatória

Implementar **exatamente** o dicionário físico e a matriz de FKs/índices das seções 5–8 do System Design. Resumo das tabelas:

- Identidades: `users`, `agents`, `agent_aliases`, `agent_languages`, `memberships`, `agent_links`.
- Projetos: `projects`, `project_category_map`, `project_contributions`, `project_links`.
- Histórico: `occurrences`, `occurrence_places`, `occurrence_links`, `participations`, `participation_languages`, `participation_roles`.
- Território/proveniência: `places`, `sources`, `source_references`.
- Oito vocabulários: `agent_types`, `languages`, `membership_roles`, `categories`, `roles`, `occurrence_formats`, `link_types`, `place_types`.
- Tabelas técnicas do Laravel apenas quando realmente necessárias (sessão, reset de senha etc.).

**IDs:** entidades canônicas e vocabulários com uma única PK textual `PREFIXO-ULID` (`VARCHAR(30)`); FKs textuais equivalentes em tipo/charset/collation. Models com `$keyType='string'`, `$incrementing=false`, e geração de ID uma vez ao criar registro. `users`, links e referências auxiliares usam PK BIGINT técnica; pivots simples usam PK composta.

**Integridade:** todas as FKs físicas com `RESTRICT` em delete/update. Sem CASCADE implícito. Indices mínimos conforme documento; sem FULLTEXT. Validar integridade com MySQL nos testes relevantes.

**Vocabulários:** usar os valores e prefixos exatos da seção 7. Seeds idempotentes com IDs prefixados+ULIDs fixos versionados. Rodar duas vezes não duplica dados nem sobrescreve nomes modificados por Admin. `link_types` inclui “Acervo”. Nenhuma tabela `media_types`.

**Fontes:** `source_references` usa Morph Map fechado (`agent`, `project`, `occurrence`, `participation`, `membership`, `project_contribution`, `place`). Validar tipo/existência/autorização; impedir hard delete do alvo com referência existente, com transações/locks conforme especificação.

**Datas:** não fabricar precisão. Se uma fonte tiver apenas ano conhecido, `source_date = NULL` e registrar o ano em `notes`. Campos de data/hora parciais ficam NULL, sem datas artificiais.

**Banco oficial:** começa sem dados históricos. Não importar automaticamente a tabela de conteúdo do site. Dados de demonstração só em factories/fixtures isoladas de local/staging; Admin inicial por procedimento seguro, não por seed com senha conhecida.

## 6. Painel e permissões

**Navegação:** Início, Agentes, Projetos, Ocorrências, Lugares, Fontes e Administração (Admin apenas). Participation, Membership e ProjectContribution são administrados em contextos de Agente/Projeto/Ocorrência, não como menus independentes.

**Cinco telas centrais:** campos, relações, listas, filtros, quick-create e nomenclatura da seção 9 do System Design. Implementar:

- Cadastro rápido de agente (nome+tipo), reutilizando o mesmo registro canônico e status `draft`.
- Cadastro rápido de lugar (nome+tipo+cidade), status `draft`.
- Cadastro contextual de fonte (título+tipo+referência) sem status de curadoria.
- Participação com linguagens e funções independentes, horários/datas opcionais, crédito/programação e múltiplos registros por agente/ocorrência.
- Navegação por histórico e fontes, busca convencional por campos aprovados e alerta assistido de possível duplicata, sem bloquear homônimos.
- Arquivados consultáveis em histórico e fora dos seletores padrão para novos vínculos.

**Auth:** login interno por e-mail/senha, sem registro público. `users.role`: `admin`, `editor`, `viewer`; Admin/Editor fazem curadoria, Viewer lê, Admin gerencia usuários/vocabulários e hard delete seguro. Implementar Policies/Gates e `strictAuthorization()` Filament; garantir verificações de autorização também em ações e operações de relacionamento. Usuários inativos não podem iniciar nem continuar sessões autenticadas. Usuário de login não é Agent.

## 7. Ordem de implementação recomendada

Executar em incrementos verificáveis; registrar testes/resultados de cada fase antes de avançar.

**Fase A — Fundação:** iniciar repositório Laravel/Filament, conexão MySQL local, configuração `.env.example` e autenticação/painel. Confirmar versões/dependências instaladas; manter segredos fora de Git.

**Fase B — Dados:** migrations de vocabulários e `users`; migrations de domínio e FKs na ordem correta; modelos, relacionamentos, prefixos ULID, seeds estruturais idempotentes. Verificar `migrate:fresh --seed` **somente local/testes**.

**Fase C — Autorização:** implementar políticas, Admin/Editor/Viewer e bloqueio de contas/sessões inativas. Cobrir com testes antes de expor telas de edição.

**Fase D — UX principal:** construir Agents, Projects, Occurrences, Places, Sources e relações; cadastros rápidos e fluxos de participação/contribuição. Evitar refatoração abstrata sem necessidade.

**Fase E — Regras de integridade e consultas:** hard delete seguro, proteção de SourceReferences, arquivamento, consulta derivada Quem atravessa, busca e erros humanos.

**Fase F — Qualidade/local:** testes automatizados do núcleo, testes Filament selecionados e roteiro humano de UX; demonstrar banco limpo reconstruído por migrations e seeds e dados fictícios isolados.

**Fase G — Staging depois de autorização específica:** validar condições reais da HostGator, document root `public/`, HTTPS, PHP/extensões (inclusive `intl` e `pdo_mysql` se exigidas), MySQL, Composer/Artisan, assets compilados e smoke test. Registrar bloqueios reais em vez de trocar stack silenciosamente.

**Fase H — Produção somente após aceite específico:** planejar implantação controlada, credenciais próprias, base inicialmente vazia, backups/restauração; sem promover dados fictícios.

## 8. Critérios de aceite para a entrega do Codex

Entregar código com instruções de instalação e operação, migrations reproduzíveis, seeds oficiais, testes e um README claro, sem segredos nem dados reais. Demonstrar:

1. agente/projeto/ocorrência criados; participação e lugar vinculados; quick-create reutiliza a entidade canônica;
2. relações corretas, sem duplicatas proibidas, permitindo múltiplas participações agente+ocorrência;
3. Quem atravessa derivado sem duplicação;
4. Admin/Editor/Viewer e bloqueio de sessão de usuário inativado funcionando;
5. hard delete histórico ou com SourceReference bloqueado;
6. `draft`/`verified` e arquivamento respeitando a UX;
7. seeds executados duas vezes sem duplicar, IDs estáveis e schema restaurável por migrations;
8. acervo representado exclusivamente por link externo de tipo Acervo;
9. nenhuma integração/funcionalidade excluída implementada por antecipação;
10. staging e produção apenas com autorização e checklist operacional.

Os testes detalhados e o smoke test de staging estão na seção 11 do System Design.

## 9. Conduta quando surgir dúvida

- Pequenas escolhas de implementação compatíveis com o documento (nomes de classes, organização razoável de pastas, uso de componentes Filament) podem ser tomadas e registradas brevemente.
- Se encontrar contradição real, requisito crítico ausente, limitação real da HostGator ou necessidade de mudar stack/schema/escopo, **interromper somente a parte afetada, relatar evidências e pedir decisão**.
- Não inventar tabelas, status, serviços, novas regras de participação ou processos editoriais.
- Priorizar resultado executável, testes e simplicidade sobre quantidade de camadas.

## 10. Entrega de trabalho por fase

Ao concluir uma fase, apresentar: arquivos alterados, decisões implementadas, comandos executados, resultados dos testes, problemas restantes e próximo incremento. Não dizer “pronto para produção” sem staging validado e aceites correspondentes.

**O handoff ao Codex pode começar pela Fase A após aprovação formal do G2.**

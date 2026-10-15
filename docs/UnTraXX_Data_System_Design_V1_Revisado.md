# UnTraXX Data — System Design V1

**Versão:** 1.0 — ajustes técnicos B1–B7 incorporados; candidata à revisão G2  
**Data:** 15/10/2026  
**Estado:** especificação pré-implementação consolidada; **G2 pendente de aprovação formal**.

## 1. Objetivo, contexto e fronteiras

Sistema interno de gestão de dados históricos e institucionais da UnTraXX, operado por pessoas autorizadas em painel web, sem exposição da estrutura relacional. A fonte oficial é MySQL; a base oficial nasce vazia e será povoada manualmente por curadoria. A atual tabela de conteúdo não é importada automaticamente.

**V1 inclui:** agentes, identidades, aliases, linguagens, vínculos institucionais, projetos, categorias, contribuições em projeto, ocorrências, lugares, participações, links externos, fontes/proveniência, autenticação, autorização e administração. **V1 não inclui:** upload/gestão de mídias, Google Drive API, sincronização com site, API pública, IA, filas ou busca semântica.

**Fontes de decisão:** handoff da etapa 00 (Discovery) e decisões aprovadas nesta conversa 01, inclusive Revisão de Proporcionalidade 01. Em divergências, prevalecem as decisões mais recentes da etapa 01.

## 2. Princípios do domínio

1. Agente é uma entidade pública (Pessoa, Identidade artística, Grupo artístico, Coletivo ou Organização). Não é necessário identificar a pessoa civil por trás de uma identidade artística.
2. Nomes não são chaves nem necessariamente únicos. IDs são estáveis.
3. Projeto é iniciativa conceitual; Ocorrência é realização específica. Datas de realização pertencem a Ocorrências.
4. Participação é fato histórico envolvendo Agente e Ocorrência. Não se confunde com Vínculo institucional (`memberships`) nem com Contribuição contínua ao projeto (`project_contributions`).
5. Linguagem é campo de prática; Função é papel concreto exercido numa participação. Podem coexistir e variar.
6. Ocorrência pode utilizar vários Lugares. Participação pode ocorrer mais de uma vez para o mesmo agente na mesma ocorrência.
7. `Quem atravessa` é **consulta derivada** da existência de participação em ocorrência de projeto, sem tabela redundante e sem depender de membership.
8. Um registro pode nascer incompleto (`draft`) e ser complementado. `verified` significa curadoria verificada, não imutabilidade.
9. Preservar histórico; não excluir vínculos referenciados por mero efeito de edição. Relações são fatos próprios.
10. A UI deve falar a linguagem do domínio; PK/FK/pivots ficam ocultas.

### 2.1 Mapa conceitual

```mermaid
flowchart TD
  PRJ[Project] --> OCC[Occurrence]
  OCC --> PAR[Participation]
  AGT[Agent] --> PAR
  AGT --> MEM[Membership]
  AGT --> PCT[Project Contribution]
  PRJ --> PCT
  OCC --> OPL[Occurrence Places]
  PLC[Place] --> OPL
  SRC[Source] --> SR[Source Reference]
  SR -. vínculo polimórfico .-> AGT
  SR -. vínculo polimórfico .-> OCC
```

## 3. Requisitos

### Funcionais

- CRUD de domínio com autorização; consulta, busca, edição, complementação e relacionamento contextual.
- Cadastro rápido de Agente numa Participação/Contribuição; de Lugar numa Ocorrência; de Fonte em um registro. Cadastro rápido cria o **mesmo** registro canônico.
- Permitir `draft` em registros históricos importantes; operação para marcar `verified` sem congelamento.
- Histórico navegável: agente → participações → ocorrências → projetos; lugares → ocorrências; fontes → referências.
- Manter aliases, linguagens, categorias, funções, membros, contribuições, links e lugares como relações próprias.
- Arquivar Agentes/Projetos/Lugares/Usuários, mantendo histórico e excluindo-os por padrão de novos seletores.
- Exclusão física só Admin e apenas quando segura; alertar sobre possíveis duplicidades sem proibir homônimos.
- `Quem atravessa`: consultar agentes distintos com ao menos uma participação registrada vinculada a ocorrência/projeto.
- Fontes podem referenciar tipos previamente autorizados via morph map.

### Não funcionais

- Simplicidade para pessoas não técnicas; validações e erros legíveis.
- Integridade relacional por FK, PK, restrições e regras da aplicação.
- Segurança por autenticação web, autorização estrita, HTTPS, segregação de ambientes e proteção de segredos.
- Reprodutibilidade do schema por migrations e vocabulários por seeds.
- Manutenção compatível com HostGator Plano M; sem serviços residentes ou dependências de infraestrutura não contratada.
- Testes automatizados seletivos dos comportamentos críticos, mais teste manual de uso e smoke test real em staging.

## 4. Arquitetura

**Monólito modular com princípios de Arquitetura Hexagonal (Ports & Adapters)**. Aqui são princípios de separação de responsabilidades, **não** obrigação de criar camada artificial de interfaces/repositories para cada CRUD.

- **MySQL**: fonte da verdade, persistência e restrições.
- **Laravel + Eloquent**: domínio aplicado, fluxos, validações, transações quando necessário, autenticação e Policies/Gates.
- **Filament**: Resources, formulários, Relation Managers, tabelas, quick-create e painéis de administração.
- **Actions/Services**: somente fluxos compostos/regras reutilizadas que justifiquem extração (ex.: participação e suas linguagens/funções).
- **Infraestrutura externa**: somente links de acervo na V1; não há integração de arquivos.

Deploy como aplicação única. Não adotar CQRS formal, repositories genéricos, mensageria, microserviços ou workers permanentes. Site institucional não é consumidor automático na V1.

### Organização lógica sugerida (não prescritiva)

- Identidades: Agents, Aliases, Languages, Memberships, Links.
- Projetos: Projects, Categories, Contributions.
- Histórico: Occurrences, Participations, Places.
- Proveniência: Sources, SourceReferences.
- Administração: Users, vocabulários e Policies.

## 5. Convenções do schema físico

- InnoDB, `utf8mb4`; collation compatível com versão real do MySQL (candidata: `utf8mb4_unicode_ci`).
- IDs de entidades centrais: `VARCHAR(30)` para prefixo de 4 caracteres (`AGT-`, `PRJ-` etc.) + ULID de 26 caracteres; verificar comprimento para cada prefixo. Ex.: `AGT-01...` = 30 caracteres. Esses valores são as **únicas PKs** dos registros canônicos.
- FKs para IDs canônicos têm exatamente mesmo tipo/comprimento/collation. Laravel Eloquent deve declarar `$keyType = 'string'`, `$incrementing = false` nos Models correspondentes e gerar IDs na criação.
- Vocabulários controlados também usam prefixo + ULID aprovados no Discovery (ver seção 7). Links comuns, referências auxiliares e usuários usam `BIGINT UNSIGNED AUTO_INCREMENT`.
- Campos auditáveis: `created_at TIMESTAMP`, `updated_at TIMESTAMP`, `created_by`/`updated_by` (`BIGINT UNSIGNED` FK `users.id`, nullable por operações de setup). Quando abaixo constar **audit**, incluir os quatro campos. Para links, timestamps apenas; para pivots, nenhum timestamp salvo indicação.
- `data_status VARCHAR(16)` com default `draft` e validação de aplicação entre `draft`/`verified`; verificar suporte de constraints no MySQL real antes de supor CHECK.
- `is_active BOOLEAN` (TINYINT(1)) default 1 em entidades que admitem arquivamento.
- Em todas as FKs físicas da V1, `ON DELETE RESTRICT` e `ON UPDATE RESTRICT`. Dependências auxiliares só podem ser removidas explicitamente por ação autorizada e transacional; não empregar cascatas automáticas. Matriz executável na seção 6.5.
- Todas as relações obrigatórias têm FK e `NOT NULL` mesmo se o *conteúdo descritivo* puder ficar incompleto.
- Índices: PKs/UQs declaradas, índices em todas as FKs (inclusive auditoria) e compostos definidos nas seções 6.5–6.6. Não implementar FULLTEXT inicialmente.
- Datas `DATE`, horários `TIME`, URL e textos com tamanhos compatíveis; a seção 6 propõe tipos, sujeitos à auditoria de migração. `notes` e `description` como TEXT quando livre.

## 6. Dicionário físico das tabelas

**Legenda:** `!` obrigatório; `?` nullable; `PK`, `FK`, `UQ`; `audit` conforme seção 5. Tipos `VARCHAR(n)` são especificação inicial, podendo ter refinamento documental sem mudar sentido/escopo.

### 6.1 Identidades

#### `users`

id BIGINT UNSIGNED PK auto; name VARCHAR(160)!; email VARCHAR(255)! UQ; password VARCHAR(255)!; role VARCHAR(12)! (admin/editor/viewer); is_active BOOLEAN! default true; remember_token VARCHAR(100)?; created_at, updated_at. Sem Agent FK. Laravel pode usar tabelas técnicas de sessões e tokens.

#### `agents`

id VARCHAR(30) PK AGT-ULID; display_name VARCHAR(255)! **não único**; agent_type_id VARCHAR(30)! FK agent_types; bio TEXT?; data_status VARCHAR(16)! default draft; is_active BOOLEAN! default true; notes TEXT?; audit.

#### `agent_aliases`

id VARCHAR(30) PK ALS-ULID; agent_id VARCHAR(30)! FK agents; alias VARCHAR(255)!; notes TEXT?; created_at, updated_at; UQ(agent_id,alias).

#### `agent_languages`

agent_id VARCHAR(30)! FK agents; language_id VARCHAR(30)! FK languages; PK(agent_id,language_id).

#### `memberships`

id VARCHAR(30) PK MEM-ULID; agent_id VARCHAR(30)! FK agents; membership_role_id VARCHAR(30)! FK membership_roles; start_date DATE?; end_date DATE?; data_status VARCHAR(16)! default draft; notes TEXT?; audit.

#### `agent_links`

id BIGINT UNSIGNED PK auto; agent_id VARCHAR(30)! FK agents; link_type_id VARCHAR(30)! FK link_types; url TEXT!; label VARCHAR(255)?; created_at, updated_at.


### 6.2 Projetos

#### `projects`

id VARCHAR(30) PK PRJ-ULID; name VARCHAR(255)!; description TEXT?; data_status VARCHAR(16)! default draft; is_active BOOLEAN! default true; notes TEXT?; audit.

#### `project_category_map`

project_id VARCHAR(30)! FK projects; category_id VARCHAR(30)! FK categories; PK(project_id,category_id).

#### `project_contributions`

id VARCHAR(30) PK PCT-ULID; project_id VARCHAR(30)! FK projects; agent_id VARCHAR(30)! FK agents; role_id VARCHAR(30)? FK roles; start_date DATE?; end_date DATE?; data_status VARCHAR(16)! default draft; notes TEXT?; audit. NÃO confluir com Participation.

#### `project_links`

id BIGINT UNSIGNED PK auto; project_id VARCHAR(30)! FK projects; link_type_id VARCHAR(30)! FK link_types; url TEXT!; label VARCHAR(255)?; created_at, updated_at.


### 6.3 Ocorrências e participações

#### `occurrences`

id VARCHAR(30) PK OCC-ULID; project_id VARCHAR(30)! FK projects; name VARCHAR(255)?; occurrence_format_id VARCHAR(30)? FK occurrence_formats; start_date DATE?; end_date DATE?; start_time TIME?; end_time TIME?; description TEXT?; data_status VARCHAR(16)! default draft; notes TEXT?; audit. Sem is_active/status operacional/timezone.

#### `occurrence_places`

occurrence_id VARCHAR(30)! FK occurrences; place_id VARCHAR(30)! FK places; notes TEXT?; PK(occurrence_id,place_id).

#### `occurrence_links`

id BIGINT UNSIGNED PK auto; occurrence_id VARCHAR(30)! FK occurrences; link_type_id VARCHAR(30)! FK link_types; url TEXT!; label VARCHAR(255)?; created_at, updated_at.

#### `participations`

id VARCHAR(30) PK PAR-ULID; occurrence_id VARCHAR(30)! FK occurrences; agent_id VARCHAR(30)! FK agents; participation_date DATE?; start_time TIME?; end_time TIME?; credit_name VARCHAR(255)?; program_label VARCHAR(255)?; data_status VARCHAR(16)! default draft; notes TEXT?; audit. **Sem UQ(occurrence_id,agent_id)**.

#### `participation_languages`

participation_id VARCHAR(30)! FK participations; language_id VARCHAR(30)! FK languages; PK(participation_id,language_id).

#### `participation_roles`

participation_id VARCHAR(30)! FK participations; role_id VARCHAR(30)! FK roles; PK(participation_id,role_id).


### 6.4 Lugares e proveniência

#### `places`

id VARCHAR(30) PK PLC-ULID; name VARCHAR(255)!; place_type_id VARCHAR(30)? FK place_types; address TEXT?; city VARCHAR(160)?; state VARCHAR(120)?; country VARCHAR(120)?; data_status VARCHAR(16)! default draft; is_active BOOLEAN! default true; notes TEXT?; audit.

#### `sources`

id VARCHAR(30) PK SRC-ULID; title VARCHAR(255)!; source_type VARCHAR(160)?; source_date DATE?; reference TEXT?; notes TEXT?; audit. Sem data_status/is_active.

#### `source_references`

id BIGINT UNSIGNED PK auto; source_id VARCHAR(30)! FK sources; sourceable_type VARCHAR(50)!; sourceable_id VARCHAR(30)!; note TEXT?; created_at TIMESTAMP!; created_by BIGINT UNSIGNED? FK users. INDEX(sourceable_type,sourceable_id). **Sem FK MySQL para alvo polimórfico**.

### 6.5 Matriz de FKs físicas e ações referenciais — B3

**Regra única para a V1:** todas as FKs abaixo são `ON DELETE RESTRICT ON UPDATE RESTRICT`. Campos `?` admitem `NULL`, mas valores não nulos precisam apontar para uma linha existente. Ao remover um registro criado por engano, a aplicação só poderá desvincular dependências auxiliares **explicitamente**, com autorização e em transação; não usar `CASCADE` em FK histórica nem em pivot. IDs canônicos são imutáveis.

| Tabela | Coluna(s) com FK → tabela pai | Observação |
|---|---|---|
| `agents` | `agent_type_id → agent_types`; `created_by`, `updated_by → users` | Auditoria nullable |
| `agent_aliases` | `agent_id → agents` | Dependência auxiliar explícita |
| `agent_languages` | `agent_id → agents`; `language_id → languages` | Pivot |
| `memberships` | `agent_id → agents`; `membership_role_id → membership_roles`; `created_by`, `updated_by → users` | Histórico |
| `agent_links` | `agent_id → agents`; `link_type_id → link_types` | Dependência auxiliar explícita |
| `projects` | `created_by`, `updated_by → users` | Auditoria nullable |
| `project_category_map` | `project_id → projects`; `category_id → categories` | Pivot |
| `project_contributions` | `project_id → projects`; `agent_id → agents`; `role_id → roles`; `created_by`, `updated_by → users` | `role_id` nullable; histórico |
| `project_links` | `project_id → projects`; `link_type_id → link_types` | Dependência auxiliar explícita |
| `occurrences` | `project_id → projects`; `occurrence_format_id → occurrence_formats`; `created_by`, `updated_by → users` | Formato nullable; histórico |
| `occurrence_places` | `occurrence_id → occurrences`; `place_id → places` | Pivot histórica |
| `occurrence_links` | `occurrence_id → occurrences`; `link_type_id → link_types` | Dependência auxiliar explícita |
| `participations` | `occurrence_id → occurrences`; `agent_id → agents`; `created_by`, `updated_by → users` | Histórico |
| `participation_languages` | `participation_id → participations`; `language_id → languages` | Pivot dependente |
| `participation_roles` | `participation_id → participations`; `role_id → roles` | Pivot dependente |
| `places` | `place_type_id → place_types`; `created_by`, `updated_by → users` | Tipo nullable |
| `sources` | `created_by`, `updated_by → users` | Auditoria nullable |
| `source_references` | `source_id → sources`; `created_by → users` | **Sem FK física no alvo** (`sourceable_type`/`sourceable_id`) |

`users` e tabelas de vocabulários não possuem outras FKs de domínio. A FK de `source_references.source_id` protege a fonte, mas a relação polimórfica exige a política de B2 (§8). Nenhuma exclusão direta no banco deve contornar essas regras de aplicação.

### 6.6 Índices e restrições complementares — B3

- **PKs:** cada entidade com `id` tem PK simples; pivots têm as PKs compostas já especificadas. `source_references.id` e links têm PK técnica.
- **UQs:** `users.email`; `agent_aliases(agent_id, alias)`; `name` de cada vocabulário (§7). Nomes de agentes, projetos, lugares e ocorrências **não** são únicos.
- **Índices de FKs:** índices simples para cada FK não coberta pelo prefixo esquerdo de uma PK/UQ composta, inclusive `created_by`/`updated_by`. Nas pivots com PK `(a_id,b_id)`, indexar também `b_id` para consultas/checagens reversas. Usar a indexação implícita do MySQL quando efetivamente suficiente e evitar índices duplicados.
- **Polimorfismo:** índice composto `source_references(sourceable_type, sourceable_id)`, além do índice em `source_id`.
- **Buscas usuais:** índices convencionais em `agents.display_name`, `agent_aliases.alias`, `projects.name`, `occurrences.name`, `places.name`, `places.city`, `sources.title`. Filtrar `data_status`/`is_active` sem criar índices compostos especulativos; só adicionar após observar a necessidade.
- Não usar `UNIQUE(occurrence_id,agent_id)` em `participations`. Não usar FULLTEXT, colunas redundantes ou busca avançada na V1.

## 7. Vocabulários e seeds estruturais

**Schema obrigatório para cada vocabulário — B1:** `id VARCHAR(30) NOT NULL PRIMARY KEY` (prefixo + ULID de 26 caracteres); `name VARCHAR(160) NOT NULL UNIQUE`. **Sem `is_active`, timestamps ou colunas adicionais na V1.** Apenas Admin administra esses valores; vocabulários referenciados não podem ser excluídos (FK RESTRICT). A opção de ocultar um vocabulário em novos seletores não integra a V1; não adicionar campo preventivo.

| Tabela | Prefixo | Valores iniciais aprovados |
|---|---|---|
| `agent_types` | ATP- | Pessoa; Identidade artística; Grupo artístico; Coletivo; Organização |
| `languages` | LNG- | Música; Performance; Artes visuais; Registro; Iluminação; Produção cultural; Curadoria; Pesquisa |
| `membership_roles` | MRO- | Fundador; Cofundador; Residente |
| `categories` | CAT- | Festa; Encontro; Formação; Pesquisa; Sessão; Carnaval; Ocupação; Colaboração; Programa |
| `roles` | ROL- | DJ; Live act; Performance; VJ; Artista visual; Fotografia; Vídeo; Iluminação; Produção; Produção executiva; Curadoria; Direção artística; Pesquisa; Mediação; Facilitador(a); Palestrante; Expositor(a); Convidado(a) |
| `occurrence_formats` | OFM- | Presencial; Online; Híbrido |
| `link_types` | LTP- | Site; Instagram; SoundCloud; Spotify; YouTube; Bandcamp; TikTok; LinkedIn; Resident Advisor; Ingressos; Página do evento; Outro; **Acervo** |
| `place_types` | PLT- | Casa de shows / clube; Bar; Galeria / espaço cultural; Espaço público; Centro cultural / instituição; Espaço independente; Espaço comercial; Residência / espaço privado; Cidade / território; Outro |

**B7 — seeds idempotentes:** para cada linha inicial, gerar **uma única vez** um ID prefixado + ULID válido, registrá-lo como literal estável no código versionado do seeder; **nunca** gerar novo ULID a cada execução. O ID fixo é a chave de reconciliação, enquanto `name` tem UNIQUE como proteção adicional. Executar inserção idempotente por ID, sem sobrescrever nomes que tenham sido modificados pelo Admin (por exemplo, `insertOrIgnore`/equivalente). Novas opções oficiais ganham novos IDs fixos versionados; renomeações planejadas exigem mudança explícita e controlada, não efeito colateral de reexecutar seeds. Verificar duplicidade/conflito de nome antes de aplicar alterações de vocabulário.

**Não criar `media_types`:** o subsistema de mídia saiu da V1. **Não** seedar agentes/projetos/ocorrências reais; factories e fixtures fictícias somente local/staging. Admin inicial por comando/setup restrito, não por seed com senha conhecida.

## 8. Regras de integridade e autorização por entidade

- FK de participação para agente e ocorrência obrigatórias, ainda que ambos estejam `draft`; não existe participação órfã.
- Um nome repetido pode ser legítimo. Antes do cadastro rápido, buscar existentes e sugerir correspondências; decisão humana.
- `source_references` usa morph map fechado `agent`, `project`, `occurrence`, `participation`, `membership`, `project_contribution`, `place`. Validação, exclusão e prevenção de órfãos seguem B2 abaixo.
- Vínculo e contribuição possuem intervalo de datas opcional; ausência de data não deve ser preenchida artificialmente. Para `sources.source_date` (B4), preencher `DATE` apenas com dia/mês/ano conhecidos; se apenas o ano for conhecido, deixar `source_date = NULL` e registrar o ano em `sources.notes`, de modo claramente identificável. Não presumir `01/01` ou `31/12`.
- Colunas de data/hora de ocorrência e participação são independentes e podem ficar vazias; validações de ordem só quando ambos extremos forem informados e comparáveis.
- Arquivamento só em users, agents, projects, places. Arquivado permanece consultável em histórico, mas não é sugerido por padrão nos novos vínculos.
- Admin/Editor: criar, editar, completar, verificar; Viewer: somente ler; Admin: usuários, vocabulários, hard delete excepcional. Mesmo Admin é sujeito às constraints de integridade.
- `verified` continua editável. Definição de reverificação após edição não foi especificada; não inventar workflow automático.
- Todas as FKs físicas usam `RESTRICT`. Remoção de pivots, aliases e links auxiliares é ação explícita, jamais efeito automático de apagar registro histórico. Política de hard delete definida abaixo.
- Links de Acervo são apenas URL+label de tipo Acervo; arquivos permanecem fora do banco e não são administrados pelo sistema.

### 8.1 Integridade polimórfica no hard delete — B2

- Todas as criações de `source_references` devem validar morph type permitido, existência e autorização do alvo. Em transação, bloquear a linha do alvo (`SELECT ... FOR UPDATE` ou mecanismo equivalente) antes de criar o vínculo; a mesma disciplina vale para exclusões de alvos.
- **Antes de hard delete de alvo elegível**, abrir transação, bloquear a linha do alvo, verificar qualquer `source_references` correspondente a seu alias do morph map + ID, e **bloquear a exclusão se houver pelo menos uma referência**. Se não houver, aplicar também as checagens de FKs e dependências históricas da seção 8.2. A trava compartilhada por criação/exclusão evita corrida entre verificar ausência e adicionar referência.
- Não fazer `DELETE` direto de alvos fora dos fluxos controlados. A FK SQL não consegue garantir integridade do alvo polimórfico sozinha; é uma limitação consciente da V1, protegida pelas ações da aplicação e testes de concorrência pertinentes.

### 8.2 Política explícita de hard delete — B6

**Somente Admin**, exclusivamente para registro criado por engano e mediante confirmação. Registros que representam história válida devem ser **corrigidos** ou preservados; onde disponível, **arquivados**. Qualquer vínculo de `source_references` bloqueia o hard delete do alvo até que a proveniência seja analisada e desvinculada conscientemente. Não apagar vínculos históricos em cascata.

| Registro | Condição para hard delete seguro |
|---|---|
| Agente | Nenhuma participação, membership ou contribuição histórica; nenhuma referência polimórfica; dependências puramente auxiliares (aliases, links e linguagens) só podem ser removidas por ação explícita autorizada |
| Projeto | Nenhuma ocorrência nem contribuição; nenhuma referência polimórfica; links e categorias auxiliares exigem remoção explícita |
| Ocorrência | Nenhuma participação; nenhuma referência polimórfica; lugares/links só podem ser desvinculados explicitamente e após confirmar que não representam histórico válido |
| Participação | Apenas se criada por engano e não referenciada por fonte; remover explicitamente suas seleções de linguagens/funções na mesma transação autorizada; efeito sobre “Quem atravessa” deve ser confirmado |
| Membership / Contribuição | Apenas se criados por engano, sem `source_references`; nunca para apagar relação histórica verdadeira |
| Lugar | Nenhum uso em `occurrence_places`, nenhuma referência polimórfica; não perder histórico de locais |
| Fonte | Nenhuma linha em `source_references`; remover/desvincular referências somente por decisão explícita de curadoria |
| Usuário | Nenhuma referência em `created_by`/`updated_by` ou outras dependências; normalmente **inativar**, preservando autoria |
| Vocabulário | Nenhuma FK usando o valor; somente Admin; não apagar valor que compõe histórico |
| Links / Alias / pivots | Remoção individual permitida conforme papel e regra do contexto; operação de hard delete de registro principal continua exclusivamente Admin |

As verificações são executadas **dentro de transação**; o banco reafirma a proteção por `RESTRICT`. Nenhuma regra de B6 introduz `is_active` nas ocorrências, soft deletes genéricos ou outro status.

### 8.3 Usuários inativos em sessões já abertas — B5

- Bloquear autenticação inicial de `users.is_active = false`.
- **Em toda requisição autenticada do painel**, conferir novamente `is_active`, inclusive quando o usuário já possui sessão válida; caso falso, invalidar a sessão autenticada e negar acesso. Aplicar ao painel Filament e rotas administrativas protegidas, não só ao formulário de login.
- Testar que uma sessão ativa deixa de acessar o painel logo após a inativação do usuário, sem dependência de cron, jobs ou infraestrutura extra.

## 9. UX — Filament

**Menu:** Início; Agentes; Projetos; Ocorrências; Lugares; Fontes; Administração (Admin). Sem Participações, Memberships, Contributions ou pivots como menus normais. Dashboard discreto: ações rápidas, rascunhos, alterações recentes; sem gráficos obrigatórios.

| Tela | Campos centrais | Relações e operações em contexto |
|---|---|---|
| Agentes | Nome, tipo, bio, status, ativo, notas | Aliases, linguagens, links, memberships, participações (histórico), contribuições, fontes |
| Projetos | Nome, descrição, categorias, status, ativo, notas | Ocorrências, contribuições, links, fontes |
| Ocorrências | Projeto obrigatório, nome opcional, formato, datas/horários, descrição, status, notas | Lugares, participações, links, fontes |
| Lugares | Nome, tipo, endereço, cidade/estado/país, status, ativo, notas | Histórico de ocorrências e fontes |
| Fontes | Título, tipo livre, data, referência, notas | Referências para outros registros e notas sobre a relação |

**Cadastros rápidos:** Agente(nome,tipo) → `draft`; Lugar(nome,tipo,cidade) → `draft`; Fonte(título,tipo,referência) sem status; os demais campos se completam na tela integral. Na criação de participação, o agente recém-criado é selecionado automaticamente.

**Participação contextual:** Agente, nome de crédito, data, horários, linguagens, funções, identificação programática, notas, status. Linguagens e funções são seleções independentes. Permitir várias participações do mesmo agente numa ocorrência.

**Busca global simples:** agente nome/alias; projeto nome; ocorrência nome/projeto; lugar nome/cidade; fonte título. Filtros de tipo, status e ativo quando aplicáveis. Mensagens de erro em linguagem do usuário. Relações clicáveis. Confirmação em operações destrutivas. Histórico consultável mesmo para arquivados.

## 10. Segurança, ambientes e deploy

- Login interno por e-mail/senha, sem registro público; usuário não equivale a Agent.
- Laravel sessions, hashing nativo, reset de senha quando configurado corretamente, login throttling e Policies/Gates. Filament com autorização estrita. Bloqueio de usuários inativos na autenticação **e em toda requisição autenticada**, conforme §8.3.
- `.env` diferente por ambiente; segredos nunca no Git; `APP_DEBUG=false` em staging/produção. HTTPS e `public/` como document root seguro. Logs comuns do Laravel, sem observabilidade pesada.
- Ambientes: **local → staging HostGator Plano M → produção HostGator Plano M**. Bancos isolados. Código, migrations e vocabulários são promovidos; dados fictícios não.
- Deploy manual inicialmente via SSH/Composer/Artisan, após validar viabilidade no servidor. Planejar rollback de código via Git; esquema/dados requerem backup e restauração testada.
- Primeiro deploy: validar versões PHP/extensões/MySQL, SSH, Composer, permissões do servidor, URL, HTTPS, login, migrations e seeds. Não assumir que o suporte da HostGator equivale a compatibilidade efetivamente verificada.
- Migrations versionadas são a única forma de evoluir schema. Não rodar `migrate:fresh` em produção. Seeds estruturais idempotentes. Em produção, `migrate --force` e seeds estruturais controlados conforme release.
- Backup fora da hospedagem, periodicidade inicial semanal proposta, versões retidas e backup pré-migração de risco. Procedimento de restauração deve ser testado. Se volume de mudanças crescer, rever frequência.
- Sem cron obrigatório, Docker, Redis, workers permanentes, CI/CD ou serviços adicionais na V1.

## 11. Estratégia de testes e aceite

**Automatizados prioritários:** migrations + seeds idempotentes (duas execuções sem duplicatas, mesmos IDs), criação/cadastro rápido, FKs RESTRICT e relações, múltiplas participações do mesmo agente, distinção Membership/Contribution/Participation, estados draft/verified, RBAC, bloqueio de sessão já aberta após inativação, hard delete seguro, proteção de fonte polimórfica inclusive criação/exclusão concorrentes, ausência de datas artificiais, derivação de Quem atravessa, prevenção de duplicação em pivots.

**UX manual:** pessoa não técnica consegue criar agente, projeto, ocorrência, ligar participação e lugar, buscar registros, complementar um draft, verificar, navegar e arquivar, sem IDs/FKs visíveis.

**Smoke test staging:** login; criar agente, projeto, ocorrência, participação com agente rápido, lugar rápido, link Acervo, fonte; verificar; arquivar; consultar Quem atravessa; testar Admin/Editor/Viewer; logout/login preservando dados; confirmar HTTPS e segurança do diretório público.

**Critério de V1 pronta:** fluxos principais e políticas passam, schema reproduzível e staging íntegro, dados oficiais ainda não importados, backup/restauração testados. G2 é **autorização da implementação**, não declaração de que a aplicação já passou esses testes.

## 12. Limitações e trade-offs aceitos

HostGator compartilhada limita recursos; permissões são 3 papéis fixos; auditoria mínima não guarda versões históricas de campo; proveniência polimórfica tem integridade-alvo garantida pela aplicação; duplicidades são assistidas; busca é convencional; acervo externo; sem integração automática com site/API; não há migração automática de dados legados. Evolução deve seguir necessidade observada, não antecipação especulativa.

## 13. Resultado da resolução dos ajustes B1–B7

Os sete pontos da auditoria pré-G2 foram **resolvidos documentalmente** sem alteração de arquitetura: B1 schema mínimo de vocabulários (§7); B2 integridade de referências polimórficas (§8.1); B3 matriz de FKs/índices e `RESTRICT` (§6.5–6.6); B4 precisão de `source_date` (§8); B5 inativação com sessão existente (§8.3); B6 política de hard delete (§8.2); B7 IDs fixos nos seeds (§7).

**Estado:** especificação candidata a G2, ainda sujeita a revisão/aceite humano. O Codex só recebe o material após aprovação formal do G2. Validações reais da HostGator e smoke test ficam para implementação/staging, como previamente acordado.

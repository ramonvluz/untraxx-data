# UnTraXX Data

Sistema administrativo interno para registrar, relacionar e consultar a história e os dados institucionais da UnTraXX.

**Estado:** implementação e validação local da V1 concluídas; preparação para versionamento. Staging, produção e restauração de backup ainda pendentes. Os resultados da verificação de encerramento estão no [relatório local](LOCAL_CLOSURE_REPORT.md).

## Stack e arquitetura

PHP 8.3+, Laravel 13, Filament 5, Livewire 4 e MySQL/InnoDB com `utf8mb4`. Monólito Laravel com painel em `/admin`, Eloquent, Policies/Gates e Actions nos fluxos que precisam de integridade transacional. Sem API pública, Redis, filas ou sincronização com o site.

As versões PHP estão travadas em [composer.lock](app/composer.lock). A implementação local utiliza PHP 8.3.35, Laravel 13.36.0, Filament 5.10.2 e MySQL 8.4.11. Não é necessário build Node para o painel.

## Funcionalidades da V1

- **Agentes:** outros nomes, linguagens, links, vínculos institucionais e histórico de participações e contribuições.
- **Projetos:** categorias, ocorrências, contribuições no projeto, links e fontes.
- **Ocorrências:** projeto, formato, datas/horários, lugares e participações com funções e linguagens independentes.
- **Lugares:** identificação, endereço e histórico de ocorrências.
- **Fontes:** tipo relacional, referência externa e vínculos de proveniência com notas editáveis e navegação nas duas direções.
- Cadastros rápidos de Agente, Lugar e Fonte; buscas com contexto para homônimos e outros nomes de agentes; filtros por dados existentes.
- Início com pendências de revisão navegáveis, atalhos e alterações recentes. Status dos dados: **Em preenchimento** e **Verificado**.
- Arquivamento onde previsto e exclusão física excepcional protegida por autorização, confirmação, transações e FKs `RESTRICT`.
- Identidade institucional com componentes nativos do Filament, modos claro/escuro e navegação responsiva.

“Quem atravessa” permanece uma regra de consulta derivada de participações → ocorrências → projeto, sem tabela própria e sem aba administrativa.

## Perfis e vocabulários

| Perfil | Permissões |
|---|---|
| Administrador (`admin`) | Cadastros e manutenção do domínio, usuários e vocabulários; exclusão física excepcional quando a integridade permitir. |
| Editor (`editor`) | Criação e edição do domínio, com seleção dos vocabulários existentes; sem administração de usuários/catálogos ou exclusão física de registros principais. |
| Leitor (`viewer`) | Consulta e navegação histórica, sem gravação. |

Contas inativas perdem acesso inclusive em sessões abertas. O último Administrador ativo é protegido; senhas novas exigem pelo menos 12 caracteres.

Há **nove vocabulários**: tipos de agente, linguagens, categorias, formatos de ocorrência, tipos de lugar, funções, tipos de vínculo institucional, tipos de link e tipos de fonte. Administrador pode criar valores no catálogo ou no seletor contextual; o novo valor é selecionado sem limpar o formulário. Editor escolhe valores existentes. Papéis de usuário e Status dos dados são listas fixas.

## Documentação e estrutura

| Caminho | Conteúdo |
|---|---|
| [app/README.md](app/README.md) | Requisitos, instalação, MySQL, ambiente portátil Windows, testes seguros e manutenção. |
| [app/](app/) | Aplicação, migrations, seeds, políticas, views, CSS e testes. |
| [docs/README.md](docs/README.md) | Índice dos documentos normativos e históricos e dos incrementos aprovados. |
| [IMPLEMENTATION_REPORT.md](IMPLEMENTATION_REPORT.md) | Marco histórico das fases A–F. |
| [REFINEMENT_REPORT.md](REFINEMENT_REPORT.md) | Correções de segurança, funcionalidade, UX e identidade visual. |
| [VOCABULARY_REPORT.md](VOCABULARY_REPORT.md) | Nove vocabulários e migration aditiva de Tipos de fonte. |
| [LOCAL_CLOSURE_REPORT.md](LOCAL_CLOSURE_REPORT.md) | Diagnóstico do ambiente, auditoria Git, regressão atual e proposta de commits. |

Comece pelo [procedimento operacional](app/README.md). `.env`, `.env.testing`, ferramentas portáteis, bancos e backups não são distribuídos pelo Git.

## Limitações e próximo ambiente

A V1 não inclui uploads/gestão de mídia, Google Drive API, IA, busca semântica, API pública, importação automática de dados legados ou sincronização com o site. Acervo e fontes usam referências/URLs externas. A auditoria de autoria não mantém versões completas de cada campo. A integridade dos alvos polimórficos exige os fluxos da aplicação; evite SQL direto.

Seeds incluem somente os 69 valores estruturais dos oito catálogos originais; Tipos de fonte é derivado dos dados existentes ou preenchido pelo Administrador. Não há usuários nem registros históricos gerados por seed.

O aceite local não equivale ao aceite de staging previsto no [System Design](docs/UnTraXX_Data_System_Design_V1_Revisado.md). Antes da HostGator Plano M: autorização específica, compatibilidade real, HTTPS, document root `public/`, backup com restauração exercitada e smoke test em banco isolado. Nenhum deploy foi realizado nesta etapa.
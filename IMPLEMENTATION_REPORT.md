# UnTraXX Data V1 — Relatório técnico de implementação local

> Estado documental: Marco histórico da implementação inicial (15/10/2026). Para o estado consolidado e a regressão atual, consulte [LOCAL_CLOSURE_REPORT.md](LOCAL_CLOSURE_REPORT.md) e o [README operacional](app/README.md). As evidências abaixo permanecem vinculadas às respectivas datas.

**Data:** 15/10/2026  
**Escopo:** fases A–F do `UnTraXX_Data_Handoff_Codex_G2.md`. O G2 foi aprovado pelo solicitante. `docs/UnTraXX_Data_System_Design_V1_Revisado.md` foi usado como fonte normativa principal. Os cinco documentos do pacote foram lidos antes da implementação. Nenhum outro projeto foi alterado; não houve publicação remota nem deploy.

## Estado por fase

| Fase | Estado | Entrega e evidência | Pendência |
|---|---|---|---|
| A — Fundação | Concluída localmente | Repositório Git local; Laravel 13.36.0, Filament 5.10.2 e MySQL 8.4.11; painel `/admin`, login e `.env.example`. `composer validate --strict` e `check-platform-reqs` passaram. | Compatibilidade da HostGator será medida na fase G. |
| B — Dados | Concluída | Migrations para `users`, oito vocabulários e domínio, FKs `RESTRICT`, índices e modelos/relacionamentos. IDs prefixados + ULID; 69 valores estruturais com IDs literais estáveis. `migrate:fresh --seed --force` passou no banco local descartável. | Nenhuma carga histórica, por decisão da especificação. |
| C — Autorização | Concluída | Papéis Admin/Editor/Viewer, políticas estritas, comando de criação segura de Admin, bloqueio de login e sessão de usuário inativo. Testes de autorização passaram. | Configurar correio de saída antes de oferecer reset de senha operacional. |
| D — UX principal | Concluída | Cinco recursos Filament, dashboard discreto, administração de usuários/vocabulários, relações em contexto, cadastros rápidos de Agente/Lugar/Fonte, participações, contribuições, links, fontes e busca. Testes Livewire dos fluxos passaram; no navegador local foram conferidos login, dashboard, criação e edição de agente e busca global. | Roteiro humano completo está no README para a curadoria repetir com dados fictícios. |
| E — Integridade e consulta | Concluída | Arquivamento preservando histórico, hard delete Admin transacional com checagens, referências polimórficas com morph map fechado/trava de alvo, consulta derivada “Quem atravessa”, validação de datas e duplicatas. Teste com duas conexões MySQL confirmou contenção na mesma trava de linha. | Evitar SQL direto para alvos polimórficos, limitação aceita no design. |
| F — Qualidade local | Concluída | Suíte MySQL: **23 testes, 23 aprovados, 186 asserções**; Pint aplicado; 50 rotas do painel listadas; reconstrução limpa do banco local demonstrada. README operacional criado. | Smoke test de staging, backup/restauração real e validação da HostGator dependem da fase G autorizada. |

## Validações executadas

| Comando/verificação | Resultado real |
|---|---|
| `composer validate --strict` | Passou: `composer.json is valid`. |
| `composer check-platform-reqs` | Passou para PHP 8.3.35 e extensões exigidas pelos pacotes instalados. `php -m` confirmou `intl`, `mbstring`, `pdo_mysql`, `openssl`, `curl`, `fileinfo`, `zip`. |
| `vendor/bin/pint` | Executado; correções de formatação aplicadas. |
| `php artisan route:list --path=admin` | Passou; 50 rotas do painel. Uma tentativa anterior com `--compact` falhou porque a opção não existe nesta versão; o comando correto passou. |
| `php artisan test` | Passou: **23/23 testes, 186 asserções**, duração reportada de 18,747 s. Banco MySQL de testes isolado. |
| `php artisan migrate:fresh --seed --force` | Passou no banco local descartável: três migrations e `VocabularySeeder`. Removidos o Admin e o agente fictícios usados no smoke visual. |
| Navegador local | Login, dashboard, formulário de Agente, criação de um Agente fictício, ação Editar e pesquisa global funcionando. Corrigidos dois textos `pt_BR` ausentes do Filament observados na interface. |

O banco local de desenvolvimento foi reconstruído ao final com apenas os vocabulários estruturais; não foi preservada conta Admin de teste nem dado histórico fictício. O banco de testes é separado e tratado como descartável. A aplicação é executável localmente seguindo `app/README.md`; o processo temporário de PHP/MySQL usado durante a validação não é um serviço instalado no Windows.

## Decisões de implementação

- O schema físico aprovado foi mantido, inclusive o vocabulário mínimo sem timestamps/status, todos os FKs `RESTRICT` e a ausência de entidades de mídia.
- Seeders não geram IDs novos nem sobrescrevem nomes renomeados por Admin. O Admin inicial é criado interativamente por `untraxx:create-admin`, nunca por seeder com senha fixa.
- Datas desconhecidas permanecem `NULL`; a orientação sobre ano parcial de fontes está na interface e no README.
- Sem Redis, worker, cron, API pública, sincronização do site ou importação automática. Filament usa assets próprios publicados no processo Composer; nenhum build Node é exigido para este painel.
- `.env` e `.env.testing` estão ignorados pelo Git. Credenciais locais da instalação de teste não foram incluídas no repositório.

## Limitações e condições para iniciar o staging

**Não houve staging nem produção nesta entrega.** Antes da fase G, obter autorização específica e verificar no Plano M: PHP/extensões, MySQL/InnoDB/`utf8mb4`, SSH, Composer/Artisan, permissões de diretórios, document root exclusivo em `public/`, HTTPS, assets Filament, `APP_DEBUG=false`, banco isolado e correio se reset de senha for usado. Preparar backup fora da hospedagem e executar restauração de teste antes de dados oficiais. Repetir o roteiro humano e smoke test completo com dados fictícios em staging, inclusive Admin/Editor/Viewer, arquivamento, proveniência e sessão inativa. Não promover dados fictícios para produção.

O aceite de G2 autoriza a implementação local; o critério de “V1 pronta” do System Design inclui staging íntegro e backup/restauração, ainda não realizados.

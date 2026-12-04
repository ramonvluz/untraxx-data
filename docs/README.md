# Documentação do UnTraXX Data

## Referência aprovada

O pacote G2 permanece preservado nos nomes e conteúdos originais. O [System Design V1 revisado](UnTraXX_Data_System_Design_V1_Revisado.md) é a fonte normativa principal; o [handoff G2](UnTraXX_Data_Handoff_Codex_G2.md) descreve a execução inicial.

- [Discovery consolidado](UnTraXX_Data_Handoff_Discovery_00_01.txt): contexto e decisões anteriores.
- [Ajustes da auditoria resolvidos](UnTraXX_Data_Auditoria_Ajustes_Resolvidos.md): resoluções pré-implementação.
- [Parecer final G2](UnTraXX_Data_Parecer_Final_G2.md): parecer do pacote de entrada.

Os textos preservam o estado documental de sua elaboração, inclusive referências a aceite ainda pendente naquele momento. A implementação foi autorizada posteriormente pelo solicitante.

## Incrementos e histórico da implementação

Os relatórios continuam na raiz para preservar caminhos existentes:

| Documento | Abrangência |
|---|---|
| [IMPLEMENTATION_REPORT.md](../IMPLEMENTATION_REPORT.md) | Marco inicial A–F de 15/10/2026: 23 testes e 186 asserções. |
| [REFINEMENT_REPORT.md](../REFINEMENT_REPORT.md) | Quatro fases de correções e refinamentos, seguidas da identidade institucional. |
| [VOCABULARY_REPORT.md](../VOCABULARY_REPORT.md) | Incremento aprovado de 02/12/2026: nove vocabulários, migration aditiva e 63 testes / 872 asserções. |
| [LOCAL_CLOSURE_REPORT.md](../LOCAL_CLOSURE_REPORT.md) | Preparação de encerramento de 04/12/2026: revisão documental, PHP, auditoria Git, regressão e proposta de commits. |

A solicitação posterior de padronização autorizou substituir o tipo livre de Fonte pelo nono catálogo relacional. O texto legado foi mantido; a extensão e a migration são documentadas no relatório de vocabulários, sem reescrever o System Design aprovado.

A interface atual também utiliza Status dos dados, Outros nomes e Contribuições no projeto. “Quem atravessa” permanece na regra de domínio, sem a antiga aba administrativa. Os relatórios de cada marco não constituem uma descrição atualizada automática dos incrementos posteriores.

## Operação atual

Consulte o [README principal](../README.md) para escopo e permissões e o [README operacional](../app/README.md) para instalação, MySQL, PHP portátil, testes seguros, migrations e cuidados com dados. Staging, produção e teste de restauração ainda exigem trabalho e autorização específicos.
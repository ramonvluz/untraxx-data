# UnTraXX Data — Fechamento dos ajustes de auditoria B1–B7

**Data:** 15/10/2026  
**Documento analisado:** System Design V1 (consolidação da etapa 01)  
**Status:** 7 ajustes **resolvidos na especificação**; **G2 ainda depende da aprovação do responsável**. Nenhuma implementação ou validação de hospedagem foi executada.

| Ajuste | Decisão adotada | Referência no System Design revisado |
|---|---|---|
| B1 — Schema dos vocabulários | Apenas `id VARCHAR(30)` PK prefixado+ULID e `name VARCHAR(160)` NOT NULL UNIQUE. Sem `is_active` ou campos adicionais | §7 |
| B2 — Fontes polimórficas | Referência bloqueia hard delete do alvo; criar referência e excluir alvo com transação/lock na linha-alvo, checagem de tipo/existência/autorização | §8.1 |
| B3 — FKs/índices | Todas as FKs físicas: `ON DELETE RESTRICT`, `ON UPDATE RESTRICT`; matriz por tabela; índices mínimos explícitos; sem cascatas | §§6.5–6.6 |
| B4 — Datas somente anuais | `source_date` só contém data real completa; ano isolado em `notes`, data NULL; nunca fabricar dia e mês | §8 |
| B5 — Usuário inativo | Negar novo login e, em toda requisição autenticada, invalidar sessão de usuário inativado | §8.3 |
| B6 — Hard delete | Admin, engano comprovado, sem dependências históricas/proveniência; auxiliares removidos explicitamente sob transação; preferir correção/arquivo | §8.2 |
| B7 — Seed idempotente | IDs prefixados + ULID fixos, versionados; inserção idempotente sem regenerar IDs nem sobrescrever renomeações feitas no painel | §7 |

## Conferência de coerência

- Preservadas as 8 tabelas de vocabulários, **sem `media_types`**.
- Mantidos `draft` e `verified` sem workflow novo.
- Mantida a identidade canônica AGT/PRJ/OCC/PAR etc.; nenhuma dupla PK.
- Mantida a proveniência por `source_references` com Morph Map fechado.
- Mantidos apenas os estados `is_active` já aprovados para Agente, Projeto, Lugar e Usuário.
- Nenhuma integração Drive, automação de site, API pública, Docker, filas ou infraestrutura adicional.
- HostGator Plano M continua sendo o alvo de staging/produção; verificações técnicas específicas ficam para essa fase.

## Gate

**B1–B7: fechados para a documentação.** O arquivo revisado pode passar por revisão final de aceite do G2. **G2 não foi aprovado automaticamente** e não houve envio ao Codex.

# Próximos passos

O sistema está completo para uma oficina pequena. Estas são as evoluções mais pedidas, em ordem do que mais costuma valer a pena. Cada uma diz **onde** o código encaixa.

| Evolução | Por que importa | Por onde começar |
|---|---|---|
| **Pagamento e financeiro** | A oficina quer saber o que recebeu, não só o que faturou | Tabela `pagamentos` ligada à ordem; o `MudarStatus` ao concluir pode abrir a cobrança |
| **Quem fez cada serviço** | Hoje a ordem sabe a equipe, não quem fez cada item; comissão e produtividade pedem isso | Coluna `mecanico_id` em `itens_os`, escolhida entre a equipe da ordem (`$ordem->equipe()`) |
| **Movimentação de estoque** | Hoje o estoque só baixa e volta; falta entrada de compra e histórico | Tabela `movimentacoes_estoque`; `ItensDaOrdem` passa a gravar uma linha em vez de só mudar o número |
| **Aviso por WhatsApp** | O cliente lê WhatsApp, não e-mail | Trocar a `Notification` da aula 55 por um canal novo; a fila já existe |
| **Fotos na ordem** | Provar o estado do carro na entrada | Reaproveitar o upload de veículos (aula 37) numa tabela `anexos` |
| **Assinatura do cliente** | Autorizar o orçamento sem papel | Link assinado (`URL::signedRoute`) enviado por e-mail |
| **API e aplicativo** | App do mecânico | Sanctum + rotas `api/*`; as Policies e `MudarStatus` já servem |
| **Várias oficinas (SaaS)** | Vender como assinatura | `oficina_id` em tudo e um *global scope*: é a mudança mais profunda, planeje antes |
| **Monitoramento** | Saber que caiu antes do cliente | Um serviço de ping na rota `/up`, e o log diário já configurado |

## Antes de qualquer uma delas

1. Escreva o teste que descreve o que você quer.
2. Rode `composer verificar` e deixe tudo verde.
3. Revise com as 18 perguntas de `docs/revisao-de-codigo.md`, inclusive o que uma IA escreveu.

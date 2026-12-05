# A oficina: o problema e as entidades

## A história

Um cliente chega à oficina com um veículo. A atendente abre uma **ordem de serviço (OS)**,
indica o mecânico responsável e lança os **serviços** e as **peças**. O mecânico executa,
o status muda, e no fim o cliente recebe o veículo e o valor total.

## Substantivos que viram entidades

| Entidade | O que guarda |
|---|---|
| Usuário | quem acessa o sistema |
| Perfil | o papel: administrador, mecânico, cliente |
| Cliente | usuário que leva veículos à oficina |
| Mecânico | usuário que executa ordens |
| Especialidade | área principal do mecânico |
| Habilidade | o que o mecânico sabe fazer |
| Marca e modelo | classificação do veículo |
| Veículo | o carro ou a moto do cliente |
| Serviço | item do catálogo: serviço ou peça |
| Ordem de serviço | o atendimento de um veículo |
| Item da OS | um serviço ou peça lançado numa ordem |
| Histórico de status | quem mudou o quê, e quando |

## Regras do negócio

1. Um usuário pode ter **vários perfis** (um mecânico também pode ser cliente).
2. Um cliente pode ter vários veículos.
3. Cada veículo tem uma placa única.
4. Um mecânico tem uma especialidade e várias habilidades.
5. Uma OS pertence a um veículo, um cliente e um mecânico responsável.
6. Uma OS tem vários itens.
7. O preço do item fica **gravado na OS**: mudar o catálogo não muda ordens antigas.
8. Status possíveis: pendente, em andamento, concluída, cancelada.
9. Nada importante é apagado de verdade: usamos exclusão lógica.

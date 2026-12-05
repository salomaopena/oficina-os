# Modelo de dados

```mermaid
erDiagram
    users ||--o{ perfil_user : tem
    perfis ||--o{ perfil_user : atribuido
    users ||--o| clientes : "pode ser"
    users ||--o| mecanicos : "pode ser"
    especialidades ||--o{ mecanicos : classifica
    mecanicos ||--o{ habilidade_mecanico : possui
    habilidades ||--o{ habilidade_mecanico : listada
    marcas ||--o{ modelos : tem
    clientes ||--o{ veiculos : possui
    modelos ||--o{ veiculos : classifica
    veiculos ||--o{ ordens_servico : recebe
    clientes ||--o{ ordens_servico : solicita
    mecanicos ||--o{ ordens_servico : executa
    ordens_servico ||--o{ itens_os : contem
    servicos ||--o{ itens_os : lancado
    ordens_servico ||--o{ historico_status : registra
    users |o--o{ historico_status : alterou
```

## O que corrigimos do banco antigo

| Antes | Agora | Por quê |
|---|---|---|
| `uid`, `unome`, `usenha` | `id`, `name`, `password` | convenções do Laravel: menos configuração |
| `cliente.cli_uid` como chave | `clientes.id` + `user_id` único | cada tabela com a sua chave |
| `mecanico.especialidade_id` sem chave estrangeira | com chave estrangeira | o banco impede referências quebradas |
| `ordens_servico.usuario_id` apontava para usuário | `mecanico_id` aponta para mecânico | só mecânico pode ser responsável |
| `nivel` na especialidade | `nivel` no mecânico | o nível é da pessoa, não da área |
| habilidade repetível por mecânico | chave composta | sem duplicados |
| tabela `tipo_servico` com 2 linhas fixas | enum no PHP | valores que só mudam com código |
| `estoque = 9999` para serviços | `estoque` nulo | nulo significa "não se aplica" |
| `ENUM` no banco | texto + enum no PHP | mudar status não exige alterar a tabela |
| tabela `remember_tokens` | coluna `remember_token` | o Laravel já resolve |
| sem histórico | `historico_status` | saber quem mudou e quando |

## Uma repetição proposital

`ordens_servico.cliente_id` pode parecer redundante, já que o veículo tem dono.
Mas veículos são vendidos: a ordem precisa lembrar **quem era o cliente naquele dia**.
O mesmo vale para `itens_os.preco_unitario`.

## Fica para depois

As tabelas do menu dinâmico (`menus` e `menu_perfil`) entram no módulo 4, na aula 30.

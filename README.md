# Oficina OS

Sistema de **ordens de serviço para oficinas mecânicas**, feito passo a passo no curso *Laravel na Prática*.
Cada aula do curso é uma *tag* deste repositório (`aula-09` … `aula-64`): `git checkout aula-37` mostra o projeto exatamente como estava no fim daquela aula.

## O que ele faz

- **Ordens de serviço** com itens (serviços e peças), estoque que baixa e volta sozinho, totais automáticos e histórico de status.
- **Vários mecânicos por ordem**: um responsável e, se o carro pedir, especialistas de apoio. Todos veem a ordem e mudam o status.
- **Quadro Kanban** para arrastar a ordem entre os status, e **PDF** da ordem para imprimir.
- **Quatro perfis**: Administrador, Atendente, Mecânico e Cliente. Cada um vê e faz só o que lhe cabe.
- Cadastros (clientes, veículos, marcas, modelos, serviços, mecânicos), lixeira, relatórios por período com CSV e gráficos.
- E-mail ao cliente quando o carro fica pronto, enviado em segundo plano (fila).

## Tecnologias

Laravel 13 · PHP 8.3+ · MySQL/MariaDB · Bootstrap 5 · Font Awesome · Vite · Chart.js · SortableJS · DomPDF · Pest

## Instalação para desenvolver

Precisa de PHP 8.3+, Composer, Node.js 20.19+ (ou 22+) e um MySQL/MariaDB (o XAMPP serve).

```powershell
git clone <endereço-do-repositório> oficina-os
cd oficina-os
composer setup          # instala tudo, cria o .env e a chave
```

Crie o banco `oficina_os` e ajuste `DB_*` no `.env`. Depois:

```powershell
php artisan migrate:fresh --seed   # tabelas + contas de teste + dados de exemplo
composer dev                       # servidor, fila e Vite juntos
```

Contas de teste (senha de todas: `password`): `admin@oficina.test`, `atendente@oficina.test`, `mecanico@oficina.test`, `cliente@oficina.test`.

## Qualidade

```powershell
composer verificar   # estilo (Pint) + todos os testes (Pest)
```

A lista de perguntas para revisar qualquer mudança está em [docs/revisao-de-codigo.md](docs/revisao-de-codigo.md).

## Colocando no ar

1. Copie `.env.production.example` para `.env` no servidor e preencha.
2. `php artisan oficina:criar-admin` cria o primeiro administrador (nenhuma senha conhecida vai para produção).
3. `php artisan oficina:verificar` diz o que ainda falta antes de ligar.
4. Os arquivos da pasta [deploy/](deploy/) (Nginx, fila, cron e script de publicação) estão explicados nas aulas 61 e 62.
5. `php artisan oficina:backup` copia o banco; já está agendado para as 02:00.

| Comando | Para quê |
|---|---|
| `php artisan oficina:criar-admin` | Cria o primeiro administrador, perguntando a senha |
| `php artisan oficina:verificar` | Confere a configuração de produção |
| `php artisan oficina:backup` | Copia o banco comprimido e apaga as cópias antigas |
| `php artisan oficina:backup-conferir` | Restaura a cópia mais recente num banco descartável e confere (agendado aos domingos, 03:30) |
| `php artisan oficina:reaplicar-esquecidos` | Depois de restaurar uma cópia antiga: anonimiza de novo quem já tinha pedido para ser esquecido |
| `php artisan oficina:reiniciar-demo` | **Apaga tudo** e recria os dados de demonstração (só com `OFICINA_DEMO=true`) |

## Documentação

- [Modelo de dados](docs/modelo-dados.md)
- [Domínio: status, perfis e regras](docs/dominio.md)
- [Revisão de código](docs/revisao-de-codigo.md)
- [Próximos passos](docs/proximos-passos.md)

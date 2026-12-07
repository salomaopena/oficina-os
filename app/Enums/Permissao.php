<?php

namespace App\Enums;

/**
 * O catálogo de privilégios. O perfil dá um conjunto padrão; o administrador
 * pode conceder ou retirar privilégios de uma pessoa, um a um.
 *
 * O perfil continua decidindo QUAIS DADOS a pessoa enxerga (o mecânico só vê as
 * suas ordens, o cliente só os seus carros). O privilégio decide o QUE ela pode FAZER.
 */
enum Permissao: string
{
    case ClientesVer = 'clientes.ver';
    case ClientesCriar = 'clientes.criar';
    case ClientesEditar = 'clientes.editar';
    case ClientesExcluir = 'clientes.excluir';

    case VeiculosVer = 'veiculos.ver';
    case VeiculosCriar = 'veiculos.criar';
    case VeiculosEditar = 'veiculos.editar';
    case VeiculosExcluir = 'veiculos.excluir';

    case MarcasGerir = 'marcas.gerir';
    case ModelosGerir = 'modelos.gerir';

    case OrdensCriar = 'ordens.criar';
    case OrdensEditar = 'ordens.editar';
    case PagamentosReceber = 'pagamentos.receber';
    case PagamentosEstornar = 'pagamentos.estornar';
    case FotosEnviar = 'fotos.enviar';
    case FotosExcluir = 'fotos.excluir';
    case OrcamentosEnviar = 'orcamentos.enviar';

    case AgendaVer = 'agenda.ver';
    case AgendaGerir = 'agenda.gerir';

    case ServicosGerir = 'servicos.gerir';
    case EstoqueGerir = 'estoque.gerir';
    case MecanicosGerir = 'mecanicos.gerir';

    case RelatoriosVer = 'relatorios.ver';
    case ReceberVer = 'receber.ver';
    case LixeiraGerir = 'lixeira.gerir';
    case AvaliacoesVer = 'avaliacoes.ver';
    case AuditoriaVer = 'auditoria.ver';
    case DadosGerir = 'dados.gerir';

    public function nome(): string
    {
        return match ($this) {
            self::ClientesVer => 'Ver clientes',
            self::ClientesCriar => 'Cadastrar clientes',
            self::ClientesEditar => 'Editar clientes',
            self::ClientesExcluir => 'Excluir clientes',
            self::VeiculosVer => 'Ver veículos',
            self::VeiculosCriar => 'Cadastrar veículos',
            self::VeiculosEditar => 'Editar veículos',
            self::VeiculosExcluir => 'Excluir veículos',
            self::MarcasGerir => 'Gerir marcas',
            self::ModelosGerir => 'Gerir modelos',
            self::OrdensCriar => 'Abrir ordens de serviço',
            self::OrdensEditar => 'Editar ordens e lançar itens',
            self::PagamentosReceber => 'Registrar pagamentos',
            self::PagamentosEstornar => 'Estornar pagamentos',
            self::FotosEnviar => 'Enviar fotos para a ordem',
            self::FotosExcluir => 'Excluir fotos da ordem',
            self::OrcamentosEnviar => 'Enviar orçamento para o cliente aprovar',
            self::AgendaVer => 'Ver a agenda de horários',
            self::AgendaGerir => 'Marcar, cancelar e dar baixa na agenda',
            self::ServicosGerir => 'Gerir serviços e peças',
            self::EstoqueGerir => 'Gerir o estoque',
            self::MecanicosGerir => 'Gerir mecânicos, especialidades e habilidades',
            self::RelatoriosVer => 'Ver relatórios e faturamento',
            self::ReceberVer => 'Ver contas a receber',
            self::LixeiraGerir => 'Restaurar itens da lixeira',
            self::AvaliacoesVer => 'Ver as avaliações dos clientes',
            self::AuditoriaVer => 'Ver a trilha de auditoria',
            self::DadosGerir => 'Exportar e anonimizar os dados de clientes',
        };
    }

    public function grupo(): string
    {
        return match ($this) {
            self::ClientesVer, self::ClientesCriar, self::ClientesEditar, self::ClientesExcluir => 'Clientes',
            self::VeiculosVer, self::VeiculosCriar, self::VeiculosEditar, self::VeiculosExcluir => 'Veículos',
            self::MarcasGerir, self::ModelosGerir => 'Marcas e modelos',
            self::OrdensCriar, self::OrdensEditar, self::PagamentosReceber, self::PagamentosEstornar,
            self::FotosEnviar, self::FotosExcluir, self::OrcamentosEnviar => 'Ordens e atendimento',
            self::AgendaVer, self::AgendaGerir => 'Agenda',
            self::ServicosGerir, self::EstoqueGerir, self::MecanicosGerir => 'Catálogo e equipe',
            self::RelatoriosVer, self::ReceberVer, self::LixeiraGerir, self::AvaliacoesVer, self::AuditoriaVer, self::DadosGerir => 'Administração',
        };
    }

    /** Os perfis que já nascem com este privilégio. */
    public function padrao(): array
    {
        $admin = [CodigoPerfil::Admin];
        $equipe = [CodigoPerfil::Admin, CodigoPerfil::Atendente];

        return match ($this) {
            self::ClientesVer, self::ClientesCriar, self::ClientesEditar, self::ClientesExcluir,
            self::VeiculosCriar, self::VeiculosEditar, self::VeiculosExcluir,
            self::MarcasGerir, self::ModelosGerir,
            self::OrdensCriar, self::OrdensEditar, self::PagamentosReceber, self::OrcamentosEnviar,
            self::AgendaGerir => $equipe,
            // O mecânico olha a agenda para saber o que vem aí; quem marca é a recepção.
            self::AgendaVer => [...$equipe, CodigoPerfil::Mecanico],
            self::VeiculosVer => [...$equipe, CodigoPerfil::Cliente],
            // O mecânico fotografa o que encontra: o privilégio abre a ação, a ordem dele limita onde.
            self::FotosEnviar => [...$equipe, CodigoPerfil::Mecanico],
            default => $admin,
        };
    }

    /** @return array<string, list<self>> os privilégios por grupo, na ordem da tela */
    public static function porGrupo(): array
    {
        $grupos = [];

        foreach (self::cases() as $permissao) {
            $grupos[$permissao->grupo()][] = $permissao;
        }

        return $grupos;
    }

    /** Os privilégios que um conjunto de perfis dá, sem contar os ajustes da pessoa. */
    public static function padraoDosPerfis(iterable $codigos): array
    {
        $codigos = collect($codigos)->map(fn ($c) => $c instanceof CodigoPerfil ? $c->value : $c);

        return array_values(array_filter(
            self::cases(),
            fn (self $p) => $codigos->intersect(array_column($p->padrao(), 'value'))->isNotEmpty()
        ));
    }
}

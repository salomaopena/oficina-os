<?php

namespace App\Models;

use App\Enums\CodigoPerfil;
use App\Enums\Permissao;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\TemCodigoNaUrl;
use App\Support\Telefone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'telefone', 'endereco', 'avatar', 'ativo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditavel, HasFactory, Notifiable, SoftDeletes, TemCodigoNaUrl;

    public function entidadeDaTrilha(): string
    {
        return 'usuario';
    }

    /** Dado pessoal: a trilha registra QUE mudou, não o valor. */
    public function auditaValores(): bool
    {
        return false;
    }

    public function camposForaDaTrilha(): array
    {
        // Muda a cada entrada no sistema: encheria a trilha de linhas sem história.
        return ['ultimo_acesso_em'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
            'aviso_whatsapp_em' => 'datetime',
            'lembretes_revisao_em' => 'datetime',
            'anonimizado_em' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // O "sim" valia para AQUELE número. Mudou o telefone, a pessoa precisa aceitar de novo.
        static::saving(function (User $usuario) {
            if ($usuario->isDirty('telefone') && $usuario->aviso_whatsapp_em !== null && ! $usuario->isDirty('aviso_whatsapp_em')) {
                $usuario->aviso_whatsapp_em = null;
            }
        });
    }

    /** O número para o WhatsApp, só se a pessoa aceitou e o telefone serve. Senão, null: não se envia. */
    public function numeroWhatsApp(): ?string
    {
        return $this->aviso_whatsapp_em === null ? null : Telefone::paraWhatsApp($this->telefone);
    }

    /** Os nomes sem o tratamento: "Dr. Ana Souza" vira ["Ana", "Souza"]. */
    private function nomes(): Collection
    {
        return Str::of($this->name)
            ->replaceMatches('/^(Sr|Sra|Srta|Dr|Dra)\.\s+/u', '')
            ->explode(' ')
            ->filter()
            ->values();
    }

    /** "Dr. Ana Souza" vira "Ana": o que cabe numa saudação. */
    protected function primeiroNome(): Attribute
    {
        return Attribute::get(fn () => (string) $this->nomes()->first());
    }

    /** "João Mecânico" vira "JM": o que aparece no lugar da foto. */
    protected function iniciais(): Attribute
    {
        return Attribute::get(function () {
            $nomes = $this->nomes();

            $letras = Str::substr((string) $nomes->first(), 0, 1)
                .($nomes->count() > 1 ? Str::substr($nomes->last(), 0, 1) : '');

            return Str::upper($letras);
        });
    }

    /** Procura no nome ou no e-mail. */
    #[Scope]
    protected function busca(Builder $query, ?string $termo): void
    {
        // Os parênteses (a função) impedem que o orWhere "escape" dos outros filtros.
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $q) => $q->where('name', 'like', "%{$termo}%")->orWhere('email', 'like', "%{$termo}%")
        ));
    }

    public function perfis(): BelongsToMany
    {
        return $this->belongsToMany(Perfil::class)
            ->withPivot('inicio', 'fim')
            ->withTimestamps();
    }

    public function cliente(): HasOne
    {
        return $this->hasOne(Cliente::class);
    }

    public function mecanico(): HasOne
    {
        return $this->hasOne(Mecanico::class);
    }

    /** Só os vínculos que valem hoje (já começaram e não terminaram). */
    public function perfisEmVigor(): BelongsToMany
    {
        return $this->perfis()
            ->wherePivot('inicio', '<=', today())
            ->where(fn ($q) => $q->whereNull('perfil_user.fim')->orWhere('perfil_user.fim', '>=', today()));
    }

    /** Apaga as sessões abertas desta conta (SESSION_DRIVER=database) e o "lembrar-me". */
    public function encerrarSessoes(?string $manter = null): void
    {
        DB::table(config('session.table'))
            ->where('user_id', $this->id)
            ->when($manter, fn ($q) => $q->where('id', '!=', $manter))
            ->delete();

        $this->forceFill(['remember_token' => Str::random(60)])->save();
    }

    /** Códigos dos perfis em vigor hoje. O once() consulta o banco uma vez só. */
    public function codigosDePerfil(): Collection
    {
        return once(fn () => $this->perfisEmVigor()->pluck('codigo'));
    }

    /** O usuário tem ao menos um destes perfis? */
    public function temPerfil(CodigoPerfil ...$perfis): bool
    {
        return $this->codigosDePerfil()
            ->intersect(array_column($perfis, 'value'))
            ->isNotEmpty();
    }

    /** O que o administrador deu a mais, ou tirou, só desta pessoa. */
    public function ajustesDePermissao(): HasMany
    {
        return $this->hasMany(AjustePermissao::class);
    }

    /** Os privilégios que os perfis em vigor dão, antes de qualquer ajuste. */
    public function permissoesDoPerfil(): array
    {
        return Permissao::padraoDosPerfis($this->codigosDePerfil());
    }

    /**
     * Os privilégios de verdade: o padrão do perfil, mais o que foi concedido, menos o que foi retirado.
     * O administrador tem todos e não perde nenhum (ninguém se tranca do lado de fora).
     *
     * @return Collection<int, string>
     */
    public function permissoes(): Collection
    {
        return once(function () {
            if ($this->temPerfil(CodigoPerfil::Admin)) {
                return collect(Permissao::cases())->pluck('value');
            }

            $ajustes = $this->ajustesDePermissao()->pluck('concedida', 'permissao');

            return collect($this->permissoesDoPerfil())->pluck('value')
                ->merge($ajustes->filter()->keys())
                ->diff($ajustes->reject()->keys())
                ->values();
        });
    }

    /** Tem ao menos um destes privilégios? */
    public function pode(Permissao ...$permissoes): bool
    {
        return $this->permissoes()->intersect(array_column($permissoes, 'value'))->isNotEmpty();
    }

    /** Administradores e atendentes enxergam a oficina inteira. */
    public function ehDaEquipe(): bool
    {
        return $this->temPerfil(CodigoPerfil::Admin, CodigoPerfil::Atendente);
    }
}

<?php

namespace App\Models;

use App\Enums\CodigoPerfil;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
    use HasFactory, Notifiable, SoftDeletes;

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
        ];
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

    /** Administradores e atendentes enxergam a oficina inteira. */
    public function ehDaEquipe(): bool
    {
        return $this->temPerfil(CodigoPerfil::Admin, CodigoPerfil::Atendente);
    }
}

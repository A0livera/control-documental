<?php

namespace App\Models;

use App\Enums\EstadoVersion;
use App\Enums\TipoDocumento;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['codigo', 'tipo', 'consecutivo', 'titulo', 'area', 'revisar_en', 'retirado_en'])]
class Documento extends Model
{
    protected function casts(): array
    {
        return [
            'tipo' => TipoDocumento::class,
            'revisar_en' => 'immutable_date',
            'retirado_en' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<Version, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(Version::class)->orderByDesc('numero');
    }

    /** @return HasOne<Version, $this> */
    public function vigente(): HasOne
    {
        return $this->hasOne(Version::class)->where('estado', EstadoVersion::Vigente);
    }

    /** @return HasOne<Version, $this> */
    public function abierta(): HasOne
    {
        return $this->hasOne(Version::class)->whereIn('estado', EstadoVersion::ABIERTAS);
    }

    /** @return HasMany<Evento, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(Evento::class)->orderByDesc('id');
    }

    /** @return HasOne<Evento, $this> */
    public function ultimoEvento(): HasOne
    {
        return $this->hasOne(Evento::class)->latestOfMany();
    }

    /** Quien solo lee ve únicamente los documentos con una versión vigente. */
    public function scopeVisiblesPara(Builder $consulta, User $usuario): void
    {
        $consulta->unless($usuario->rol->puedeRedactar(), fn (Builder $c) => $c->whereHas('vigente'));
    }

    public function scopePorRevisar(Builder $consulta): void
    {
        $consulta->whereNull('retirado_en')->whereDate('revisar_en', '<=', today());
    }

    public function estaRetirado(): bool
    {
        return $this->retirado_en !== null;
    }

    public function debeRevisarse(): bool
    {
        return ! $this->estaRetirado() && $this->revisar_en?->lte(today());
    }
}

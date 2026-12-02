<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Usuario extends Model
{
    protected $table = 'usuario';

    protected $primaryKey = 'id_usuario';

    public $timestamps = false;

    protected $fillable = [
        'matricula',
        'nome_completo',
        'id_categoria',
        'id_bairro',
        'endereco',
        'cep',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaUsuario::class, 'id_categoria', 'id_categoria');
    }

    public function bairro(): BelongsTo
    {
        return $this->belongsTo(Bairro::class, 'id_bairro', 'id_bairro');
    }

    public function carteira(): HasOne
    {
        return $this->hasOne(CarteiraDigital::class, 'id_usuario', 'id_usuario');
    }

    public function acesso(): HasOne
    {
        return $this->hasOne(ContaAcesso::class, 'id_usuario', 'id_usuario');
    }

    public function itensFila(): HasMany
    {
        return $this->hasMany(ItensFila::class, 'id_usuario', 'id_usuario');
    }

    public function refeicoes(): HasMany
    {
        return $this->hasMany(Refeicao::class, 'id_usuario', 'id_usuario');
    }

    /** Entrada ativa (em espera ou atendendo) feita hoje. */
    public function filaDeHoje(): ?ItensFila
    {
        return $this->itensFila()
            ->whereIn('situacao', ['em espera', 'atendendo'])
            ->whereDate('horario_inscricao', today())
            ->first();
    }

    /** A próxima refeição principal neste turno, hoje, sai a preço de visitante? */
    public function pagaVisitanteHoje(string $turno): bool
    {
        return (bool) DB::selectOne(
            'SELECT fn_paga_visitante(?, CURDATE(), ?) AS paga',
            [$this->id_usuario, $turno]
        )->paga;
    }

    public function scopeBusca(Builder $query, ?string $termo): Builder
    {
        return $query->when($termo, fn (Builder $q) => $q->where(fn (Builder $w) => $w
            ->where('nome_completo', 'like', '%'.addcslashes($termo, '%_\\').'%')
            ->orWhere('matricula', 'like', addcslashes($termo, '%_\\').'%')));
    }
}

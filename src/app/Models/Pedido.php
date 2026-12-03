<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\FiltraPorAcceso;
use App\Models\PushSubscription;

/**
 * Class Pedido
 * 
 * @property int $id
 * @property int $local_id
 * @property int|null $cliente_id
 * @property int|null $trabajador_caja_id
 * @property string $codigo_pedido
 * @property string|null $codigo_qr
 * @property string|null $imagen_qr
 * @property Carbon|null $fecha_expira_qr
 * @property string $tipo
 * @property string $estado
 * @property Carbon $fecha_pedido
 * @property int|null $tiempo_preparacion_estimado
 * @property int|null $tiempo_preparacion_real
 * @property float|null $total
 * @property string|null $notas
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $deleted_at
 * 
 * @property Cliente|null $cliente
 * @property Locale $locale
 * @property Trabajadore|null $trabajadore
 * @property Collection|DetallePedido[] $detalle_pedidos
 * @property Collection|HistorialEstado[] $historial_estados
 * @property Collection|Notificacione[] $notificaciones
 *
 * @package App\Models
 */
class Pedido extends Model
{
	use SoftDeletes, FiltraPorAcceso;

	protected $table = 'pedidos';

	protected $casts = [
		'local_id' => 'int',
		'cliente_id' => 'int',
		'trabajador_caja_id' => 'int',
		'fecha_expira_qr' => 'datetime',
		'fecha_pedido' => 'datetime',
		'fecha_operativa' => 'date',
		'fecha_notificacion_cliente' => 'datetime',
		'tiempo_preparacion_estimado' => 'int',
		'tiempo_preparacion_real' => 'int',
		'total' => 'float'
	];

	protected $fillable = [
		'local_id',
		'cliente_id',
		'trabajador_caja_id',
		'codigo_pedido',
		'codigo_qr',
		'imagen_qr',
		'fecha_expira_qr',
		'tipo',
		'estado',
		'fecha_pedido',
		'fecha_operativa',
		'fecha_notificacion_cliente',
		'tiempo_preparacion_estimado',
		'tiempo_preparacion_real',
		'total',
		'notas',
		'seguimiento_token',
	];

	protected static function booted(): void
	{
		// El día operativo (para numerar los tickets desde 1 cada día) sale de la fecha del pedido.
		static::creating(function (Pedido $pedido) {
			if (empty($pedido->fecha_operativa)) {
				$pedido->fecha_operativa = ($pedido->fecha_pedido ?? now())->toDateString();
			}
		});
	}

	/** Siguiente número de ticket del local para el día de hoy (1, 2, 3...). */
	public static function siguienteCodigo(int $localId): string
	{
		$max = static::withTrashed()
			->where('local_id', $localId)
			->whereDate('fecha_operativa', today())
			->whereRaw("codigo_pedido REGEXP '^[0-9]+$'")
			->max(\DB::raw('CAST(codigo_pedido AS UNSIGNED)'));

		return (string) (((int) $max) + 1);
	}

	public function scopeEnAlcanceDe(Builder $query, Trabajadore $trabajador): Builder
	{
		$rol = strtoupper((string) $trabajador->rol);

		if ($rol === 'SUPER_ADMIN') {
			return $query;
		}

		if ($trabajador->restaurante_id === null) {
			return $query->whereRaw('1 = 0');
		}

		return $query->whereHas('locale', fn(Builder $locales) => $locales
			->where('restaurante_id', $trabajador->restaurante_id)
			->when(
				$rol !== 'ADMIN' && $trabajador->local_id !== null,
				fn(Builder $locales) => $locales->whereKey($trabajador->local_id)
			));
	}

	public function cliente()
	{
		return $this->belongsTo(Cliente::class);
	}

	public function locale()
	{
		return $this->belongsTo(Locale::class, 'local_id');
	}

	public function trabajadore()
	{
		return $this->belongsTo(Trabajadore::class, 'trabajador_caja_id');
	}

	public function detalle_pedidos()
	{
		return $this->hasMany(DetallePedido::class);
	}

	public function historial_estados()
	{
		return $this->hasMany(HistorialEstado::class);
	}

	public function pushSubscriptions()
	{
		return $this->hasMany(PushSubscription::class, 'pedido_id');
	}

	public function notificaciones()
	{
		return $this->hasMany(Notificacione::class);
	}
}

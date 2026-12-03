<?php

/**
 * Created by Reliese Model.
 */

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Class DetallePedido
 * 
 * @property int $id
 * @property int $pedido_id
 * @property int $producto_id
 * @property int $cantidad
 * @property float $precio_unitario
 * @property float $subtotal
 * @property string|null $instrucciones_especiales
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * 
 * @property Pedido $pedido
 * @property Producto $producto
 *
 * @package App\Models
 */
class DetallePedido extends Model
{
	protected $table = 'detalle_pedidos';

	protected $casts = [
		'pedido_id' => 'int',
		'cantidad' => 'int',
		'precio_unitario' => 'float',
		'subtotal' => 'float'
	];

	protected $fillable = [
    'pedido_id',
    'detalleProducto',
    'cantidad',
    'precio_unitario',
    'subtotal',
    'instrucciones_especiales'
];

	public function pedido()
	{
		return $this->belongsTo(Pedido::class);
	}

	/** Alias de lectura: algunas vistas y la API POS usan productoDesc. */
	public function getProductoDescAttribute(): ?string
	{
		return $this->attributes['detalleProducto'] ?? null;
	}
	// se eliminó producto(): la columna producto_id ya no existe y el modelo Producto tampoco
}

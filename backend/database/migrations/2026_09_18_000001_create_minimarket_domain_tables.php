<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table) {
                $table->id('id_usuario');
                $table->string('nombre', 150);
                $table->string('email', 150)->unique();
                $table->string('password');
                $table->string('rol', 30)->default('vendedor');
                $table->boolean('activo')->default(true);
                $table->string('dni', 20)->nullable()->unique();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('categorias')) {
            Schema::create('categorias', function (Blueprint $table) {
                $table->id('id_categoria');
                $table->string('nombre', 100)->unique();
                $table->string('descripcion', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('proveedores')) {
            Schema::create('proveedores', function (Blueprint $table) {
                $table->id('id_proveedor');
                $table->string('nombre', 150);
                $table->string('contacto', 150)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('direccion', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('productos')) {
            Schema::create('productos', function (Blueprint $table) {
                $table->id('id_producto');
                $table->foreignId('id_categoria')->constrained('categorias', 'id_categoria');
                $table->string('codigo', 50)->unique();
                $table->string('codigo_barras', 50)->nullable()->unique();
                $table->string('nombre', 150);
                $table->string('descripcion', 255)->nullable();
                $table->decimal('precio', 10, 2);
                $table->integer('stock')->default(0);
                $table->integer('stock_minimo')->default(5);
                $table->date('fecha_vencimiento')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('movimiento_inventario')) {
            Schema::create('movimiento_inventario', function (Blueprint $table) {
                $table->id('id_movimiento');
                $table->foreignId('id_producto')->constrained('productos', 'id_producto');
                $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
                $table->string('tipo_movimiento', 20);
                $table->integer('cantidad');
                $table->string('motivo', 150)->nullable();
                $table->string('referencia_tipo', 30)->nullable();
                $table->unsignedBigInteger('referencia_id')->nullable();
                $table->dateTime('fecha');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pedidos')) {
            Schema::create('pedidos', function (Blueprint $table) {
                $table->id('id_pedido');
                $table->foreignId('id_proveedor')->constrained('proveedores', 'id_proveedor');
                $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
                $table->date('fecha');
                $table->date('fecha_estimada_entrega')->nullable();
                $table->string('estado', 30)->default('pendiente');
                $table->decimal('total', 10, 2)->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('detalle_pedidos')) {
            Schema::create('detalle_pedidos', function (Blueprint $table) {
                $table->id('id_detalle');
                $table->foreignId('id_pedido')->constrained('pedidos', 'id_pedido')->cascadeOnDelete();
                $table->foreignId('id_producto')->constrained('productos', 'id_producto');
                $table->integer('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ventas')) {
            Schema::create('ventas', function (Blueprint $table) {
                $table->id('id_venta');
                $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
                $table->dateTime('fecha');
                $table->decimal('total', 10, 2);
                $table->string('comprobante', 50)->nullable()->unique();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('detalle_ventas')) {
            Schema::create('detalle_ventas', function (Blueprint $table) {
                $table->id('id_detalle');
                $table->foreignId('id_venta')->constrained('ventas', 'id_venta')->cascadeOnDelete();
                $table->foreignId('id_producto')->constrained('productos', 'id_producto');
                $table->integer('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('alertas')) {
            Schema::create('alertas', function (Blueprint $table) {
                $table->id('id_alerta');
                $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto');
                $table->string('tipo', 50)->default('stock_bajo');
                $table->string('mensaje', 255);
                $table->boolean('atendida')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('historial_usuario')) {
            Schema::create('historial_usuario', function (Blueprint $table) {
                $table->id('id_historial');
                $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
                $table->string('accion', 100);
                $table->string('detalle', 255)->nullable();
                $table->dateTime('fecha');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_usuario');
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('detalle_ventas');
        Schema::dropIfExists('ventas');
        Schema::dropIfExists('detalle_pedidos');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('movimiento_inventario');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('usuarios');
    }
};

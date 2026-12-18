<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 20)->default('lector');
        });

        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('tipo', 20);
            $table->unsignedInteger('consecutivo');
            $table->string('titulo', 150);
            $table->string('area', 80);
            $table->date('revisar_en')->nullable();
            $table->dateTime('retirado_en')->nullable();
            $table->timestamps();

            $table->unique(['tipo', 'consecutivo']);
        });

        Schema::create('versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->unsignedInteger('numero');
            $table->string('estado', 20)->index();
            $table->string('cambios');
            $table->string('ruta');
            $table->string('extension', 10);
            $table->unsignedInteger('tamano');
            $table->char('huella', 64);
            $table->foreignId('autor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('aprobador_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('aprobada_en')->nullable();
            $table->timestamps();

            $table->unique(['documento_id', 'numero']);
        });

        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained('documentos')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('accion');
            $table->string('comentario')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
        Schema::dropIfExists('versiones');
        Schema::dropIfExists('documentos');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('rol'));
    }
};

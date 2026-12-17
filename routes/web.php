<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Http\Controllers\UnidadController;
use App\Http\Controllers\AuditorController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\HallazgoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\EncuestaController;
use App\Http\Controllers\RiesgoController;
use App\Http\Controllers\TratamientoRiesgoController;
use App\Http\Controllers\AvanceTratamientoController;
use App\Http\Controllers\ReevaluacionRiesgoController;

Route::get('/', function () {
    return redirect('/login'); // Redirigimos al login por defecto
});

// Rutas Protegidas (Solo usuarios logueados)
Route::middleware(['auth'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/redactor-hallazgos', function () {
        return view('redactor'); // La vista que crearemos ahora
    })->name('redactor');

    Route::post('/api/analizar-hallazgo', function (Request $request) {
        $borrador = $request->input('borrador');
        $apiKey = env('GROQ_API_KEY'); // Idealmente usa env('GROQ_API_KEY')

        $prompt = "Eres un Auditor Líder experto y muy estricto en la norma ISO 9001:2015. 
        Analiza el siguiente borrador de hallazgo de auditoría: '{$borrador}'.
        
        REGLAS DE CLASIFICACIÓN ESTRICTAS:
        - NC (No Conformidad): Incumplimiento de un requisito de la norma.
        - OM (Oportunidad de Mejora): Se cumple el requisito, pero el proceso se puede optimizar.
        - OB (Observación): Se cumple el requisito, pero hay un riesgo latente de incumplimiento futuro.
        - FO (Fortaleza): Una práctica sobresaliente que supera los requisitos de la norma.

        INSTRUCCIONES DE EVIDENCIA:
        Si el texto menciona 'Evidencia Objetiva', 'EO', o nombra registros/documentos específicos (ej: 'Registro R01'), extráelos de forma clara.

        Debes devolver ÚNICAMENTE un objeto JSON válido (sin texto adicional ni formato markdown) con la siguiente estructura:
        {
            \"clasificacion\": \"(Solo puede ser: OM, OB, NC, FO)\",
            \"clausula\": \"(Número y nombre del apartado de la norma aplicable, ej: 7.5 Información documentada)\",
            \"evidencia_objetiva\": \"(Los documentos o registros encontrados. Si no se menciona ninguna, escribe 'No declarada')\",
            \"redaccion_sugerida\": \"(El hallazgo redactado de forma formal, clara, objetiva e integrando la evidencia mencionada)\"
        }";
        try {
            $response = Http::withToken($apiKey)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => 'openai/gpt-oss-20b',
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ],
                'response_format' => ['type' => 'json_object'] // Forzamos a Groq a devolver JSON
            ]);

            if ($response->successful()) {
                $contenido = $response->json('choices.0.message.content');
                return response($contenido)->header('Content-Type', 'application/json');
            }

            return response()->json([
                'http_status' => $response->status(),
                'groq_error'  => $response->json() ?? $response->body(),
                'api_key_set' => !empty($apiKey),
            ], 500);
        } catch (\Throwable $e) {
            // Captura errores de red, DNS o certificados SSL antes de llegar a Groq
            return response()->json([
                'tipo'    => 'Excepción de conexión cURL/Guzzle',
                'mensaje' => $e->getMessage()
            ], 500);
        }
    });

    Route::post('/api/oraculo-iso', function (Request $request) {
        $pregunta = $request->input('pregunta');
        $apiKey = env('GROQ_API_KEY');

        try {
            $response = Http::timeout(15)->withToken($apiKey)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => 'openai/gpt-oss-20b',
                'messages' => [
                    ['role' => 'user', 'content' => "Eres un consultor experto en ISO 9001:2015. Responde brevemente: {$pregunta}"]
                ]
            ]);

            if ($response->successful()) {
                return response()->json([
                    'respuesta' => $response->json('choices.0.message.content')
                ]);
            }

            // Devuelve el estado HTTP real y el cuerpo de respuesta de Groq
            return response()->json([
                'http_status' => $response->status(),
                'groq_error'  => $response->json() ?? $response->body(),
                'api_key_set' => !empty($apiKey),
            ], 500);

        } catch (\Throwable $e) {
            // Captura errores de red, DNS o certificados SSL antes de llegar a Groq
            return response()->json([
                'tipo'    => 'Excepción de conexión cURL/Guzzle',
                'mensaje' => $e->getMessage()
            ], 500);
        }
    });

    // Puedes agrupar esto luego, pero por ahora lo dejamos en la raíz
    Route::resource('unidades', UnidadController::class)->parameters(['unidades' => 'unidad'])->middleware('rol:Admin');
    Route::resource('auditores', AuditorController::class)->parameters(['auditores' => 'auditor'])->middleware('rol:Admin');
    Route::resource('auditorias', AuditoriaController::class);
    Route::resource('hallazgos', HallazgoController::class);
    Route::resource('encuestas', EncuestaController::class)->middleware('rol:Admin');
    // GESTIÓN DE RIESGOS (solo Admin)
    Route::middleware('rol:Admin')->group(function () {
        // Sin eliminación física: los riesgos se dan de baja y se conservan con su historial
        Route::resource('riesgos', RiesgoController::class)->except(['destroy']);
        Route::post('riesgos/{riesgo}/baja', [RiesgoController::class, 'darDeBaja'])->name('riesgos.baja');
        Route::post('riesgos/{riesgo}/reactivar', [RiesgoController::class, 'reactivar'])->name('riesgos.reactivar');
        Route::post('analisis-impacto/{analisis}/atender', [RiesgoController::class, 'atenderAnalisis'])->name('analisis.atender');

        // Plan de tratamiento
        Route::get('tratamientos', [TratamientoRiesgoController::class, 'index'])->name('tratamientos.index');
        Route::resource('riesgos.tratamientos', TratamientoRiesgoController::class)
            ->shallow()->except(['index'])->parameters(['tratamientos' => 'tratamiento']);
        Route::post('tratamientos/{tratamiento}/eficacia', [TratamientoRiesgoController::class, 'evaluarEficacia'])->name('tratamientos.eficacia');

        // Avances y evidencias
        Route::post('tratamientos/{tratamiento}/avances', [AvanceTratamientoController::class, 'store'])->name('avances.store');
        Route::delete('avances/{avance}', [AvanceTratamientoController::class, 'destroy'])->name('avances.destroy');
        Route::get('avances/{avance}/evidencia', [AvanceTratamientoController::class, 'evidencia'])->name('avances.evidencia');

        // Reevaluación del riesgo
        Route::get('riesgos/{riesgo}/reevaluar', [ReevaluacionRiesgoController::class, 'create'])->name('reevaluaciones.create');
        Route::post('riesgos/{riesgo}/reevaluar', [ReevaluacionRiesgoController::class, 'store'])->name('reevaluaciones.store');
        Route::get('reevaluaciones/{reevaluacion}/evidencia', [ReevaluacionRiesgoController::class, 'evidencia'])->name('reevaluaciones.evidencia');
    });
    
    // Ruta para enviar la encuesta de satisfacción
    Route::post('auditorias/{auditoria}/enviar-encuesta', [AuditoriaController::class, 'enviarEncuesta'])->name('auditorias.enviar_encuesta');

    
    Route::get('auditorias/{auditoria}/informe', [AuditoriaController::class, 'informe'])->name('auditorias.informe');
    Route::post('/encuestas/{encuesta}/analizar-ia', [EncuestaController::class, 'analizarConIA'])->name('encuestas.analizar_ia');

    // RUTAS PARA MEJORA CONTINUA (Accesible para Responsables y Admins)
    Route::middleware(['auth', 'rol:User,Admin'])->group(function () {
        
        Route::resource('reportes-diarios', \App\Http\Controllers\ReporteDiarioController::class)
            ->names('reportes')
            ->parameters(['reportes-diarios' => 'reporte']); // <-- ESTO SOLUCIONA EL ERROR
            
    });
});

// RUTAS PÚBLICAS (Acceso libre mediante token de seguridad)
Route::get('/encuesta/{token}/{encuesta_id}', [EncuestaController::class, 'responder'])->name('encuestas.responder');
Route::post('/encuesta/{token}/{encuesta_id}/guardar', [EncuestaController::class, 'guardarRespuesta'])->name('encuestas.guardar_respuesta');

require __DIR__.'/auth.php';

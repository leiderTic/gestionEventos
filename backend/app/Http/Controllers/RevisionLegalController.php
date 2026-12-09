<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\CotizacionDocumento;
use App\Models\Estado;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Revisión legal: Comercial envía el expediente con el Informe de Inicio firmado, Asesoría Jurídica sube el
 * Contrato Administrativo de Arrendamiento (un documento de la cotización en la etapa Revisión legal) y lo devuelve
 * a Comercial en Montaje y desmontaje.
 */
class RevisionLegalController extends Controller
{
    public const CONTRATO = 'CONTRATO_ARRENDAMIENTO';

    /** Informe de Inicio → Revisión legal: solo el ejecutivo del expediente y con el informe firmado. */
    public function enviarALegal($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);

        if (!$cotizacion->estaEn(Estado::INFORME_INICIO)) {
            return response()->json(['message' => 'El expediente no se encuentra en ' . Estado::porCodigo(Estado::INFORME_INICIO)->nombre . '.'], 422);
        }
        if (!$cotizacion->esPropietario(Auth::user())) {
            return response()->json(['message' => 'Solo el ejecutivo que creó la cotización puede enviarla al Área Legal.'], 403);
        }

        $informeFirmado = CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->where('codigo_tipo', 'INFORME_INICIO')
            ->whereNotNull('pdf_firmado_path')
            ->exists();
        if (!$informeFirmado) {
            return response()->json(['message' => 'Suba el Informe de Inicio firmado antes de enviar el expediente al Área Legal.'], 422);
        }

        $cotizacion->cambiarEstado(Estado::REVISION_LEGAL, Auth::user(), 'Enviado al Área Legal con el Informe de Inicio firmado');

        return response()->json([
            'message' => 'Expediente enviado al Área Legal (' . Estado::porCodigo(Estado::REVISION_LEGAL)->nombre . ').',
            'estado' => $cotizacion->estado,
        ]);
    }

    /**
     * Revisión legal → Montaje y desmontaje: con el contrato cargado, quien lo subió devuelve el expediente a Comercial. El
     * contrato queda bloqueado y desde entonces lo ven todos los que ven el expediente.
     */
    public function devolverAComercial($cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);

        if (!$cotizacion->estaEn(Estado::REVISION_LEGAL)) {
            return response()->json(['message' => 'El expediente no se encuentra en ' . Estado::porCodigo(Estado::REVISION_LEGAL)->nombre . '.'], 422);
        }

        $contrato = $this->contratoDe($cotizacion);
        if (!$contrato?->pdf_firmado_path) {
            return response()->json(['message' => 'Suba el Contrato Administrativo de Arrendamiento antes de devolver el expediente a Comercial.'], 422);
        }
        if ((int) $contrato->usuario_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Solo quien subió el contrato puede devolver el expediente a Comercial.'], 403);
        }

        $contrato->update(['bloqueado' => true]);
        $cotizacion->cambiarEstado(Estado::MONTAJE_DESMONTAJE, Auth::user(), 'Devuelto a Comercial con el Contrato Administrativo de Arrendamiento');

        return response()->json([
            'message' => 'Expediente devuelto al Área Comercial (' . Estado::porCodigo(Estado::MONTAJE_DESMONTAJE)->nombre . ').',
            'estado' => $cotizacion->estado,
        ]);
    }

    /** Contrato de la revisión legal en curso. */
    private function contratoDe(Cotizacion $cotizacion): ?CotizacionDocumento
    {
        return CotizacionDocumento::where('cotizacion_id', $cotizacion->id)
            ->where('codigo_tipo', self::CONTRATO)
            ->where('estado_id', $cotizacion->estado_id)
            ->first();
    }

    /**
     * Sube o reemplaza el Contrato Administrativo de Arrendamiento (PDF firmado). Solo en Revisión legal y solo quien
     * lo subió puede reemplazarlo.
     */
    public function subirContrato(Request $request, $cotizacionId)
    {
        $cotizacion = Cotizacion::visiblePara(Auth::user())->findOrFail($cotizacionId);

        if (!$cotizacion->estaEn(Estado::REVISION_LEGAL)) {
            return response()->json(['message' => 'El contrato solo se registra en la etapa ' . Estado::porCodigo(Estado::REVISION_LEGAL)->nombre . '.'], 422);
        }

        $doc = $this->contratoDe($cotizacion);
        if ($doc && $doc->usuario_id && (int) $doc->usuario_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Otro usuario subió este contrato. Solo quien lo registró puede reemplazarlo.'], 403);
        }

        $validated = $request->validate([
            'numero' => 'required|string|max:80',
            'fecha' => 'required|date',
            'archivo' => 'required|file|mimes:pdf|max:10240',
        ], [
            ...DocumentoCotizacionController::MENSAJES_VALIDACION,
            'archivo.mimes' => 'El contrato debe ser un PDF.',
            'archivo.max' => 'El PDF no puede superar 10 MB.',
        ]);

        $numero = trim($validated['numero']);
        $dir = "expedientes/{$cotizacion->id}/documentos";
        Storage::disk('public')->makeDirectory($dir);
        $nombre = 'contrato_arrendamiento_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $numero) . '_' . time() . '.pdf';
        $ruta = $request->file('archivo')->storeAs($dir, $nombre, 'public');

        // Al reemplazarlo, el PDF anterior deja de servir
        if ($doc?->pdf_firmado_path && $doc->pdf_firmado_path !== $ruta) {
            Storage::disk('public')->delete($doc->pdf_firmado_path);
        }

        $doc = CotizacionDocumento::updateOrCreate(
            ['cotizacion_id' => $cotizacion->id, 'codigo_tipo' => self::CONTRATO, 'estado_id' => $cotizacion->estado_id],
            [
                'fecha' => $validated['fecha'],
                'cite' => $numero,
                'pdf_firmado_path' => $ruta,
                'fecha_firma' => Carbon::now(),
                'usuario_id' => Auth::id(),
            ]
        );

        return response()->json([
            'message' => 'Contrato Administrativo de Arrendamiento registrado.',
            'documento' => $doc,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TipoDocumentoUaf;

class TipoDocumentoUafController extends Controller
{
    /**
     * Catálogo de documentos financieros que carga UAF.
     */
    public function index()
    {
        return response()->json(TipoDocumentoUaf::activos());
    }
}

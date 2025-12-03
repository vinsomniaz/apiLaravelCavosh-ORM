<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ClienteService;

class ClienteController extends ClienteController
{
    public function __construct(
        protected ClienteService $service
    ) {}

    protected function buildResponse(bool $success, $data, string $message, int $status = 200)
    {
        return response()->json([
            'success' => $success,
            'data'    => $data,
            'message' => $message,
        ], $status);
    }

    public function login(Request $request)
    {
        $request->validate([
            'correo'    => 'required|email',
            'passwordd' => 'required',
        ]);

        $clienteData = $this->service->getCliente(
            $request->input('correo'),
            $request->input('passwordd')
        );

        if ($clienteData === null) {
            return $this->buildResponse(false, null, 'Cliente no registrado', 404);
        }

        if (isset($clienteData['error'])) {
            // mismo comportamiento que tu servicio Python
            return $this->buildResponse(false, null, $clienteData['error'], 500);
        }

        return $this->buildResponse(true, $clienteData, 'Cliente encontrado', 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombres'   => 'required|string',
            'correo'    => 'required|email',
            'passwordd' => 'required',
            'id'        => 'nullable|integer',
        ]);

        $serviceResult = $this->service->setCliente($request->all());

        if (isset($serviceResult['error'])) {
            return $this->buildResponse(false, null, $serviceResult['error'], 400);
        }

        if (isset($serviceResult['id'])) {
            return $this->buildResponse(true, $serviceResult, 'Cliente registrado correctamente', 200);
        }

        return $this->buildResponse(false, null, 'No se pudo registrar el cliente', 500);
    }

    public function generarCodigo(Request $request)
    {
        $request->validate([
            'correo' => 'required|email',
        ]);

        $serviceResult = $this->service->getClienteCodigo($request->input('correo'));

        $success = isset($serviceResult['codigo']);
        $data    = $success ? $serviceResult : null;
        $message = $success
            ? 'Código generado'
            : ($serviceResult['error'] ?? 'Error al generar el código');

        return $this->buildResponse($success, $data, $message);
    }

    public function validarCodigo(Request $request)
    {
        $request->validate([
            'id'     => 'required|integer',
            'codigo' => 'required|string',
        ]);

        $clienteId = $request->input('id');
        $codigo    = $request->input('codigo');

        $serviceResult = $this->service->getClienteCodigoValidar($clienteId, $codigo);

        $success = isset($serviceResult['validacion']) && $serviceResult['validacion'] === true;

        $message = isset($serviceResult['error'])
            ? $serviceResult['error']
            : 'Código válido. Minutos restantes: ' . $serviceResult['minutos_restantes'];

        return $this->buildResponse($success, $success ? $serviceResult : null, $message);
    }
}

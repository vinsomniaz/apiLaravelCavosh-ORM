<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ClienteService
{
    /**
     * Ejecutar Stored Procedure genérico.
     */
    protected function executeSp(string $spName, array $params = []): array
    {
        try {
            $placeholders = implode(',', array_fill(0, count($params), '?'));
            $sql = "CALL {$spName}({$placeholders})";

            $result = DB::select($sql, array_values($params));

            return array_map(function ($row) {
                return (array) $row;
            }, $result);
        } catch (\Throwable $e) {

            return [
                ['error' => 'El servidor no está disponible'],
            ];
        }
    }

    public function getCliente(string $correo, string $passwordd): ?array
    {
        $results = $this->executeSp('sp_getCliente', [
            $correo,
            $passwordd,
        ]);

        if (empty($results)) {
            return null;
        }

        $row = $results[0];

        if (isset($row['error'])) {
            return ['error' => $row['error']];
        }

        return $row;
    }

    public function setCliente(array $data): array
    {
        $id        = $data['id']        ?? 0;
        $nombres   = $data['nombres']   ?? null;
        $correo    = $data['correo']    ?? null;
        $passwordd = $data['passwordd'] ?? null;

        $results = $this->executeSp('sp_setCliente', [
            $id,
            $nombres,
            $correo,
            $passwordd,
        ]);


        if ($id == 0) {
            if (!empty($results) && isset($results[0]['insertID'])) {
                $insertId = $results[0]['insertID'];

                return [
                    'id'      => $insertId,
                    'nombres' => $nombres,
                    'correo'  => $correo,
                ];
            }

            return ['error' => 'No se pudo insertar el cliente'];
        }

        if ($id > 0) {
            return [
                'id'      => $id,
                'nombres' => $nombres,
                'correo'  => $correo,
            ];
        }

        return ['error' => 'Operación no válida'];
    }

    public function getClienteCodigo(string $correo): array
    {
        $results = $this->executeSp('sp_getClienteCodigo', [
            $correo,
        ]);

        if (!empty($results)) {
            $row = $results[0];

            if (isset($row['id'])) {
                return [
                    'id'     => $row['id'],
                    'codigo' => $row['codigo'] ?? null,
                ];
            }

            if (isset($row['error'])) {
                return ['error' => $row['error']];
            }
        }

        return ['error' => 'Error al generar el código.'];
    }

    public function getClienteCodigoValidar(int $idCliente, string $codigo): array
    {
        $results = $this->executeSp('sp_getClienteCodigoValidar', [
            $idCliente,
            $codigo,
        ]);

        if (empty($results)) {
            return ['error' => 'El servidor no está disponible'];
        }

        $row = $results[0];
        $minutos = $row['minutos'] ?? 0;

        if ($minutos > 0) {
            return [
                'validacion'        => true,
                'minutos_restantes' => $minutos,
            ];
        }

        return ['error' => 'Código inválido o ha caducado.'];
    }
}

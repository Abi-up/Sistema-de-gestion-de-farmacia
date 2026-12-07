<?php

namespace App\Policies;

use App\Models\Apartado;
use App\Models\User;

class ApartadoPolicy
{
    /**
     * Un cliente activo solo puede consultar su propio listado de apartados.
     */
    public function viewAnyOwn(User $user): bool
    {
        return $user->tipo_cuenta === User::CLIENTE && $user->estado === 'ACTIVO';
    }

    /**
     * Un cliente activo solo puede consultar un apartado que le pertenezca.
     */
    public function viewOwn(User $user, Apartado $apartado): bool
    {
        return $user->tipo_cuenta === User::CLIENTE
            && $user->estado === 'ACTIVO'
            && (int) $apartado->cliente_id === (int) $user->id;
    }

    /**
     * Un cliente activo puede crear apartados para sí mismo.
     */
    public function createOwn(User $user): bool
    {
        return $user->tipo_cuenta === User::CLIENTE && $user->estado === 'ACTIVO';
    }

    /**
     * Un cliente activo puede cancelar únicamente sus propios apartados vigentes.
     */
    public function cancelOwn(User $user, Apartado $apartado): bool
    {
        return $this->viewOwn($user, $apartado) && $apartado->estaVigente();
    }

    /**
     * Trabajador autorizado para consulta administrativa de apartados.
     */
    public function viewAnyAdmin(User $user): bool
    {
        return $user->hasPermission('apartados.consultar');
    }

    /**
     * Trabajador autorizado para consultar el historial de estados de apartados.
     */
    public function viewHistoryAdmin(User $user): bool
    {
        return $user->hasPermission('apartados.consultar');
    }

    /**
     * Trabajador autorizado para iniciar preparación de apartados.
     */
    public function prepare(User $user): bool
    {
        return $user->hasPermission('apartados.preparar');
    }

    /**
     * Trabajador autorizado para marcar apartados como listos para recoger.
     */
    public function markReady(User $user): bool
    {
        return $user->hasPermission('apartados.preparar');
    }

    /**
     * Trabajador autorizado para gestión/cancelación administrativa de apartados.
     */
    public function manageAdmin(User $user): bool
    {
        return $user->hasPermission('apartados.gestionar');
    }

    /**
     * Trabajador autorizado para entregar apartados y generar la venta en caja.
     */
    public function deliver(User $user): bool
    {
        return $user->hasPermission('apartados.entregar') && $user->hasPermission('ventas.gestionar');
    }
}

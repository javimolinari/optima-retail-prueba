<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;
use App\Services\IncidentStatusService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Seeds 15 coherent incidents plus exactly four inconsistent ones.
 *
 * Every trail is written by IncidentStatusService with the clock set in the
 * past, so the coherent incidents are coherent by construction. The four
 * inconsistencies are then introduced by bypassing the service.
 */
class InconsistentDataSeeder extends Seeder
{
    private const array REVIEW = [[IncidentStatus::InReview, 2]];

    private const array BLOCKED = [[IncidentStatus::InReview, 1], [IncidentStatus::Blocked, 5]];

    private const array RESOLVED = [[IncidentStatus::InReview, 1], [IncidentStatus::Resolved, 8]];

    private const array UNBLOCKED = [...self::BLOCKED, [IncidentStatus::InReview, 24]];

    private const array RESOLVED_AFTER_BLOCK = [...self::BLOCKED, [IncidentStatus::Resolved, 30]];

    private const array REOPENED = [...self::RESOLVED, [IncidentStatus::Open, 20]];

    public function __construct(private readonly IncidentStatusService $statusService) {}

    public function run(): void
    {
        try {
            $this->seedCoherentIncidents();
            $this->seedResolvedWithoutResolutionLog();
            $this->seedStatusMismatch();
            $this->seedDuplicatedLog();
            $this->seedBrokenChain();
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }
    }

    private function seedCoherentIncidents(): void
    {
        // Title, description, priority, requester, assignee, days ago, trail, comments.
        $incidents = [
            ['El TPV de la caja 2 no imprime tickets', 'La impresora enciende, pero no sale papel al cobrar.', 'high', 'Marta Ruiz', 'Diego Navarro', 20, self::RESOLVED, ['Cambiado el rollo y reiniciado el servicio de impresión.']],
            ['Diferencia de stock en zapatillas talla 42', 'El sistema indica 14 unidades y en almacén solo hay 9.', 'medium', 'Pablo Serrano', 'Lucía Ferrer', 18, self::UNBLOCKED, ['Pendiente del recuento físico.', 'Recuento recibido: faltan 5 unidades.']],
            ['Caída de la conexión en la tienda de Valencia', 'Sin internet desde las 9:00. Se cobra con el datáfono de respaldo.', 'critical', 'Elena Castro', 'Diego Navarro', 16, self::RESOLVED_AFTER_BLOCK, ['El operador confirma una avería en la zona.']],
            ['El escaparate digital muestra la campaña anterior', null, 'low', 'Sergio Molina', null, 15, self::RESOLVED, []],
            ['Etiquetas de precio sin el descuento del 50%', 'Las etiquetas de la sección infantil salen con el precio original.', 'high', 'Carmen Ortega', 'Lucía Ferrer', 13, self::REOPENED, ['Vuelve a ocurrir con las etiquetas nuevas.']],
            ['Lector de códigos averiado en recepción', 'No reconoce ningún código, ni siquiera tras reiniciarlo.', 'medium', 'Javier Soto', 'Diego Navarro', 12, self::BLOCKED, ['Pedido un lector nuevo al proveedor.']],
            ['Pedido web cobrado dos veces', 'La clienta aporta el extracto bancario con ambos cargos.', 'critical', 'Laura Gil', 'Andrés Vega', 10, self::REVIEW, ['Abierta consulta con la pasarela de pago.']],
            ['Alta de usuario para el nuevo encargado', 'Necesita acceso a inventario y a informes de ventas.', 'low', 'Marta Ruiz', 'Andrés Vega', 9, self::RESOLVED, []],
            ['El aire acondicionado de la planta 1 gotea', 'Se ha señalizado la zona para evitar resbalones.', 'high', 'Nuria Campos', null, 8, self::BLOCKED, ['El técnico no puede venir hasta el lunes.']],
            ['Informe diario de ventas sin datos', 'El fichero ventas_diarias llega vacío desde el martes.', 'medium', 'Pablo Serrano', 'Andrés Vega', 7, self::REVIEW, []],
            ['Falta la señalización de salida en el almacén', null, 'medium', 'Javier Soto', null, 5, [], []],
            ['El programa de fidelización no suma puntos', 'Ocurre en compras con devolución parcial.', 'high', 'Elena Castro', 'Lucía Ferrer', 4, self::REVIEW, ['Reproducido en el entorno de pruebas.']],
            ['Pantalla del probador inteligente en negro', 'Afecta solo al probador 3.', 'low', 'Sergio Molina', null, 3, [], []],
            ['Error al emitir facturas a empresas', 'Aparece un aviso de NIF no válido con NIF correctos.', 'critical', 'Laura Gil', 'Andrés Vega', 2, [], ['Afecta al menos a tres clientes.']],
            ['Reposición urgente de bolsas en caja', 'Quedan existencias para un día.', 'low', 'Carmen Ortega', null, 1, [], []],
        ];

        foreach ($incidents as [$title, $description, $priority, $requester, $assignee, $daysAgo, $trail, $comments]) {
            $incident = $this->seedIncident($title, $description, $priority, $requester, $assignee, $daysAgo, $trail);

            foreach ($comments as $comment) {
                Carbon::setTestNow(now()->addMinutes(30));
                $this->statusService->addComment($incident, $comment);
            }
        }
    }

    /**
     * INCONSISTENCY 1: status is `resolved` but no log records the resolution.
     * The last log leaves it `in_review`, so the diagnosis can reconstruct it.
     */
    private function seedResolvedWithoutResolutionLog(): void
    {
        $incident = $this->seedIncident(
            'Datáfono sin cobertura en la terraza',
            'Los cobros con tarjeta fallan en las mesas exteriores.',
            'medium', 'Nuria Campos', 'Diego Navarro', 11, self::REVIEW,
        );

        $this->overwriteStatus($incident, IncidentStatus::Resolved);
    }

    /**
     * INCONSISTENCY 2: status is `blocked` but the most recent log says `open`.
     * `open -> blocked` is not a permitted transition, and it is seeded that way
     * on purpose: the diagnosis would reconstruct a legal step, and this case
     * has to show what is deliberately left for manual review.
     */
    private function seedStatusMismatch(): void
    {
        $incident = $this->seedIncident(
            'Transferencia entre tiendas no recibida',
            'El envío consta como entregado, pero no ha llegado a Sevilla.',
            'high', 'Pablo Serrano', 'Lucía Ferrer', 6, [],
        );

        $this->overwriteStatus($incident, IncidentStatus::Blocked);
    }

    /**
     * INCONSISTENCY 3: the same log is stored twice, identical in action,
     * values, user, metadata and timestamp.
     */
    private function seedDuplicatedLog(): void
    {
        $incident = $this->seedIncident(
            'La alarma salta al cerrar la tienda',
            'Se activa aunque se introduzca el código correcto.',
            'high', 'Javier Soto', 'Diego Navarro', 14, self::REVIEW,
        );

        $original = $incident->logs()->latest('id')->firstOrFail();
        $duplicate = $original->replicate();
        $duplicate->setAttribute('created_at', $original->created_at);
        $duplicate->save();
    }

    /**
     * INCONSISTENCY 4: two logs in the middle of the trail are gone, as after a
     * careless data cleanup. The status still matches the last log, so only the
     * chain of logs reveals it, and nothing can tell what is missing.
     */
    private function seedBrokenChain(): void
    {
        $incident = $this->seedIncident(
            'La báscula de la sección de fruta no marca bien',
            'Pesa unos 40 gramos de más en todos los productos.',
            'medium', 'Carmen Ortega', 'Andrés Vega', 17, self::RESOLVED_AFTER_BLOCK,
        );

        $incident->logs()->whereIn('new_value', [IncidentStatus::InReview, IncidentStatus::Blocked])->delete();
    }

    /**
     * @param  array<array{IncidentStatus, int}>  $trail  target status and hours after creation
     */
    private function seedIncident(
        string $title,
        ?string $description,
        string $priority,
        string $requester,
        ?string $assignee,
        int $daysAgo,
        array $trail,
    ): Incident {
        // Back to the real clock first, or dates would drift from one incident to the next.
        Carbon::setTestNow();
        $createdAt = Carbon::today()->subDays($daysAgo)->setTime(9, 15);
        Carbon::setTestNow($createdAt);

        // The service signs everything as the authenticated user, so act as the
        // assignee, or as the first seeded user when nobody is assigned.
        Auth::setUser(User::query()->where('name', $assignee ?? 'Lucía Ferrer')->firstOrFail());

        $incident = $this->statusService->create([
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'requester_name' => $requester,
            'assigned_to' => $assignee,
        ]);

        foreach ($trail as [$status, $hours]) {
            Carbon::setTestNow($createdAt->copy()->addHours($hours));
            $incident = $this->statusService->changeStatus($incident, $status);
        }

        return $incident;
    }

    /**
     * Simulates code that bypasses IncidentStatusService: the status and
     * updated_at change, but no log is written.
     */
    private function overwriteStatus(Incident $incident, IncidentStatus $status): void
    {
        Carbon::setTestNow(now()->addHours(3));
        Incident::query()->whereKey($incident->id)->update(['status' => $status]);
    }
}

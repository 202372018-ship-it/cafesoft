<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    die("No autorizado");
}

// Obtener ID de la comanda
$comanda_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($comanda_id <= 0) {
    http_response_code(400);
    die("ID de comanda inválido");
}

// Verificar permisos (solo admin o el usuario que creó la comanda)
$esAdmin = ($_SESSION['usuario_tipo'] === 'admin');
$condicion = $esAdmin ? "" : " AND c.usuario_id = {$_SESSION['usuario_id']}";

// Obtener información básica de la comanda
$comanda = $pdo->query("
    SELECT c.*, m.numero as mesa_numero, u.nombre_completo as mesero
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN usuarios u ON c.usuario_id = u.id
    WHERE c.id = $comanda_id $condicion
")->fetch(PDO::FETCH_ASSOC);

if (!$comanda) {
    http_response_code(404);
    die("Comanda no encontrada o no tienes permisos");
}

// Obtener detalles de la comanda
$detalles = $pdo->query("
    SELECT cd.*, p.nombre as producto_nombre, p.precio as precio_actual
    FROM comanda_detalles cd
    JOIN productos p ON cd.producto_id = p.id
    WHERE cd.comanda_id = $comanda_id
    ORDER BY cd.estado, p.nombre
")->fetchAll(PDO::FETCH_ASSOC);

// Calcular total (por si acaso hay discrepancia)
$total = 0;
foreach ($detalles as $detalle) {
    $total += $detalle['cantidad'] * $detalle['precio_unitario'];
}
?>

<div class="comanda-info">
    <div><strong>Mesa:</strong> <?= htmlspecialchars($comanda['mesa_numero']) ?></div>
    <div><strong>Mesero:</strong> <?= htmlspecialchars($comanda['mesero']) ?></div>
    <div><strong>Estado:</strong> 
        <span class="badge badge-<?= 
            $comanda['estado'] === 'pendiente' ? 'warning' : 
            ($comanda['estado'] === 'en_proceso' ? 'info' : 'success') 
        ?>">
            <?= ucfirst(str_replace('_', ' ', $comanda['estado'])) ?>
        </span>
    </div>
    <div><strong>Fecha:</strong> <?= date('d/m/Y H:i', strtotime($comanda['fecha_creacion'])) ?></div>
    <div><strong>Total:</strong> $<?= number_format($total, 2) ?></div>
</div>

<div class="comanda-detalle">
    <h4>Productos:</h4>
    <table class="table">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio Unitario</th>
                <th>Subtotal</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalles as $detalle): ?>
            <tr>
                <td><?= htmlspecialchars($detalle['producto_nombre']) ?></td>
                <td><?= $detalle['cantidad'] ?></td>
                <td>$<?= number_format($detalle['precio_unitario'], 2) ?></td>
                <td>$<?= number_format($detalle['cantidad'] * $detalle['precio_unitario'], 2) ?></td>
                <td>
                    <span class="badge badge-<?= 
                        $detalle['estado'] === 'pendiente' ? 'warning' : 
                        ($detalle['estado'] === 'preparando' ? 'info' : 
                        ($detalle['estado'] === 'listo' ? 'success' : 'secondary')) 
                    ?>">
                        <?= ucfirst($detalle['estado']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($esAdmin): ?>
<div class="comanda-acciones" style="margin-top: 20px;">
    <button class="btn btn-primary" onclick="mostrarModalCambiarEstado(<?= $comanda_id ?>, '<?= $comanda['estado'] ?>')">
        <i class="fas fa-edit"></i> Cambiar Estado
    </button>
</div>
<?php endif; ?>
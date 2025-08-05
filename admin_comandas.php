<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión y permisos
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Obtener comandas
$comandas = $pdo->query("
    SELECT c.*, m.numero as mesa_numero, u.nombre_completo as mesero 
    FROM comandas c
    JOIN mesas m ON c.mesa_id = m.id
    JOIN usuarios u ON c.usuario_id = u.id
    ORDER BY c.fecha_creacion DESC
    LIMIT 50
")->fetchAll();

// Obtener estadísticas
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total_comandas,
        SUM(total) as ventas_totales,
        AVG(total) as promedio_venta,
        COUNT(DISTINCT usuario_id) as meseros_activos
    FROM comandas
    WHERE fecha_creacion >= CURDATE()
")->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Comandas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    .stats-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }
    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #6F4E37;
    }
    .stat-label {
        color: #666;
    }
    </style>
</head>
<body>
    <!-- Header y sidebar existentes... -->
    
    <main class="main-content">
        <div class="card">
            <div class="card-title">
                <span>Panel de Administración - Comandas</span>
            </div>
            
            <div class="stats-grid">
                <div class="stats-card">
                    <div class="stat-number"><?= $stats['total_comandas'] ?></div>
                    <div class="stat-label">Comandas hoy</div>
                </div>
                <div class="stats-card">
                    <div class="stat-number">$<?= number_format($stats['ventas_totales'], 2) ?></div>
                    <div class="stat-label">Ventas totales</div>
                </div>
                <div class="stats-card">
                    <div class="stat-number">$<?= number_format($stats['promedio_venta'], 2) ?></div>
                    <div class="stat-label">Promedio por comanda</div>
                </div>
                <div class="stats-card">
                    <div class="stat-number"><?= $stats['meseros_activos'] ?></div>
                    <div class="stat-label">Meseros activos</div>
                </div>
            </div>
            
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Mesa</th>
                        <th>Mesero</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($comandas as $comanda): ?>
                    <tr>
                        <td><?= $comanda['id'] ?></td>
                        <td><?= $comanda['mesa_numero'] ?></td>
                        <td><?= $comanda['mesero'] ?></td>
                        <td>$<?= number_format($comanda['total'], 2) ?></td>
                        <td>
                            <span class="badge badge-<?= str_replace('_', '', $comanda['estado']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $comanda['estado'])) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($comanda['fecha_creacion'])) ?></td>
                        <td>
                            <a href="detalle_comanda.php?id=<?= $comanda['id'] ?>" class="btn btn-primary">
                                <i class="fas fa-eye"></i> Ver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
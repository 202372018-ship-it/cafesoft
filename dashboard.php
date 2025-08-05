<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión y permisos
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$usuario = getCurrentUser();
$esAdmin = ($_SESSION['usuario_tipo'] === 'admin');

// Obtener estadísticas generales
$productos = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1")->fetch();
$ventas = $pdo->query("SELECT COUNT(*) as total, SUM(total) as monto FROM ventas WHERE DATE(fecha) = CURDATE()")->fetch();
$usuarios = $pdo->query("SELECT COUNT(*) as total FROM usuarios")->fetch();

// Estadísticas de comandas
$comandas = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso
    FROM comandas
    WHERE DATE(fecha_creacion) = CURDATE()
")->fetch();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Cafetería Deliciosa</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary: #6F4E37; --secondary: #E6CCB2; --accent: #D4A76A;
        --light: #F9F5F0; --dark: #3E2723; --success: #4CAF50;
        --warning: #FF9800; --danger: #F44336; --info: #2196F3;
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        background-color: #f5f5f5;
    }
    
    .header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
        height: 70px;
        padding: 0 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .main-container {
        display: flex;
        flex: 1;
    }
    
    .sidebar {
        width: 250px;
        background: white;
        padding: 20px 0;
        box-shadow: 2px 0 5px rgba(0,0,0,0.05);
    }
    
    .sidebar-item {
        padding: 12px 20px;
        margin: 5px 15px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        color: var(--dark);
        text-decoration: none;
    }
    
    .sidebar-item i {
        margin-right: 10px;
        width: 20px;
        text-align: center;
    }
    
    .sidebar-item:hover, .sidebar-item.active {
        background-color: var(--secondary);
        color: var(--primary);
    }
    
    .main-content {
        flex: 1;
        padding: 25px;
    }
    
    .card {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        margin-bottom: 20px;
    }
    
    .card-title {
        font-size: 1.2rem;
        margin-bottom: 15px;
        color: var(--primary);
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .card-title .btn {
        padding: 5px 10px;
        font-size: 0.9rem;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        text-align: center;
        padding: 20px;
        border-radius: 10px;
        background: white;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        transition: transform 0.3s;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 15px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
    }
    
    .stat-value {
        font-size: 1.8rem;
        font-weight: bold;
        margin: 10px 0;
    }
    
    .stat-label {
        color: #666;
    }
    
    .stat-detail {
        font-size: 0.9rem;
        margin-top: 5px;
    }
    
    .stat-detail.warning {
        color: var(--warning);
    }
    
    .stat-detail.danger {
        color: var(--danger);
    }
    
    .btn {
        padding: 8px 15px;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.2s;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-success {
        background: var(--success);
        color: white;
    }
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-warning {
        background: var(--warning);
        color: white;
    }
    
    .btn-info {
        background: var(--info);
        color: white;
    }
    
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .table th, .table td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    .table th {
        background: var(--primary);
        color: white;
    }
    
    .badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: bold;
    }
    
    .badge-primary {
        background: var(--primary);
        color: white;
    }
    
    .badge-success {
        background: var(--success);
        color: white;
    }
    
    .badge-warning {
        background: var(--warning);
        color: black;
    }
    
    .badge-danger {
        background: var(--danger);
        color: white;
    }
    
    .badge-info {
        background: var(--info);
        color: white;
    }
    
    .user-info {
        display: flex;
        align-items: center;
    }
    
    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--secondary);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 10px;
    }
    
    .logout-btn {
        color: white;
        background: none;
        border: none;
        cursor: pointer;
        margin-left: 15px;
    }
    
    .activity-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .text-danger { color: var(--danger); }
    .text-warning { color: var(--warning); }
    .text-success { color: var(--success); }
    .text-info { color: var(--info); }
    
    @media (max-width: 768px) {
        .main-container {
            flex-direction: column;
        }
        
        .sidebar {
            width: 100%;
            display: flex;
            overflow-x: auto;
            padding: 10px 0;
        }
        
        .sidebar-item {
            flex: 0 0 auto;
            margin: 0 10px;
            white-space: nowrap;
        }
        
        .sidebar-text {
            display: inline;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .activity-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo" style="font-weight: bold; font-size: 1.3rem;">Cafetería Deliciosa</div>
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($usuario['nombre_completo'], 0, 1)) ?></div>
            <span><?= htmlspecialchars($usuario['nombre_completo']) ?></span>
            <a href="logout.php" class="logout-btn" title="Cerrar sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </header>
    
    <div class="main-container">
        <nav class="sidebar">
            <a href="dashboard.php" class="sidebar-item active">
                <i class="fas fa-home"></i>
                <span class="sidebar-text">Inicio</span>
            </a>
            <a href="comandas.php" class="sidebar-item">
                <i class="fas fa-clipboard-list"></i>
                <span class="sidebar-text">Comandas</span>
            </a>
            <a href="productos.php" class="sidebar-item">
                <i class="fas fa-coffee"></i>
                <span class="sidebar-text">Productos</span>
            </a>
            <a href="ventas.php" class="sidebar-item">
                <i class="fas fa-cash-register"></i>
                <span class="sidebar-text">Ventas</span>
            </a>
            <a href="reportes.php" class="sidebar-item">
                <i class="fas fa-chart-bar"></i>
                <span class="sidebar-text">Reportes</span>
            </a>
        </nav>
        
        <main class="main-content">
            <h1 style="margin-top: 0;">Panel de Control</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--primary);">
                        <i class="fas fa-coffee"></i>
                    </div>
                    <div class="stat-value"><?= $productos['total'] ?></div>
                    <div class="stat-label">Productos Activos</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--success);">
                        <i class="fas fa-cash-register"></i>
                    </div>
                    <div class="stat-value"><?= $ventas['total'] ?? 0 ?></div>
                    <div class="stat-label">Ventas Hoy</div>
                    <div class="stat-detail">$<?= number_format($ventas['monto'] ?? 0, 2) ?> en total</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--info);">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-value"><?= $comandas['total'] ?? 0 ?></div>
                    <div class="stat-label">Comandas Hoy</div>
                    <div class="stat-detail warning"><?= $comandas['pendientes'] ?? 0 ?> pendientes</div>
                    <div class="stat-detail"><?= $comandas['en_proceso'] ?? 0 ?> en proceso</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: var(--warning);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?= $usuarios['total'] ?? 0 ?></div>
                    <div class="stat-label">Usuarios</div>
                </div>
            </div>
            
            <div class="activity-grid">
                <div class="card">
                    <div class="card-title">
                        <span>Comandas Recientes</span>
                        <a href="comandas.php" class="btn btn-primary">Ver Todas</a>
                    </div>
                    <?php
                    $comandas_recientes = $pdo->query("
                        SELECT c.id, m.numero as mesa, u.nombre_completo as mesero, c.total, c.estado, c.fecha_creacion
                        FROM comandas c
                        JOIN mesas m ON c.mesa_id = m.id
                        JOIN usuarios u ON c.usuario_id = u.id
                        ORDER BY c.fecha_creacion DESC
                        LIMIT 5
                    ")->fetchAll();
                    ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mesa</th>
                                <th>Total</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comandas_recientes as $comanda): ?>
                            <tr>
                                <td>#<?= $comanda['id'] ?></td>
                                <td><?= htmlspecialchars($comanda['mesa']) ?></td>
                                <td>$<?= number_format($comanda['total'], 2) ?></td>
                                <td>
                                    <span class="badge badge-<?= 
                                        $comanda['estado'] === 'pendiente' ? 'warning' : 
                                        ($comanda['estado'] === 'en_proceso' ? 'info' : 'success') 
                                    ?>">
                                        <?= ucfirst(str_replace('_', ' ', $comanda['estado'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="card">
                    <div class="card-title">
                        <span>Ventas Recientes</span>
                        <a href="ventas.php" class="btn btn-success">Nueva Venta</a>
                    </div>
                    <?php
                    $ventas_recientes = $pdo->query("
                        SELECT v.id, v.total, v.metodo_pago, v.fecha, u.nombre_completo as mesero
                        FROM ventas v
                        JOIN usuarios u ON v.mesero_id = u.id
                        ORDER BY v.fecha DESC
                        LIMIT 5
                    ")->fetchAll();
                    ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Total</th>
                                <th>Método Pago</th>
                                <th>Mesero</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ventas_recientes as $venta): ?>
                            <tr>
                                <td>#<?= $venta['id'] ?></td>
                                <td>$<?= number_format($venta['total'], 2) ?></td>
                                <td><?= ucfirst(htmlspecialchars($venta['metodo_pago'])) ?></td>
                                <td><?= htmlspecialchars($venta['mesero']) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($venta['fecha'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
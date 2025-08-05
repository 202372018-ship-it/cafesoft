<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

// Obtener parámetros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Validar fechas
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_inicio)) $fecha_inicio = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_fin)) $fecha_fin = date('Y-m-t');

// Obtener estadísticas generales
$ventas_totales = $pdo->query("SELECT COUNT(*) as total, SUM(total) as monto FROM ventas 
                              WHERE fecha BETWEEN '$fecha_inicio' AND '$fecha_fin 23:59:59'")->fetch();

$productos_vendidos = $pdo->query("SELECT SUM(cantidad) as total FROM venta_detalles vd
                                  JOIN ventas v ON vd.venta_id = v.id
                                  WHERE v.fecha BETWEEN '$fecha_inicio' AND '$fecha_fin 23:59:59'")->fetch();

// Ventas por mes (para gráfico)
$ventas_mes = $pdo->query("SELECT 
    DATE_FORMAT(fecha, '%Y-%m') as mes,
    COUNT(*) as cantidad,
    SUM(total) as monto
    FROM ventas
    WHERE fecha BETWEEN DATE_SUB('$fecha_inicio', INTERVAL 6 MONTH) AND '$fecha_fin 23:59:59'
    GROUP BY DATE_FORMAT(fecha, '%Y-%m')
    ORDER BY mes")->fetchAll();

// Productos más vendidos
$top_productos = $pdo->query("SELECT 
    p.nombre,
    SUM(vd.cantidad) as total_vendido,
    SUM(vd.subtotal) as monto_total
    FROM venta_detalles vd
    JOIN productos p ON vd.producto_id = p.id
    JOIN ventas v ON vd.venta_id = v.id
    WHERE v.fecha BETWEEN '$fecha_inicio' AND '$fecha_fin 23:59:59'
    GROUP BY p.nombre
    ORDER BY total_vendido DESC
    LIMIT 5")->fetchAll();

// Ventas por mesero
$ventas_meseros = $pdo->query("SELECT 
    u.nombre_completo,
    COUNT(*) as total_ventas,
    SUM(v.total) as monto_total
    FROM ventas v
    JOIN usuarios u ON v.mesero_id = u.id
    WHERE v.fecha BETWEEN '$fecha_inicio' AND '$fecha_fin 23:59:59'
    GROUP BY u.nombre_completo
    ORDER BY monto_total DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Cafesoft</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
    :root {
        --primary: #6F4E37; --secondary: #E6CCB2; --accent: #D4A76A;
        --light: #F9F5F0; --dark: #3E2723; --success: #4CAF50;
        --warning: #FF9800; --danger: #F44336;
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
    
    .chart-container {
        position: relative;
        height: 300px;
        margin-bottom: 30px;
    }
    
    .filter-form {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        align-items: center;
    }
    
    .filter-form input, .filter-form button {
        padding: 8px 12px;
        border-radius: 5px;
        border: 1px solid #ddd;
    }
    
    .filter-form button {
        background: var(--primary);
        color: white;
        border: none;
        cursor: pointer;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }
    
    th {
        background: var(--primary);
        color: white;
    }
    
    tr:hover {
        background-color: #f9f9f9;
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
    
    @media (max-width: 768px) {
        .sidebar {
            width: 70px;
        }
        
        .sidebar-text {
            display: none;
        }
        
        .sidebar-item {
            justify-content: center;
        }
        
        .sidebar-item i {
            margin-right: 0;
        }
        
        .filter-form {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo" style="font-weight: bold; font-size: 1.3rem;">Cafetería Deliciosa</div>
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['usuario_nombre'], 0, 1)) ?></div>
            <span><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></span>
            <a href="logout.php" class="logout-btn" title="Cerrar sesión">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </header>
    
    <div class="main-container">
        <nav class="sidebar">
            <a href="dashboard.php" class="sidebar-item">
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
            <a href="reportes.php" class="sidebar-item active">
                <i class="fas fa-chart-bar"></i>
                <span class="sidebar-text">Reportes</span>
            </a>
            <?php if ($_SESSION['usuario_tipo'] === 'admin'): ?>
           
            <?php endif; ?>
        </nav>
        
        <main class="main-content">
            <h1 style="margin-top: 0;">Reportes y Estadísticas</h1>
            
            <div class="card">
                <div class="filter-form">
                    <form method="GET">
                        <label for="fecha_inicio">Desde:</label>
                        <input type="date" name="fecha_inicio" value="<?= $fecha_inicio ?>">
                        
                        <label for="fecha_fin">Hasta:</label>
                        <input type="date" name="fecha_fin" value="<?= $fecha_fin ?>">
                        
                        <button type="submit">Filtrar</button>
                    </form>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--primary);">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        <div class="stat-value"><?= $ventas_totales['total'] ?? 0 ?></div>
                        <div class="stat-label">Ventas Totales</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--success);">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-value">$<?= number_format($ventas_totales['monto'] ?? 0, 2) ?></div>
                        <div class="stat-label">Ingresos Totales</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--accent);">
                            <i class="fas fa-coffee"></i>
                        </div>
                        <div class="stat-value"><?= $productos_vendidos['total'] ?? 0 ?></div>
                        <div class="stat-label">Productos Vendidos</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon" style="background: var(--warning);">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="stat-value"><?= count($ventas_meseros) ?></div>
                        <div class="stat-label">Meseros Activos</div>
                    </div>
                </div>
                
                <div class="card-title">Ventas Mensuales</div>
                <div class="chart-container">
                    <canvas id="ventasChart"></canvas>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <div class="card-title">Productos Más Vendidos</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($top_productos as $producto): ?>
                                <tr>
                                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                                    <td><?= $producto['total_vendido'] ?></td>
                                    <td>$<?= number_format($producto['monto_total'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div>
                        <div class="card-title">Ventas por Mesero</div>
                        <table>
                            <thead>
                                <tr>
                                    <th>Mesero</th>
                                    <th>Ventas</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ventas_meseros as $mesero): ?>
                                <tr>
                                    <td><?= htmlspecialchars($mesero['nombre_completo']) ?></td>
                                    <td><?= $mesero['total_ventas'] ?></td>
                                    <td>$<?= number_format($mesero['monto_total'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    // Gráfico de ventas mensuales
    const ventasCtx = document.getElementById('ventasChart').getContext('2d');
    const ventasChart = new Chart(ventasCtx, {
        type: 'bar',
        data: {
            labels: [<?= implode(',', array_map(function($v) { return "'" . date('M Y', strtotime($v['mes'] . '-01')) . "'"; }, $ventas_mes)) ?>],
            datasets: [{
                label: 'Ventas Mensuales',
                data: [<?= implode(',', array_column($ventas_mes, 'cantidad')) ?>],
                backgroundColor: 'rgba(111, 78, 55, 0.7)',
                borderColor: 'rgba(111, 78, 55, 1)',
                borderWidth: 1
            }, {
                label: 'Ingresos Mensuales',
                data: [<?= implode(',', array_column($ventas_mes, 'monto')) ?>],
                backgroundColor: 'rgba(212, 167, 106, 0.7)',
                borderColor: 'rgba(212, 167, 106, 1)',
                borderWidth: 1,
                type: 'line',
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Cantidad de Ventas'
                    }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Monto ($)'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    </script>
</body>
</html>
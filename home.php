<?php
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

$productos = getProductos();
$ventas = getVentas();

// Calcular estadísticas
$totalVentas = array_sum(array_column($ventas, 'total'));
$totalProductosVendidos = 0;
$crecimiento = 12.4; // Simulado
?>
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Panel de Control</h1>
    <p class="text-gray-600">Bienvenido de nuevo, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?>. Aquí puedes gestionar tu cafetería.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Tarjeta: Gestionar Productos -->
    <div class="card dashboard-card">
        <div class="dashboard-card-icon">
            <i class="fas fa-coffee"></i>
        </div>
        <h3 class="text-xl font-semibold mb-2">Gestionar Productos</h3>
        <p class="text-gray-600 mb-4"><?= count($productos) ?> productos registrados</p>
        <button id="btn-add-product" class="btn-primary">Añadir producto</button>
    </div>
    
    <!-- Tarjeta: Registrar Ventas -->
    <div class="card dashboard-card">
        <div class="dashboard-card-icon">
            <i class="fas fa-cash-register"></i>
        </div>
        <h3 class="text-xl font-semibold mb-2">Registrar Ventas</h3>
        <p class="text-gray-600 mb-4"><?= count($ventas) ?> ventas registradas</p>
        <button id="btn-go-ventas" class="btn-primary">Ir a Ventas</button>
    </div>
    
    <!-- Tarjeta: Ver Reportes -->
    <div class="card dashboard-card">
        <div class="dashboard-card-icon">
            <i class="fas fa-chart-line"></i>
        </div>
        <h3 class="text-xl font-semibold mb-2">Ver Reportes</h3>
        <p class="text-gray-600 mb-4">$<?= number_format($totalVentas, 2) ?> en ventas</p>
        <button id="btn-go-reportes" class="btn-primary">Ver Reportes</button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Últimos productos -->
    <div class="card p-6">
        <h2 class="text-xl font-semibold mb-4">Últimos Productos Añadidos</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th class="text-left p-3">Producto</th>
                        <th class="text-left p-3">Categoría</th>
                        <th class="text-left p-3">Precio</th>
                        <th class="text-left p-3">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $ultimosProductos = array_slice(array_reverse($productos), 0, 3);
                    foreach ($ultimosProductos as $product): ?>
                        <tr>
                            <td class="p-3 border-b">
                                <div class="flex items-center">
                                    <img src="<?= htmlspecialchars($product['foto_url']) ?>" alt="<?= htmlspecialchars($product['nombre']) ?>" class="product-img mr-3">
                                    <div>
                                        <div class="font-medium"><?= htmlspecialchars($product['nombre']) ?></div>
                                        <div class="text-sm text-gray-600"><?= htmlspecialchars($product['descripcion']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 border-b"><?= htmlspecialchars($product['categoria']) ?></td>
                            <td class="p-3 border-b">$<?= number_format($product['precio'], 2) ?></td>
                            <td class="p-3 border-b">
                                <span class="badge <?= $product['activo'] ? 'badge-active' : 'badge-inactive' ?>">
                                    <?= $product['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Actividad reciente -->
    <div class="card p-6">
        <h2 class="text-xl font-semibold mb-4">Actividad Reciente</h2>
        <div class="space-y-4">
            <!-- Actividad 1 -->
            <div class="flex items-start">
                <div class="bg-blue-100 p-2 rounded-full mr-3">
                    <i class="fas fa-coffee text-blue-600"></i>
                </div>
                <div>
                    <p class="font-medium">Nuevo producto añadido</p>
                    <p class="text-sm text-gray-600">"Mocha Especial" fue añadido al menú</p>
                    <p class="text-xs text-gray-500 mt-1">Hace 2 horas</p>
                </div>
            </div>
            
            <!-- Actividad 2 -->
            <div class="flex items-start">
                <div class="bg-green-100 p-2 rounded-full mr-3">
                    <i class="fas fa-cash-register text-green-600"></i>
                </div>
                <div>
                    <p class="font-medium">Venta realizada</p>
                    <p class="text-sm text-gray-600">Pedido #1025 completado - $350.00</p>
                    <p class="text-xs text-gray-500 mt-1">Hace 4 horas</p>
                </div>
            </div>
            
            <!-- Actividad 3 -->
            <div class="flex items-start">
                <div class="bg-purple-100 p-2 rounded-full mr-3">
                    <i class="fas fa-user text-purple-600"></i>
                </div>
                <div>
                    <p class="font-medium">Nuevo empleado</p>
                    <p class="text-sm text-gray-600">Laura Martínez se unió al equipo</p>
                    <p class="text-xs text-gray-500 mt-1">Ayer</p>
                </div>
            </div>
        </div>
    </div>
</div>
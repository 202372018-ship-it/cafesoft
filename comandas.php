<?php
require_once 'conexion.php';
require_once 'funciones.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$esAdmin = ($_SESSION['usuario_tipo'] === 'admin');

$mesas = $pdo->query("SELECT * FROM mesas ORDER BY numero")->fetchAll(PDO::FETCH_ASSOC);
$productos = $pdo->query("SELECT * FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear_comanda'])) {
        $mesa_id = $_POST['mesa_id'];
        $productos_comanda = $_POST['productos'] ?? [];
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO comandas (mesa_id, usuario_id) VALUES (?, ?)");
            $stmt->execute([$mesa_id, $_SESSION['usuario_id']]);
            $comanda_id = $pdo->lastInsertId();
            
            $total = 0;
            
            foreach ($productos_comanda as $producto_id => $cantidad) {
                if ($cantidad > 0) {
                    $producto = $pdo->query("SELECT precio FROM productos WHERE id = $producto_id")->fetch(PDO::FETCH_ASSOC);
                    $subtotal = $producto['precio'] * $cantidad;
                    $total += $subtotal;
                    
                    $stmt = $pdo->prepare("INSERT INTO comanda_detalles (comanda_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$comanda_id, $producto_id, $cantidad, $producto['precio']]);
                }
            }
            
            $stmt = $pdo->prepare("UPDATE comandas SET total = ? WHERE id = ?");
            $stmt->execute([$total, $comanda_id]);
            
            $stmt = $pdo->prepare("UPDATE mesas SET estado = 'ocupada' WHERE id = ?");
            $stmt->execute([$mesa_id]);
            
            $pdo->commit();
            $_SESSION['mensaje'] = "Comanda #$comanda_id creada exitosamente!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error al crear comanda: " . $e->getMessage();
        }
        
        header("Location: comandas.php");
        exit;
    }
    
    if (isset($_POST['agregar_productos'])) {
        $comanda_id = $_POST['comanda_id'];
        $productos_agregar = $_POST['productos'] ?? [];
        
        try {
            $pdo->beginTransaction();
            $total = 0;
            
            foreach ($productos_agregar as $producto_id => $cantidad) {
                if ($cantidad > 0) {
                    $producto = $pdo->query("SELECT precio FROM productos WHERE id = $producto_id")->fetch(PDO::FETCH_ASSOC);
                    $subtotal = $producto['precio'] * $cantidad;
                    $total += $subtotal;
                    
                    $stmt = $pdo->prepare("SELECT id, cantidad FROM comanda_detalles WHERE comanda_id = ? AND producto_id = ?");
                    $stmt->execute([$comanda_id, $producto_id]);
                    $existe = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($existe) {
                        $nueva_cantidad = $existe['cantidad'] + $cantidad;
                        $stmt = $pdo->prepare("UPDATE comanda_detalles SET cantidad = ? WHERE id = ?");
                        $stmt->execute([$nueva_cantidad, $existe['id']]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO comanda_detalles (comanda_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$comanda_id, $producto_id, $cantidad, $producto['precio']]);
                    }
                }
            }
            
            $stmt = $pdo->prepare("UPDATE comandas SET total = total + ? WHERE id = ?");
            $stmt->execute([$total, $comanda_id]);
            
            $pdo->commit();
            $_SESSION['mensaje'] = "Productos agregados a la comanda #$comanda_id";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error al agregar productos: " . $e->getMessage();
        }
        
        header("Location: comandas.php");
        exit;
    }
    
    if (isset($_POST['cambiar_estado'])) {
        $comanda_id = $_POST['comanda_id'];
        $nuevo_estado = $_POST['nuevo_estado'];
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE comandas SET estado = ? WHERE id = ?");
            $stmt->execute([$nuevo_estado, $comanda_id]);
            
            if ($nuevo_estado === 'completada') {
                $stmt = $pdo->prepare("SELECT mesa_id FROM comandas WHERE id = ?");
                $stmt->execute([$comanda_id]);
                $comanda = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($comanda) {
                    $stmt = $pdo->prepare("UPDATE mesas SET estado = 'libre' WHERE id = ?");
                    $stmt->execute([$comanda['mesa_id']]);
                }
            }
            
            $pdo->commit();
            $_SESSION['mensaje'] = "Estado de comanda #$comanda_id actualizado";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error al actualizar estado: " . $e->getMessage();
        }
        
        header("Location: comandas.php");
        exit;
    }
}

if ($esAdmin) {
    $comandas = $pdo->query("
        SELECT c.*, m.numero as mesa_numero, u.nombre_completo as mesero 
        FROM comandas c
        JOIN mesas m ON c.mesa_id = m.id
        JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.estado != 'completada'
        ORDER BY c.fecha_creacion DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $comandas = $pdo->query("
        SELECT c.*, m.numero as mesa_numero 
        FROM comandas c
        JOIN mesas m ON c.mesa_id = m.id
        WHERE c.usuario_id = {$_SESSION['usuario_id']} AND c.estado != 'completada'
        ORDER BY c.fecha_creacion DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comandas - Cafesoft</title>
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
    
    .btn {
        padding: 8px 15px;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        font-size: 14px;
        transition: all 0.2s;
    }
    
    .btn-sm {
        padding: 6px 10px;
        font-size: 13px;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--dark);
    }
    
    .btn-success {
        background: var(--success);
        color: white;
    }
    
    .btn-warning {
        background: var(--warning);
        color: white;
    }
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-info {
        background: var(--info);
        color: white;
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
    
    .badge {
        padding: 3px 8px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .badge-success {
        background: #e6f4ea;
        color: var(--success);
    }
    
    .badge-warning {
        background: #fff3e0;
        color: var(--warning);
    }
    
    .badge-info {
        background: #e3f2fd;
        color: var(--info);
    }
    
    .badge-danger {
        background: #fce8e6;
        color: var(--danger);
    }
    
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 10px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        padding: 20px;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .close {
        font-size: 24px;
        cursor: pointer;
    }
    
    .alert {
        padding: 10px 15px;
        border-radius: 5px;
        margin-bottom: 15px;
    }
    
    .alert-success {
        background: #e6f4ea;
        color: var(--success);
    }
    
    .alert-danger {
        background: #fce8e6;
        color: var(--danger);
    }
    
    .form-group {
        margin-bottom: 15px;
    }
    
    .form-control {
        width: 100%;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 16px;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
    }
    
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    
    .product-card {
        border: 1px solid #eee;
        padding: 10px;
        border-radius: 8px;
        text-align: center;
    }
    
    .product-name {
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .product-price {
        color: var(--primary);
        margin-bottom: 10px;
    }
    
    .quantity-input {
        width: 60px;
        text-align: center;
        padding: 5px;
        border: 1px solid #ddd;
        border-radius: 5px;
    }
    
    .comanda-detalle {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #eee;
    }
    
    .detalle-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px dashed #eee;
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
        
        table {
            display: block;
            overflow-x: auto;
        }
        
        .product-grid {
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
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
            <a href="comandas.php" class="sidebar-item active">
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
            <?php if ($_SESSION['usuario_tipo'] === 'admin'): ?>
           
            <?php endif; ?>
        </nav>
        
        <main class="main-content">
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_SESSION['mensaje']) ?>
                    <?php unset($_SESSION['mensaje']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-title">
                    <span>Lista de Comandas</span>
                    <button class="btn btn-primary" onclick="mostrarModalNuevaComanda()">
                        <i class="fas fa-plus"></i> Nueva Comanda
                    </button>
                </div>
                
                <?php if (empty($comandas)): ?>
                    <p>No hay comandas activas</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mesa</th>
                                <?php if ($esAdmin): ?><th>Mesero</th><?php endif; ?>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($comandas as $comanda): ?>
                            <tr>
                                <td>#<?= $comanda['id'] ?></td>
                                <td><?= $comanda['mesa_numero'] ?></td>
                                <?php if ($esAdmin): ?><td><?= $comanda['mesero'] ?? '-' ?></td><?php endif; ?>
                                <td>$<?= number_format($comanda['total'], 2) ?></td>
                                <td>
                                    <span class="badge <?= 
                                        $comanda['estado'] === 'pendiente' ? 'badge-warning' : 
                                        ($comanda['estado'] === 'en_proceso' ? 'badge-info' : 'badge-success') 
                                    ?>">
                                        <?= ucfirst(str_replace('_', ' ', $comanda['estado'])) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($comanda['fecha_creacion'])) ?></td>
                                <td>
                                    <button class="btn btn-info btn-sm" title="Ver detalle" onclick="verDetalleComanda(<?= $comanda['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-warning btn-sm" title="Agregar productos" onclick="mostrarModalAgregarProductos(<?= $comanda['id'] ?>)">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <?php if ($esAdmin): ?>
                                    <button class="btn btn-primary btn-sm" title="Cambiar estado" onclick="mostrarModalCambiarEstado(<?= $comanda['id'] ?>, '<?= $comanda['estado'] ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <div id="modalNuevaComanda" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nueva Comanda</h3>
                <span class="close" onclick="cerrarModal('modalNuevaComanda')">&times;</span>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label for="mesa_id">Mesa:</label>
                    <select name="mesa_id" id="mesa_id" class="form-control" required>
                        <option value="">Seleccione una mesa</option>
                        <?php foreach ($mesas as $mesa): ?>
                            <?php if ($mesa['estado'] === 'libre'): ?>
                                <option value="<?= $mesa['id'] ?>">
                                    <?= $mesa['numero'] ?> (<?= $mesa['ubicacion'] ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <h4>Seleccionar Productos:</h4>
                <div class="product-grid">
                    <?php foreach ($productos as $producto): ?>
                    <div class="product-card">
                        <div class="product-name"><?= $producto['nombre'] ?></div>
                        <div class="product-price">$<?= number_format($producto['precio'], 2) ?></div>
                        <input type="number" name="productos[<?= $producto['id'] ?>]" 
                               min="0" value="0" class="quantity-input" placeholder="Cantidad">
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 20px; text-align: right;">
                    <button type="button" class="btn" onclick="cerrarModal('modalNuevaComanda')">Cancelar</button>
                    <button type="submit" name="crear_comanda" class="btn btn-primary">Crear Comanda</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="modalAgregarProductos" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Agregar Productos a Comanda</h3>
                <span class="close" onclick="cerrarModal('modalAgregarProductos')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="comanda_id" id="comanda_id_agregar">
                
                <h4>Seleccionar Productos:</h4>
                <div class="product-grid">
                    <?php foreach ($productos as $producto): ?>
                    <div class="product-card">
                        <div class="product-name"><?= $producto['nombre'] ?></div>
                        <div class="product-price">$<?= number_format($producto['precio'], 2) ?></div>
                        <input type="number" name="productos[<?= $producto['id'] ?>]" 
                               min="0" value="0" class="quantity-input" placeholder="Cantidad">
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 20px; text-align: right;">
                    <button type="button" class="btn" onclick="cerrarModal('modalAgregarProductos')">Cancelar</button>
                    <button type="submit" name="agregar_productos" class="btn btn-primary">Agregar Productos</button>
                </div>
            </form>
        </div>
    </div>
    
    <div id="modalDetalleComanda" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Detalle de Comanda #<span id="comanda_id_detalle"></span></h3>
                <span class="close" onclick="cerrarModal('modalDetalleComanda')">&times;</span>
            </div>
            <div id="detalle-comanda-content">
            </div>
            <div style="margin-top: 20px; text-align: right;">
                <button type="button" class="btn" onclick="cerrarModal('modalDetalleComanda')">Cerrar</button>
            </div>
        </div>
    </div>
    
    <div id="modalCambiarEstado" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Cambiar Estado de Comanda</h3>
                <span class="close" onclick="cerrarModal('modalCambiarEstado')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="comanda_id" id="comanda_id_estado">
                
                <div class="form-group">
                    <label for="nuevo_estado">Nuevo Estado:</label>
                    <select name="nuevo_estado" id="nuevo_estado" class="form-control" required>
                        <option value="pendiente">Pendiente</option>
                        <option value="en_proceso">En Proceso</option>
                        <option value="completada">Completada</option>
                    </select>
                </div>
                
                <div style="margin-top: 20px; text-align: right;">
                    <button type="button" class="btn" onclick="cerrarModal('modalCambiarEstado')">Cancelar</button>
                    <button type="submit" name="cambiar_estado" class="btn btn-primary">Actualizar Estado</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    function mostrarModalNuevaComanda() {
        document.getElementById('modalNuevaComanda').style.display = 'flex';
    }
    
    function mostrarModalAgregarProductos(comanda_id) {
        document.getElementById('comanda_id_agregar').value = comanda_id;
        document.getElementById('modalAgregarProductos').style.display = 'flex';
    }
    
    function mostrarModalCambiarEstado(comanda_id, estado_actual) {
        document.getElementById('comanda_id_estado').value = comanda_id;
        document.getElementById('nuevo_estado').value = estado_actual;
        document.getElementById('modalCambiarEstado').style.display = 'flex';
    }
    
    function cerrarModal(id) {
        document.getElementById(id).style.display = 'none';
    }
    
    function verDetalleComanda(comanda_id) {
        document.getElementById('comanda_id_detalle').textContent = comanda_id;
        
        fetch(`obtener_detalle_comanda.php?id=${comanda_id}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById('detalle-comanda-content').innerHTML = data;
                document.getElementById('modalDetalleComanda').style.display = 'flex';
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('detalle-comanda-content').innerHTML = '<p>Error al cargar los detalles</p>';
                document.getElementById('modalDetalleComanda').style.display = 'flex';
            });
    }
    
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
    </script>
</body>
</html>
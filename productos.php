<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

// Obtener lista de productos
$productos = $pdo->query("SELECT * FROM productos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario de agregar/editar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $nombre = $_POST['nombre'] ?? '';
    $precio = $_POST['precio'] ?? 0;
    $categoria = $_POST['categoria'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $activo = isset($_POST['activo']) ? 1 : 0;

    if (!empty($nombre) && $precio > 0) {
        if ($id) {
            // Editar producto existente
            $stmt = $pdo->prepare("UPDATE productos SET nombre = ?, precio = ?, categoria = ?, descripcion = ?, activo = ? WHERE id = ?");
            $stmt->execute([$nombre, $precio, $categoria, $descripcion, $activo, $id]);
            $mensaje = "Producto actualizado correctamente";
        } else {
            // Agregar nuevo producto
            $stmt = $pdo->prepare("INSERT INTO productos (nombre, precio, categoria, descripcion, activo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $precio, $categoria, $descripcion, $activo]);
            $mensaje = "Producto agregado correctamente";
        }
        header("Location: productos.php?mensaje=" . urlencode($mensaje));
        exit;
    } else {
        $error = "Nombre y precio son requeridos";
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: productos.php?mensaje=" . urlencode("Producto eliminado correctamente"));
    exit;
}

// Obtener producto para editar
$producto_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    $producto_editar = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Cafesoft</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    
    .badge-danger {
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
        max-width: 500px;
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
            <a href="productos.php" class="sidebar-item active">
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
            <?php if (isset($_GET['mensaje'])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_GET['mensaje']) ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-title">
                    <span>Lista de Productos</span>
                    <button class="btn btn-primary" onclick="abrirModal()">
                        <i class="fas fa-plus"></i> Nuevo Producto
                    </button>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td>$<?= number_format($producto['precio'], 2) ?></td>
                            <td><?= htmlspecialchars($producto['categoria']) ?></td>
                            <td>
                                <span class="badge <?= $producto['activo'] ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $producto['activo'] ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td>
                                <a href="productos.php?editar=<?= $producto['id'] ?>" class="btn btn-warning">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="productos.php?eliminar=<?= $producto['id'] ?>" class="btn btn-danger" onclick="return confirm('¿Eliminar este producto?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Modal para agregar/editar producto -->
    <div id="productoModal" class="modal" style="<?= $producto_editar ? 'display: flex;' : '' ?>">
        <div class="modal-content">
            <div class="modal-header">
                <h3><?= $producto_editar ? 'Editar Producto' : 'Nuevo Producto' ?></h3>
                <span class="close" onclick="cerrarModal()">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="id" value="<?= $producto_editar ? $producto_editar['id'] : '' ?>">
                
                <div class="form-group">
                    <label>Nombre</label>
                    <input type="text" class="form-control" name="nombre" 
                           value="<?= $producto_editar ? htmlspecialchars($producto_editar['nombre']) : '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Precio</label>
                    <input type="number" step="0.01" class="form-control" name="precio" 
                           value="<?= $producto_editar ? $producto_editar['precio'] : '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Categoría</label>
                    <select class="form-control" name="categoria" required>
                        <option value="">Seleccionar</option>
                        <option value="Frio" <?= $producto_editar && $producto_editar['categoria'] === 'Frio' ? 'selected' : '' ?>>Bebida Fría</option>
                        <option value="Caliente" <?= $producto_editar && $producto_editar['categoria'] === 'Caliente' ? 'selected' : '' ?>>Bebida Caliente</option>
                        <option value="Reposteria" <?= $producto_editar && $producto_editar['categoria'] === 'Reposteria' ? 'selected' : '' ?>>Repostería</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Descripción</label>
                    <textarea class="form-control" name="descripcion" rows="3"><?= $producto_editar ? htmlspecialchars($producto_editar['descripcion']) : '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="activo" <?= $producto_editar && $producto_editar['activo'] ? 'checked' : '' ?>>
                        Producto activo
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?= $producto_editar ? 'Actualizar' : 'Guardar' ?>
                </button>
                <button type="button" class="btn" onclick="cerrarModal()">Cancelar</button>
            </form>
        </div>
    </div>
    
    <script>
    function abrirModal() {
        document.getElementById('productoModal').style.display = 'flex';
    }
    
    function cerrarModal() {
        document.getElementById('productoModal').style.display = 'none';
        window.location.href = 'productos.php';
    }
    
    // Cerrar modal al hacer clic fuera del contenido
    window.onclick = function(event) {
        const modal = document.getElementById('productoModal');
        if (event.target === modal) {
            cerrarModal();
        }
    }
    </script>
</body>
</html>
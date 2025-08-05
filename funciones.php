<?php
require_once 'conexion.php';

// Obtener usuario actual
function getCurrentUser() {
    if (isset($_SESSION['usuario_id'])) {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['usuario_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return null;
}

// Obtener todos los productos
function getProductos() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM productos");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener un producto por ID
function getProductoById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Guardar un nuevo producto
function addProducto($datos) {
    global $pdo;
    $sql = "INSERT INTO productos (nombre, descripcion, categoria, precio, foto_url, ingredientes, activo) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['nombre'],
        $datos['descripcion'],
        $datos['categoria'],
        $datos['precio'],
        $datos['foto_url'],
        $datos['ingredientes'],
        $datos['activo']
    ]);
}

// Actualizar un producto
function updateProducto($id, $datos) {
    global $pdo;
    $sql = "UPDATE productos SET nombre = ?, descripcion = ?, categoria = ?, precio = ?, 
            foto_url = ?, ingredientes = ?, activo = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $datos['nombre'],
        $datos['descripcion'],
        $datos['categoria'],
        $datos['precio'],
        $datos['foto_url'],
        $datos['ingredientes'],
        $datos['activo'],
        $id
    ]);
}

// Eliminar un producto
function deleteProducto($id) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = ?");
    return $stmt->execute([$id]);
}

// Obtener todas las ventas
function getVentas() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM ventas");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Crear una nueva venta
function createVenta($datos) {
    global $pdo;
    $sql = "INSERT INTO ventas (mesa, mesero_id, total, estado, metodo_pago) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $datos['mesa'],
        $datos['mesero_id'],
        $datos['total'],
        $datos['estado'],
        $datos['metodo_pago']
    ]);
    return $pdo->lastInsertId();
}

// Agregar detalle de venta
function addVentaDetalle($venta_id, $producto_id, $cantidad, $precio_unitario, $subtotal) {
    global $pdo;
    $sql = "INSERT INTO venta_detalles (venta_id, producto_id, cantidad, precio_unitario, subtotal) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$venta_id, $producto_id, $cantidad, $precio_unitario, $subtotal]);
}

// Obtener usuarios
function getUsuarios() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM usuarios");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
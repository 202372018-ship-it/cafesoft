<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'conexion.php';
require_once 'funciones.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$productos = $pdo->query("SELECT * FROM productos WHERE activo = 1 ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agregar_producto'])) {
        $producto_id = $_POST['producto_id'];
        $cantidad = $_POST['cantidad'] ?? 1;
        
        $producto = $pdo->query("SELECT * FROM productos WHERE id = $producto_id")->fetch(PDO::FETCH_ASSOC);
        
        if ($producto) {
            if (isset($_SESSION['carrito'][$producto_id])) {
                $_SESSION['carrito'][$producto_id]['cantidad'] += $cantidad;
            } else {
                $_SESSION['carrito'][$producto_id] = [
                    'id' => $producto['id'],
                    'nombre' => $producto['nombre'],
                    'precio' => $producto['precio'],
                    'cantidad' => $cantidad
                ];
            }
        }
    } elseif (isset($_POST['actualizar_cantidad'])) {
        $producto_id = $_POST['producto_id'];
        $cantidad = $_POST['cantidad'];
        
        if (isset($_POST['cantidad_action'])) {
            $current = $_SESSION['carrito'][$producto_id]['cantidad'];
            if ($_POST['cantidad_action'] === 'increase') {
                $cantidad = $current + 1;
            } else {
                $cantidad = $current - 1;
                if ($cantidad < 1) $cantidad = 1;
            }
        }
        
        if ($cantidad > 0) {
            $_SESSION['carrito'][$producto_id]['cantidad'] = $cantidad;
        } else {
            unset($_SESSION['carrito'][$producto_id]);
        }
    } elseif (isset($_POST['eliminar_producto'])) {
        $producto_id = $_POST['producto_id'];
        unset($_SESSION['carrito'][$producto_id]);
    } elseif (isset($_POST['finalizar_venta'])) {
        $mesa = $_POST['mesa'] ?? '1';
        $metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';
        $total = array_reduce($_SESSION['carrito'], function($sum, $item) {
            return $sum + ($item['precio'] * $item['cantidad']);
        }, 0);
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO ventas (mesa, mesero_id, total, metodo_pago) VALUES (?, ?, ?, ?)");
            $stmt->execute([$mesa, $_SESSION['usuario_id'], $total, $metodo_pago]);
            $venta_id = $pdo->lastInsertId();
            
            foreach ($_SESSION['carrito'] as $item) {
                $stmt = $pdo->prepare("INSERT INTO venta_detalles (venta_id, producto_id, cantidad, precio_unitario, subtotal) 
                                      VALUES (?, ?, ?, ?, ?)");
                $subtotal = $item['precio'] * $item['cantidad'];
                $stmt->execute([$venta_id, $item['id'], $item['cantidad'], $item['precio'], $subtotal]);
            }
            
            $pdo->commit();
            $_SESSION['carrito'] = []; 
            $mensaje = "Venta registrada exitosamente! N° $venta_id - Total: $" . number_format($total, 2);
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error al procesar la venta: " . $e->getMessage();
        }
    }
}

$subtotal = array_reduce($_SESSION['carrito'], function($sum, $item) {
    return $sum + ($item['precio'] * $item['cantidad']);
}, 0);

$iva = $subtotal * 0.16;
$total = $subtotal + $iva;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventas - Cafesoft</title>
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
    
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .product-card {
        background: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 3px 5px rgba(0,0,0,0.1);
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .product-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .product-image {
        height: 120px;
        width: 100%;
        object-fit: cover;
    }
    
    .product-info {
        padding: 10px;
    }
    
    .product-name {
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .product-price {
        color: var(--primary);
        font-weight: bold;
    }
    
    .quantity-control {
        display: flex;
        align-items: center;
    }
    
    .quantity-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--secondary);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: none;
    }
    
    .quantity-input {
        width: 50px;
        text-align: center;
        margin: 0 5px;
    }
    
    .totals {
        background: #f9f9f9;
        padding: 15px;
        border-radius: 10px;
        margin-top: 20px;
    }
    
    .totals-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }
    
    .totals-total {
        font-weight: bold;
        font-size: 1.2rem;
        border-top: 1px solid #ddd;
        padding-top: 10px;
    }
    
    .payment-method {
        display: flex;
        align-items: center;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 5px;
        margin-bottom: 10px;
        cursor: pointer;
    }
    
    .payment-method.selected {
        border-color: var(--primary);
        background: #f9f5f0;
    }
    
    .payment-method input {
        margin-right: 10px;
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
        
        .product-grid {
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        }
    }
    </style>
</head>
<div id="chat-container" style="position: fixed; bottom: 20px; right: 20px; width: 300px; background: white; border-radius: 10px; box-shadow: 0 0 20px rgba(0,0,0,0.2); z-index: 1000; display: none;">
    <div style="background: #6F4E37; color: white; padding: 10px; border-top-left-radius: 10px; border-top-right-radius: 10px; display: flex; justify-content: space-between; align-items: center;">
        <h3 style="margin: 0;">Chat Interno</h3>
        <button id="close-chat" style="background: none; border: none; color: white; cursor: pointer;">×</button>
    </div>
    <div id="chat-messages" style="height: 300px; overflow-y: auto; padding: 10px;"></div>
    <div style="padding: 10px; border-top: 1px solid #eee; display: flex;">
        <input type="text" id="chat-input" placeholder="Escribe un mensaje..." style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
        <button id="send-chat" style="margin-left: 5px; background: #6F4E37; color: white; border: none; border-radius: 5px; padding: 8px 15px; cursor: pointer;">Enviar</button>
    </div>
</div>
<button id="chat-toggle" style="position: fixed; bottom: 20px; right: 20px; background: #6F4E37; color: white; border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 20px; cursor: pointer; box-shadow: 0 0 10px rgba(0,0,0,0.2);">💬</button>

<script>
const chatContainer = document.getElementById('chat-container');
const chatToggle = document.getElementById('chat-toggle');
const closeChat = document.getElementById('close-chat');
const chatMessages = document.getElementById('chat-messages');
const chatInput = document.getElementById('chat-input');
const sendChat = document.getElementById('send-chat');

chatToggle.addEventListener('click', () => {
    chatContainer.style.display = chatContainer.style.display === 'none' ? 'block' : 'none';
    if (chatContainer.style.display === 'block') {
        loadMessages();
    }
});

closeChat.addEventListener('click', () => {
    chatContainer.style.display = 'none';
});

// Load messages
function loadMessages() {
    fetch('chat.php')
        .then(response => response.json())
        .then(messages => {
            chatMessages.innerHTML = '';
            messages.reverse().forEach(msg => {
                const messageDiv = document.createElement('div');
                messageDiv.style.marginBottom = '10px';
                messageDiv.style.padding = '8px';
                messageDiv.style.backgroundColor = msg.usuario_id == <?= $_SESSION['usuario_id'] ?? 0 ?> ? '#E6CCB2' : '#f5f5f5';
                messageDiv.style.borderRadius = '5px';
                
                const userSpan = document.createElement('span');
                userSpan.style.fontWeight = 'bold';
                userSpan.textContent = msg.nombre_completo + ': ';
                
                const messageSpan = document.createElement('span');
                messageSpan.textContent = msg.mensaje;
                
                const timeSpan = document.createElement('div');
                timeSpan.style.fontSize = '0.8em';
                timeSpan.style.color = '#666';
                timeSpan.textContent = new Date(msg.fecha_envio).toLocaleTimeString();
                
                messageDiv.appendChild(userSpan);
                messageDiv.appendChild(messageSpan);
                messageDiv.appendChild(timeSpan);
                
                chatMessages.appendChild(messageDiv);
            });
            chatMessages.scrollTop = chatMessages.scrollHeight;
        });
}

function sendMessage() {
    const message = chatInput.value.trim();
    if (message) {
        fetch('chat.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ mensaje: message })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                chatInput.value = '';
                loadMessages();
            }
        });
    }
}

sendChat.addEventListener('click', sendMessage);
chatInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
        sendMessage();
    }
});

setInterval(() => {
    if (chatContainer.style.display === 'block') {
        loadMessages();
    }
}, 5000);
</script>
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
            <a href="ventas.php" class="sidebar-item active">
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
            <?php if (isset($mensaje)): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-title">
                    <span>Registro de Ventas</span>
                    <div>
                        <span style="margin-right: 15px;">Mesa: 
                            <input type="text" id="mesaInput" value="1" style="width: 50px; padding: 5px; border-radius: 5px; border: 1px solid #ddd;">
                        </span>
                        <span id="meseroDisplay">Mesero: <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></span>
                    </div>
                </div>
                
                <h3>Productos Disponibles</h3>
                <div class="product-grid">
                    <?php foreach ($productos as $producto): ?>
                    <div class="product-card" onclick="agregarProducto(<?= $producto['id'] ?>)">
                        <div class="product-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-coffee" style="font-size: 40px; color: #6F4E37;"></i>
                        </div>
                        <div class="product-info">
                            <div class="product-name"><?= htmlspecialchars($producto['nombre']) ?></div>
                            <div class="product-price">$<?= number_format($producto['precio'], 2) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <h3>Productos en la Orden</h3>
                <?php if (empty($_SESSION['carrito'])): ?>
                    <p>No hay productos en la orden</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                                <th>Subtotal</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['carrito'] as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nombre']) ?></td>
                                <td>$<?= number_format($item['precio'], 2) ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="producto_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="cantidad" value="<?= $item['cantidad'] ?>">
                                        <div class="quantity-control">
                                            <button type="submit" name="actualizar_cantidad" class="quantity-btn" 
                                                    onclick="this.form.querySelector('input[name=\'cantidad_action\']').value='decrease'">-</button>
                                            <input type="number" name="cantidad_display" class="quantity-input" 
                                                   value="<?= $item['cantidad'] ?>" min="1" onchange="this.form.elements['cantidad'].value=this.value; this.form.submit()">
                                            <button type="submit" name="actualizar_cantidad" class="quantity-btn" 
                                                    onclick="this.form.querySelector('input[name=\'cantidad_action\']').value='increase'">+</button>
                                            <input type="hidden" name="cantidad_action" value="">
                                        </div>
                                    </form>
                                </td>
                                <td>$<?= number_format($item['precio'] * $item['cantidad'], 2) ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="producto_id" value="<?= $item['id'] ?>">
                                        <button type="submit" name="eliminar_producto" class="btn btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="totals">
                        <div class="totals-row">
                            <span>Subtotal:</span>
                            <span>$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="totals-row">
                            <span>IVA (16%):</span>
                            <span>$<?= number_format($iva, 2) ?></span>
                        </div>
                        <div class="totals-row totals-total">
                            <span>Total:</span>
                            <span>$<?= number_format($total, 2) ?></span>
                        </div>
                    </div>
                    
                    <h3>Método de Pago</h3>
                    <form method="POST" id="pagoForm">
                        <input type="hidden" name="mesa" id="mesaHidden" value="1">
                        
                        <div class="payment-method" onclick="seleccionarPago('efectivo')">
                            <input type="radio" name="metodo_pago" value="efectivo" checked>
                            <div>
                                <div>Efectivo</div>
                                <small>Pago en efectivo al momento</small>
                            </div>
                        </div>
                        
                        <div class="payment-method" onclick="seleccionarPago('tarjeta')">
                            <input type="radio" name="metodo_pago" value="tarjeta">
                            <div>
                                <div>Tarjeta</div>
                                <small>Pago con tarjeta de crédito/débito</small>
                            </div>
                        </div>
                        
                        <div class="payment-method" onclick="seleccionarPago('transferencia')">
                            <input type="radio" name="metodo_pago" value="transferencia">
                            <div>
                                <div>Transferencia</div>
                                <small>Pago mediante transferencia bancaria</small>
                            </div>
                        </div>
                        
                        <button type="submit" name="finalizar_venta" class="btn btn-success" style="margin-top: 20px; width: 100%; padding: 12px;">
                            <i class="fas fa-check-circle"></i> Finalizar Venta
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <form id="addProductForm" method="POST" style="display: none;">
        <input type="hidden" name="producto_id" id="addProductId">
        <input type="hidden" name="cantidad" value="1">
        <input type="hidden" name="agregar_producto">
    </form>
    
    <script>
    function agregarProducto(productoId) {
        document.getElementById('addProductId').value = productoId;
        document.getElementById('addProductForm').submit();
    }
    
    function seleccionarPago(metodo) {
        document.querySelectorAll('.payment-method').forEach(el => {
            el.classList.remove('selected');
        });
        
        document.querySelector(`.payment-method input[value="${metodo}"]`).parentNode.classList.add('selected');
        document.querySelector(`.payment-method input[value="${metodo}"]`).checked = true;
    }
    
    document.getElementById('mesaInput').addEventListener('change', function() {
        document.getElementById('mesaHidden').value = this.value;
    });
    
    document.addEventListener('DOMContentLoaded', function() {
        seleccionarPago('efectivo');
    });
    </script>
</body>
</html>
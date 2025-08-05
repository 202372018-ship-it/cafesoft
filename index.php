<?php
session_start();
require_once 'conexion.php';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = md5($_POST['password'] ?? ''); // Convertir la contraseña a MD5
    
    // Validación con base de datos
    $stmt = $pdo->prepare("SELECT id, password, nombre_completo, tipo_usuario FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Comparación directa de MD5
    if ($usuario && $password === $usuario['password']) {
        // Login exitoso
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
        $_SESSION['usuario_tipo'] = $usuario['tipo_usuario'];
        
        // Recordar usuario si está marcado
        if (isset($_POST['remember'])) {
            setcookie('remember_user', $username, time() + (30 * 24 * 60 * 60), '/');
        }
        
        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}

// Obtener pedidos pendientes si es admin (solo para mostrar en el login)
$pedidos_pendientes = [];
if (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin') {
    $stmt = $pdo->query("SELECT p.*, u.nombre_completo FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id WHERE p.estado = 'pendiente' ORDER BY p.fecha_creacion DESC LIMIT 5");
    $pedidos_pendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Autocompletar usuario si existe cookie
$rememberedUser = $_COOKIE['remember_user'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Quetzalcode</title>
    <style>
    :root {
        --primary: #6F4E37; 
        --secondary: #E6CCB2; 
        --accent: #D4A76A;
        --light: #F9F5F0; 
        --dark: #3E2723;
    }
    
    body {
        font-family: 'Poppins', sans-serif;
        background: url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover fixed;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        margin: 0;
    }
    
    .login-container {
        width: 100%;
        max-width: 450px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }
    
    .logo-section {
        background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
        padding: 30px;
        text-align: center;
        color: white;
    }
    
    .logo-section h1 {
        margin: 0;
        font-size: 2.5rem;
    }
    
    .company-name {
        font-size: 1.8rem;
        font-weight: bold;
        margin: 10px 0 0;

    }
    .logo-section {
    position: relative; /* Para posicionamiento relativo */
    padding: 20px; /* Reducir padding para dar más espacio a la imagen */
}

.logo-image {
    max-width: 150px; /* Ajusta según necesites */
    max-height: 100px; /* Ajusta según necesites */
    margin: 0 auto; /* Centrar horizontalmente */
    display: block; /* Necesario para que funcione el margin auto */
     /* Opcional: convierte logo a blanco */
}

.company-name {
    margin-top: 15px; /* Espacio entre logo y nombre */
    font-size: 1.8rem;
    font-weight: bold;
}
    
    .info-section {
        padding: 20px;
        background: var(--light);
        text-align: center;
        border-bottom: 1px solid var(--secondary);
    }
    
    .info-links {
        display: flex;
        justify-content: center;
        gap: 20px;
        margin-top: 15px;
    }
    
    .info-links a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }
    
    .info-links a:hover {
        color: var(--accent);
        text-decoration: underline;
    }
    
    .login-form {
        padding: 30px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--secondary);
        border-radius: 8px;
        font-size: 16px;
        box-sizing: border-box;
        transition: border-color 0.3s;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
    }
    
    .remember-forgot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .remember-me {
        display: flex;
        align-items: center;
    }
    
    .remember-me input {
        margin-right: 8px;
        accent-color: var(--primary);
    }
    
    .forgot-password {
        color: var(--primary);
        text-decoration: none;
        font-size: 0.9rem;
        transition: color 0.3s;
    }
    
    .forgot-password:hover {
        color: var(--accent);
        text-decoration: underline;
    }
    
    .btn {
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(111, 78, 55, 0.3);
    }
    
    .btn-secondary {
        background: var(--light);
        color: var(--primary);
        border: 1px solid var(--primary);
        margin-top: 10px;
    }
    
    .btn-secondary:hover {
        background: var(--primary);
        color: white;
    }
    
    .error {
        color: #F44336;
        margin-bottom: 15px;
        display: block;
        text-align: center;
        font-weight: 500;
    }
    
    /* Estilos para la sección de pedidos */
    .pedidos-section {
        padding: 20px;
        background: var(--light);
        border-top: 1px solid var(--secondary);
    }
    
    .pedidos-section h3 {
        margin-top: 0;
        color: var(--dark);
        text-align: center;
    }
    
    .pedidos-list {
        max-height: 200px;
        overflow-y: auto;
    }
    
    .pedido-item {
        background: white;
        padding: 10px;
        margin-bottom: 10px;
        border-radius: 8px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .pedido-item p {
        margin: 5px 0;
        font-size: 0.9rem;
    }
    
    .pedido-item .cliente {
        font-weight: bold;
        color: var(--primary);
    }
    
    .pedido-item .fecha {
        color: var(--dark);
        font-size: 0.8rem;
    }
    
    .no-pedidos {
        text-align: center;
        color: var(--dark);
        font-style: italic;
    }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo-section">
    <img src="cafesoft.png" alt="Logo de Quetzalcode" class="logo-image">
    <p class="company-name">Quetzalcode</p>
        </div>
        
        <div class="info-section">
            <h3>INFORMACIÓN DE LA EMPRESA</h3>
            <div class="info-links">
                <a href="mailto:quetzalcodesa@gmail.com?subject=Consulta%20desde%20Quetzalcode&body=Hola%20equipo%20Quetzalcode%3A%0D%0A%0D%0AMi%20nombre%20es%3A%20%0D%0A%0D%0AMi%20consulta%20es%3A%20%0D%0A%0D%0A" class="email-link">Email</a>
                <a href="https://wa.me/5216644099036">Teléfono</a>
                <a href="https://quetzalcode.gt.tc/?i=1" target="_blank">Sitio Web</a>
            </div>
        </div>
        
        <?php if (!empty($pedidos_pendientes) && isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin'): ?>
        <div class="pedidos-section">
            <h3>Pedidos Pendientes</h3>
            <div class="pedidos-list">
                <?php foreach ($pedidos_pendientes as $pedido): ?>
                    <div class="pedido-item">
                        <p class="cliente"><?= htmlspecialchars($pedido['nombre_completo']) ?></p>
                        <p><?= htmlspecialchars($pedido['descripcion']) ?></p>
                        <p class="fecha"><?= date('d/m/Y H:i', strtotime($pedido['fecha_creacion'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="login-form">
            <h3>Acceso a usuarios</h3>
            <?php if (isset($error)): ?>
                <span class="error"><?= htmlspecialchars($error) ?></span>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Escribe tu usuario" value="<?= htmlspecialchars($rememberedUser) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Escribe tu contraseña" required>
                </div>
                
                <div class="remember-forgot">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" <?= $rememberedUser ? 'checked' : '' ?>>
                        <label for="remember">Recordar usuario</label>
                    </div>
                   
                </div>
                
                <button type="submit" class="btn btn-primary">Ingresar</button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='registro.php'">Regístrate</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php
session_start();
require_once 'conexion.php';

$error = '';
$success = '';

// Procesar formulario de registro
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = $_POST['email'] ?? '';
    
    // Validaciones
    if (empty($nombre) || empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
        $error = 'Todos los campos marcados con * son obligatorios';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar si el usuario ya existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $existe = $stmt->fetch();

        if ($existe) {
            $error = 'El nombre de usuario o email ya está registrado';
        } else {
            // Crear nuevo usuario con MD5
            $hashed_password = md5($password); // Cambio a MD5 aquí
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_completo, username, password, email, tipo_usuario) VALUES (?, ?, ?, ?, 'empleado')");
            
            try {
                $stmt->execute([$nombre, $username, $hashed_password, $email]);
                $success = 'Registro exitoso. Ahora puedes iniciar sesión.';
                
                // Limpiar campos después de registro exitoso
                $_POST = [];
            } catch (PDOException $e) {
                $error = 'Error al registrar el usuario: ' . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Quetzalcode</title>
    <style>
    /* Tus estilos CSS permanecen igual */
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
    
    .register-container {
        width: 100%;
        max-width: 500px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        overflow: hidden;
    }
    
    .logo-section {
        background: linear-gradient(135deg, var(--primary) 0%, var(--dark) 100%);
        padding: 25px;
        text-align: center;
        color: white;
    }
    
    .logo-section h1 {
        margin: 0;
        font-size: 2rem;
    }
    .logo-image {
    max-width: 150px;
    max-height: 100px;
    margin: 0 auto;
    display: block;
}
    
    .company-name {
        font-size: 1.5rem;
        font-weight: bold;
        margin: 10px 0 0;
    }
    
    .register-form {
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
    
    .form-group label.required::after {
        content: ' *';
        color: #F44336;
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
        margin-top: 10px;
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
    
    .success {
        color: #4CAF50;
        margin-bottom: 15px;
        display: block;
        text-align: center;
        font-weight: 500;
    }
    
    .login-link {
        text-align: center;
        margin-top: 20px;
        color: var(--dark);
    }
    
    .login-link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
    }
    
    .login-link a:hover {
        text-decoration: underline;
    }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo-section">
            <img src="cafesoft.png" alt="Logo de Quetzalcode" class="logo-image">
            <p class="company-name">Quetzalcode</p>
        </div>
        
        <div class="register-form">
            <h2>Crear una cuenta</h2>
            
            <?php if ($error): ?>
                <span class="error"><?= htmlspecialchars($error) ?></span>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <span class="success"><?= htmlspecialchars($success) ?></span>
            <?php endif; ?>
            
            <form method="POST" action="registro.php">
                <div class="form-group">
                    <label for="nombre" class="required">Nombre completo:</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" placeholder="Ingresa tu nombre completo" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="username" class="required">Usuario:</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Crea un nombre de usuario" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="required">Correo electrónico:</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="Ingresa tu email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password" class="required">Contraseña:</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Crea una contraseña (mínimo 6 caracteres)" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="required">Confirmar contraseña:</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repite tu contraseña" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Registrarse</button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='index.php'">Volver al login</button>
            </form>
            
            <div class="login-link">
                ¿Ya tienes una cuenta? <a href="index.php">Inicia sesión aquí</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php
// Iniciar sesión solo si no está ya activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'cafeteria_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// Obtener configuración del sistema solo si la conexión fue exitosa
try {
    if (isset($pdo)) {
        $config = $pdo->query("SELECT * FROM configuracion LIMIT 1")->fetch();
        
        // Si no hay configuración, crear un array vacío para evitar errores
        if (!$config) {
            $config = [];
        }
        
        // Definir constantes de configuración si es necesario
        define('APP_NAME', $config['nombre_app'] ?? 'Cafetería Deliciosa');
    }
} catch (PDOException $e) {
    // Manejar error de consulta sin detener la aplicación completamente
    error_log("Error al obtener configuración: " . $e->getMessage());
    $config = [];
}
?>
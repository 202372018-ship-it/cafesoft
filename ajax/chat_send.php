<?php
require_once '../includes/conexion.php';
require_once '../includes/chat_functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sala_id = $_POST['sala_id'] ?? 0;
    $mensaje = $_POST['mensaje'] ?? '';
    
    if (empty($mensaje)) {
        echo json_encode(['success' => false, 'error' => 'Mensaje vacío']);
        exit;
    }
    
    if (sendMessage($sala_id, $_SESSION['usuario_id'], $mensaje)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Error al enviar mensaje']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
}
?>
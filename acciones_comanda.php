<?php
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comanda_id = $_POST['comanda_id'] ?? null;
    $accion = $_POST['accion'] ?? '';
    
    if (!$comanda_id) {
        echo json_encode(['error' => 'Comanda no especificada']);
        exit;
    }
    
    try {
        if ($accion === 'completar') {
            // Obtener mesa_id de la comanda
            $stmt = $pdo->prepare("SELECT mesa_id FROM comandas WHERE id = ?");
            $stmt->execute([$comanda_id]);
            $comanda = $stmt->fetch();
            
            if (!$comanda) {
                throw new Exception("Comanda no encontrada");
            }
            
            $pdo->beginTransaction();
            
            // Actualizar estado de comanda
            $stmt = $pdo->prepare("UPDATE comandas SET estado = 'completada', fecha_cierre = NOW() WHERE id = ?");
            $stmt->execute([$comanda_id]);
            
            // Liberar mesa
            $stmt = $pdo->prepare("UPDATE mesas SET estado = 'libre' WHERE id = ?");
            $stmt->execute([$comanda['mesa_id']]);
            
            $pdo->commit();
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['error' => 'Acción no válida']);
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['error' => $e->getMessage()]);
    }
}
?>
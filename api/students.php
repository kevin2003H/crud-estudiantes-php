<?php
/**
 * ---------------------------------------------------------
 * 📘 students.php
 * ---------------------------------------------------------
 * Este archivo implementa un CRUD completo para la tabla
 * de estudiantes, incluyendo asociación con cursos y manejo
 * de imágenes de perfil.
 *
 * Endpoints disponibles (según parámetro ?action=):
 *   - list   → Listar todos los estudiantes
 *   - get    → Obtener un estudiante por ID
 *   - create → Crear un nuevo estudiante
 *   - update → Actualizar un estudiante existente
 *   - delete → Eliminar un estudiante
 *
 * Todas las respuestas se devuelven en formato JSON:
 *   { "ok": true|false, "data": [], "msg": "mensaje" }
 * ---------------------------------------------------------
 */
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);


require_once __DIR__ . '/../db.php';        // conexión con la BD (expone $pdo)
header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

/**
 * Envía una respuesta JSON estándar y termina la ejecución.
 * - Limpia el buffer de salida si hay basura previa (avisos, espacios) para garantizar JSON válido.
 */
function respond($ok, $data = null, $msg = '') {
    if (function_exists('ob_get_length') && ob_get_length()) {
        ob_clean();
    }
    echo json_encode(['ok' => $ok, 'data' => $data, 'msg' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}


//
// 🔹 LISTAR ESTUDIANTES
//
if ($action == 'list') {
    $stmt = $pdo->query("SELECT e.*, 
                                GROUP_CONCAT(c.nombre SEPARATOR ', ') AS cursos
                         FROM estudiantes e
                         LEFT JOIN estudiante_curso ec ON e.id = ec.estudiante_id
                         LEFT JOIN cursos c ON ec.curso_id = c.id
                         GROUP BY e.id
                         ORDER BY e.id DESC");
    respond(true, $stmt->fetchAll());
}


///
// 🔹 OBTENER UN ESTUDIANTE POR ID
//
if ($action == 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM estudiantes WHERE id = ?");
    $stmt->execute([$id]);
    respond(true, $stmt->fetch());
}


//
// 🔹 CREAR O ACTUALIZAR ESTUDIANTE
//
if ($action === 'create' || $action === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $ident = trim($_POST['identificacion'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cursos = $_POST['cursos'] ?? []; // 🟢 nuevos datos del formulario

    if (!$nombre || !$ident || !$email)
        respond(false, null, 'Faltan campos obligatorios.');

    // Validar duplicados (identificación o email)
    $sql = "SELECT id FROM estudiantes WHERE (identificacion = ? OR email = ?)";
    $params = [$ident, $email];
    if ($id) {
        $sql .= " AND id != ?";
        $params[] = $id;
    }
    $check = $pdo->prepare($sql);
    $check->execute($params);
    if ($check->fetch()) respond(false, null, 'Identificación o correo ya existen.');

    // 🔹 Manejo de foto (robusto): valida tamaño, error de upload, extensión y mueve a assets/uploads
    $fotoPath = null;
    if (isset($_FILES['foto']) && is_array($_FILES['foto'])) {
        $file = $_FILES['foto'];

        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            // Manejo de errores comunes de subida (limites php.ini, errores varios)
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                respond(false, null, 'La imagen excede el tamaño máximo permitido por el servidor.');
            }
            if ($file['error'] !== UPLOAD_ERR_OK) {
                respond(false, null, 'Error al subir la imagen (código ' . (int)$file['error'] . ').');
            }

            // Validar extensión/MIME simple (puedes endurecer con finfo si lo deseas)
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $permitidas, true)) {
                respond(false, null, 'Formato de imagen no permitido. Usa JPG, PNG, GIF o WEBP.');
            }

            $newName = 'foto_' . uniqid('', true) . '.' . $ext;

            // ⭐ Asegurar que la carpeta uploads existe antes de mover el archivo
            $uploadsDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0777, true);
            }

            $destino = $uploadsDir . $newName;

            // Verificar permisos de carpeta y archivo temporal (diagnóstico)
            $dirWritable = is_writable($uploadsDir);
            $tmpExists = file_exists($file['tmp_name']);
            $tmpIsUploaded = is_uploaded_file($file['tmp_name']);

            if ($tmpIsUploaded && $dirWritable && move_uploaded_file($file['tmp_name'], $destino)) {
                $fotoPath = 'assets/uploads/' . $newName;
            } else {
                $extra = [
                    'dirWritable' => $dirWritable,
                    'tmpExists' => $tmpExists,
                    'tmpIsUploaded' => $tmpIsUploaded,
                    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: null,
                    'file_uploads' => ini_get('file_uploads') ?: null,
                ];
                respond(false, $extra, 'Error al mover la imagen al servidor. Verifica permisos de carpeta y configuración de PHP.');
            }
        }
    }

    // 🔹 CREATE — inserta estudiante y guarda cursos en la tabla pivote
if ($action === 'create') {
    // Insertar nuevo estudiante
    $stmt = $pdo->prepare("INSERT INTO estudiantes (nombre, identificacion, telefono, email, foto)
                           VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nombre, $ident, $telefono, $email, $fotoPath]);
    $nuevoId = $pdo->lastInsertId();

    // 🟢 Guardar cursos seleccionados (si existen)
    if (!empty($_POST['cursos'])) {
        $cursos = $_POST['cursos'];
        $insert = $pdo->prepare("INSERT INTO estudiante_curso (estudiante_id, curso_id) VALUES (?, ?)");
        foreach ($cursos as $cursoId) {
            $insert->execute([$nuevoId, $cursoId]);
        }
    }

    respond(true, null, 'Estudiante creado correctamente.');
} 
// 🔹 UPDATE — mantiene foto previa si no llega nueva; regraba cursos
else {
    // Si no se sube nueva foto, mantener la anterior
    if (!$fotoPath) {
        $old = $pdo->prepare("SELECT foto FROM estudiantes WHERE id=?");
        $old->execute([$id]);
        $fotoPath = $old->fetchColumn();
    }

    // Actualizar los datos del estudiante
    $query = "UPDATE estudiantes SET nombre=?, identificacion=?, telefono=?, email=?, foto=? WHERE id=?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$nombre, $ident, $telefono, $email, $fotoPath, $id]);

    // 🟢 Actualizar cursos seleccionados (borrar antiguos y agregar nuevos)
    $pdo->prepare("DELETE FROM estudiante_curso WHERE estudiante_id=?")->execute([$id]);
    if (!empty($_POST['cursos'])) {
        $cursos = $_POST['cursos'];
        $insert = $pdo->prepare("INSERT INTO estudiante_curso (estudiante_id, curso_id) VALUES (?, ?)");
        foreach ($cursos as $cursoId) {
            $insert->execute([$id, $cursoId]);
        }
    }

    respond(true, null, 'Estudiante actualizado correctamente.');
}

}

// 🔹 ELIMINAR — POST action=delete con id
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) respond(false, null, 'ID inválido.');
     
    // Eliminar foto del servidor si existe
    $stmt = $pdo->prepare("SELECT foto FROM estudiantes WHERE id=?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row && $row['foto'] && file_exists(__DIR__ . '/../' . $row['foto'])) {
        unlink(__DIR__ . '/../' . $row['foto']);
    }
// Eliminar estudiante de la BD
    $stmt = $pdo->prepare("DELETE FROM estudiantes WHERE id=?");
    $stmt->execute([$id]);
    respond(true, null, 'Estudiante eliminado correctamente.');
}
// Si no coincide ninguna acción válida
respond(false, null, 'Acción no válida.');

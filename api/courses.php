<?php
/**
 * ---------------------------------------------------------
 * 📘 courses.php
 * ---------------------------------------------------------
 * Este endpoint devuelve la lista de cursos disponibles.
 * Es consumido por el formulario de estudiantes para mostrar
 * las opciones en el campo de selección múltiple.
 * 
 * 🔹 Método: GET
 * 🔹 Respuesta: JSON con la estructura:
 *    {
 *      "ok": true,
 *      "data": [
 *          { "id": 1, "nombre": "Matemáticas" },
 *          { "id": 2, "nombre": "Inglés" }
 *      ]
 *    }
 * 
 * Si ocurre un error con la base de datos, devuelve:
 *    { "ok": false, "msg": "mensaje del error" }
 * ---------------------------------------------------------
 */

require_once __DIR__ . '/../db.php'; // 🔸 Conexión a la base de datos
header('Content-Type: application/json'); // 🔸 Indicamos que la respuesta será JSON

try {
    // 🔹 Consulta: obtener todos los cursos ordenados alfabéticamente
    $stmt = $pdo->query("SELECT id, nombre FROM cursos ORDER BY nombre ASC");

    // 🔹 Almacenamos todos los resultados en un array asociativo
    $cursos = $stmt->fetchAll();

    // 🔹 Enviamos respuesta exitosa
    echo json_encode(['ok' => true, 'data' => $cursos]);
} catch (PDOException $e) {
    // 🔹 En caso de error, enviamos el mensaje como respuesta JSON
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}

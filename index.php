<!DOCTYPE html>
<html lang="es">
<!--
  ========================================
  CRUD de Estudiantes — Frontend HTML/JS
  ========================================
  Descripción:
    - Interfaz web SPA sencilla (Single Page sin router) con Bootstrap 5 + DataTables + jQuery.
    - Permite crear, listar, editar y eliminar estudiantes con foto (upload multipart) y asignación de cursos (relación N:M).
    - Usa AJAX para comunicarse con `api/students.php` (GET/POST multipart/form-data) y `api/courses.php` (GET).

  Dependencias (CDN):
    - Bootstrap 5.3.2 (CSS + JS)
    - jQuery 3.7.1
    - DataTables 1.13.6 (tabla dinámica con búsqueda, paginación, ordenamiento)
    - DataTables Buttons (exportar a Excel: HTML5 + jsZip)

  Estructura:
    1. Tabla principal: lista estudiantes con foto, datos, cursos y botones Editar/Eliminar.
    2. Modal: formulario create/update (multipart) con campos: nombre, identificación, teléfono, email, foto, cursos[].
    3. Scripts: lógica AJAX (crear, editar, eliminar), carga de cursos en select, actualización de tabla.

  Notas:
    - El form usa `enctype="multipart/form-data"` para subir imágenes.
    - El select de cursos es `multiple` (nombre `cursos[]` para enviar array en PHP).
    - DataTables se configura con ajax.url='api/students.php?action=list' y columnas dinámicas.
    - Los errores se muestran con alert() y en consola; incluye diagnóstico si el backend devuelve `res.data`.
-->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD de estudiantes</title>

    <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

   <!-- DataTables -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
</head>


<body class="bg-light">
    <!-- ============ CONTENEDOR PRINCIPAL ============ -->
    <div class="container py-4">
        <h2 class="text-center mb-4">Registro de estudiantes</h2>

        <!-- Botón para abrir el modal de creación -->
        <button id="btnNuevo" class="btn btn-primary mb-3">➕ Nuevo Estudiante</button>

        <!-- 
          Tabla de estudiantes (DataTables):
          - Se carga dinámicamente desde api/students.php?action=list
          - Columnas: Foto, Nombre, Identificación, Teléfono, Email, Cursos, Acciones (Editar/Eliminar)
          - Incluye botón de exportación a Excel (jsZip + buttons.html5)
        -->
        <table id="tablaEstudiantes" class="table table-bordered table-striped" style="width:100%">
            <thead class="table-dark"></thead>
              <tr>
          <th>Foto</th>
          <th>Nombre</th>
          <th>Identificación</th>
          <th>Teléfono</th>
          <th>Email</th>
          <th>Cursos</th>
          <th>Acciones</th>
        </tr>
      </thead>
    </table>
  </div>

  <!-- ============ MODAL: CREAR/EDITAR ESTUDIANTE ============ 
       - Formulario con enctype="multipart/form-data" para subir imágenes.
       - Campos: id (hidden), nombre, identificacion, telefono, email, foto (file), cursos[] (select multiple).
       - El título del modal cambia dinámicamente ("Nuevo Estudiante" / "Editar Estudiante").
       - Al enviar, detecta si hay id para llamar action=create o action=update.
  -->
   <div class="modal fade" id="modalEstudiante" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
    <form id="formEstudiante" enctype="multipart/form-data" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Nuevo Estudiante</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>


        <div class="modal-body">
            <!-- Campo oculto: id del estudiante (vacío en create, lleno en update) -->
            <input type="hidden" name="id" id="id">


        <div class="mb-3">
            <label>Nombre</label>
            <input type="text" name="nombre" id="nombre" class="form-control" required>
          </div>


        <div class="mb-3">
          <label>Identificación</label>
          <input type="text" name="identificacion" id="identificacion" class="form-control" required>
        </div>


        <div class="mb-3">
            <label>telefono</label>
            <input type="text" name="telefono" id="telefono" class="form-control">
            </div>


        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" id="email" class="form-control" required>
        </div>
        

         <!-- Campo file: foto (opcional, jpg/jpeg/png/gif/webp) -->
         <div class="mb-3">
          <label>Foto</label>
          <input type="file" name="foto" id="foto" class="form-control">
        </div>

        <!-- Select multiple: cursos[] (cargado dinámicamente desde api/courses.php) -->
        <div class="mb-3">
  <label for="cursos" class="form-label">Cursos</label>
  <select id="cursos" name="cursos[]" class="form-select" multiple></select>
  <small class="text-muted">Mantén Ctrl (o Cmd) presionado para seleccionar varios.</small>
</div>


        <div class="modal-footer">
            <button type="submit" class="btn btn-success">Guardar</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          </div>
      </form>
    </div>
  </div>

 <!-- ============ SCRIPTS: jQuery + Bootstrap + DataTables ============ -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>

<script>
  
/**
 * ========================================
 * LÓGICA JAVASCRIPT — Flujo CRUD
 * ========================================
 * 
 * Flujo principal:
 *  1. Al cargar: inicializa DataTable con ajax (api/students.php?action=list) y carga cursos (api/courses.php).
 *  2. btnNuevo: abre modal vacío con título "Nuevo Estudiante".
 *  3. formEstudiante submit: envía FormData con action=create/update según si hay id.
 *     - Si ok, cierra modal y recarga tabla.
 *     - Si error, muestra alerta con msg + detalles de diagnóstico (res.data).
 *  4. btnEditar: carga datos del estudiante (action=get&id), rellena el form (incluye selección de cursos por nombre) y abre modal.
 *  5. btnEliminar: confirma y envía action=delete.
 * 
 * Notas:
 *  - FormData preserva multipart/form-data; no se especifica contentType ni processData (jQuery lo maneja).
 *  - dataType='json' obliga a parsear JSON; si el backend devuelve HTML/Text, entra por error().
 *  - Diagnóstico de subida: si res.data existe, se imprime en consola y en alert.
 */
$(function() {
  console.log('🚀 Script cargado correctamente');

  // ============ 1. CARGAR LISTA DE CURSOS (api/courses.php) ============
  // Se llena el select#cursos con options { value: id, text: nombre }
$.getJSON('api/courses.php', res => {
  if (res.ok) {
    const select = $('#cursos');
    select.empty();
    res.data.forEach(c => {
      select.append(`<option value="${c.id}">${c.nombre}</option>`);
    });
  }
});


  // ============ 2. INICIALIZAR DATATABLE (api/students.php?action=list) ============
  const tabla = $('#tablaEstudiantes').DataTable({
    ajax: {
      url: 'api/students.php?action=list',
      dataSrc: 'data' // Extrae array de res.data
    },
    columns: [
      // Columna foto: renderiza <img> si existe ruta, de lo contrario vacío
      { data: 'foto', render: d => d ? `<img src="${d}" style="width:40px;height:40px;border-radius:5px;">` : '' },
      { data: 'nombre' },
      { data: 'identificacion' },
      { data: 'telefono' },
      { data: 'email' },
      // Columna cursos: concatenados por coma desde GROUP_CONCAT en SQL
      {
            data: 'cursos',
            render: d => d ? d : 'Sin cursos'
        },
      // Columna acciones: botones Editar y Eliminar con data-id
      { 
        data: null,
        render: function(data, type, row) {
          return `
            <button class="btn btn-sm btn-primary btnEditar" data-id="${row.id}">✏️</button>
            <button class="btn btn-sm btn-danger btnEliminar" data-id="${row.id}">🗑️</button>
          `;
        }
      }
    ],
    dom: 'Bfrtip', // Layout: Buttons + filter + table + info + pagination
    buttons: ['excelHtml5'], // Botón exportar a Excel (requiere jsZip)
    language: {
      url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' // Traducción español
    }
  });

  console.log('✅ DataTable inicializado');

  // ============ 3. ABRIR MODAL NUEVO ESTUDIANTE ============
  $('#btnNuevo').on('click', function() {
    $('#formEstudiante')[0].reset(); // Limpia todos los inputs
    $('#id').val(''); // Asegura que id esté vacío (para action=create)
    $('#modalEstudiante .modal-title').text('Nuevo Estudiante');
    $('#modalEstudiante').modal('show');
  });

  // ============ 4. GUARDAR (CREAR O ACTUALIZAR) ============
  $('#formEstudiante').on('submit', function(e) {
    e.preventDefault();
    console.log('📤 Enviando datos al backend...');
    
    // FormData captura todos los campos del form (incluye file y cursos[])
    let formData = new FormData(this);
    // Agrega parámetro action según si hay id (update) o no (create)
    formData.append('action', $('#id').val() ? 'update' : 'create');

    $.ajax({
      url: 'api/students.php',
      type: 'POST',
      data: formData,
      contentType: false,  // Deja que jQuery/browser pongan multipart/form-data
      processData: false,  // No serializa FormData
      dataType: 'json',    // Espera JSON válido del backend
      success: res => {
        console.log('📥 Respuesta del backend:', res);
        if (res.ok) {
          $('#modalEstudiante').modal('hide');
          tabla.ajax.reload(); // Recarga tabla sin refrescar página
          alert(res.msg);
        } else {
          // Mostrar detalles de diagnóstico si existen (útil para debugging de upload)
          if (res && res.data) {
            console.error('❌ Detalle diagnóstico:', res.data);
          }
          const detalle = res && res.data ? "\n\nDetalles:\n" + JSON.stringify(res.data, null, 2) : '';
          alert((res && res.msg ? res.msg : 'Error') + detalle);
        }
      },
      error: err => {
        // Si el backend devuelve HTML o avisos de PHP en vez de JSON válido
        console.error('❌ Error en AJAX:', err);
        alert('Error al conectar con el backend.');
      }
    });
  });

  // ============ 5. EDITAR ESTUDIANTE ============
  // Carga datos desde api/students.php?action=get&id={id} y rellena el form
$('#tablaEstudiantes').on('click', '.btnEditar', function() {
  const id = $(this).data('id');

  $.getJSON('api/students.php?action=get&id=' + id, res => {
    if (res.ok && res.data) {
      const e = res.data;

      // Rellenar los campos normales
      $('#id').val(e.id);
      $('#nombre').val(e.nombre);
      $('#identificacion').val(e.identificacion);
      $('#telefono').val(e.telefono);
      $('#email').val(e.email);

      // Limpiar selección previa de cursos
      $('#cursos option').prop('selected', false);

      // Seleccionar los cursos que ya tiene el estudiante (viene como string CSV desde GROUP_CONCAT)
      if (e.cursos) {
        const nombres = e.cursos.split(',').map(n => n.trim());
        $('#cursos option').each(function() {
          if (nombres.includes($(this).text())) {
            $(this).prop('selected', true);
          }
        });
      }

      // Mostrar modal con título "Editar Estudiante"
      $('#modalEstudiante .modal-title').text('Editar Estudiante');
      $('#modalEstudiante').modal('show');
    }
  });
});


  // ============ 6. ELIMINAR ESTUDIANTE ============
  // Confirma acción, envía action=delete al backend y recarga tabla
  $('#tablaEstudiantes').on('click', '.btnEliminar', function() {
    if (!confirm('¿Seguro que deseas eliminar este estudiante?')) return;
    const id = $(this).data('id');
    $.post('api/students.php', { action: 'delete', id }, res => {
      if (res.ok) {
        tabla.ajax.reload(); // Actualiza tabla sin refrescar página
        alert(res.msg);
      } else {
        alert(res.msg);
      }
    }, 'json');
  });

  console.log('🏁 Fin del script ✅');
});
</script>

</body>
</html>
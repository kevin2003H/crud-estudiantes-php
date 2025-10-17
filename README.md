# 🧩 Prueba Técnica – CRUD de Estudiantes con Cursos

Este proyecto es una aplicación **CRUD** en **PHP**, **MySQL**, **jQuery** y **Bootstrap**, que permite gestionar estudiantes y los cursos asociados a cada uno.

---

## 🚀 Funcionalidades principales

✅ Crear, editar y eliminar estudiantes.  
✅ Subir y mostrar foto de perfil (guardada en `/assets/uploads/`).  
✅ Exportar registros a Excel.  
✅ Asociar cursos a cada estudiante (relación muchos a muchos).  
✅ Visualización dinámica mediante DataTables.  
✅ Validaciones de campos y detección de duplicados.

---



## 🗃️ Estructura de base de datos

El script SQL del proyecto se encuentra en el archivo:

pracictest.sql

Contiene las tablas:
- `estudiantes`
- `cursos`
- `estudiante_curso` (tabla relacional)

---



## ⚙️ Requisitos previos

Para ejecutar el proyecto necesitas tener instalado:

🧰 **XAMPP**, **Laragon** o **WAMP** (servidor local)  
🐘 **PHP 7.4 o superior**  
🗄️ **MySQL 5.7 o superior**  
🌐 **Navegador web moderno** (Chrome, Edge, Firefox, etc.)

---


## 💻 Instrucciones de ejecución

1- Clona este repositorio o descárgalo:

git clone (https://github.com/kevin2003H/crud-estudiantes-php.git)


2- Mueve la carpeta del proyecto dentro del directorio del servidor local

C:\xampp\htdocs\


3- Inicia Apache y MySQL desde el panel de XAMPP.


4️-  Crea la base de datos e importa el archivo SQL

Abre http://localhost/phpmyadmin

Crea una base de datos llamada practictest

Haz clic en la pestaña Importar

Selecciona el archivo practictest.sql del proyecto y ejecuta la importación


5️- Configura el archivo de conexión

Edita el archivo /db.php si tu puerto o usuario MySQL es diferente:

$host = '127.0.0.1';
$port = '3307'; // cambia si tu MySQL usa otro puerto (por defecto 3306)
$db   = 'practictest';
$user = 'root';
$pass = '';


6- Abre el proyecto en tu navegador
http://localhost/prueba-crud/


📦 Estructura del proyecto

prueba-crud/ (o el nombre de tu carpeta)
├── api/
│   ├── courses.php
│   └── students.php
├── assets/
│   └── uploads/          ← carpeta donde se guardan las fotos (debe existir)
├── db.php                ← conexión PDO
├── index.php             ← frontend (DataTable + modal)
├── practicest.sql        ← script SQL para importar (tablas + datos iniciales)
└── README.md             


Autor

Kevin Andrés Herrera Gallego
Correo: kev312her@gmail.com
 


 Nota: En caso de error de conexión, verificar que el puerto MySQL sea 3307 (por defecto en mi instalación de XAMPP) o cambiarlo a 3306 en el archivo db.php.

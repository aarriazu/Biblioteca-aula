<?php
return [
    // General / nav
    'lang.code' => 'es',
    'nav.lang.es' => 'Castellano',
    'nav.lang.ca' => 'Catalán',
    'nav.logout' => 'Cerrar sesión',

    // Index
    'app.title' => 'Biblioteca Aula - Login',
    'index.title' => 'Biblioteca Aula - Login',
    'staff.title' => 'Staff (Admin / Profesor)',
    'label.user' => 'Usuario',
    'label.password' => 'Contraseña',
    'button.login' => 'Entrar',
    'student.title' => 'Alumno',
    'student.name' => 'Nombre',
    'button.login.student' => 'Entrar como alumno',

    // Admin
    'admin.title' => 'Biblioteca Aula - Admin',
    'admin.heading' => 'Panel Admin',
    'tab.classes' => 'Clases',
    'tab.books' => 'Libros',
    'tab.reports' => 'Estadísticas',

    'admin.select_class' => 'Seleccionar clase',
    'admin.view' => 'Ver',
    'admin.class' => 'Clase',
    'admin.teacher' => 'Profesor',
    'admin.students' => 'Alumnos de la clase',
    'admin.no_students' => 'No hay alumnos en esta clase.',

    'admin.assigned_books' => 'Libros asignados a la clase',
    'admin.no_books_in_class' => 'No hay libros asignados a esta clase.',
    'book.name' => 'Nombre',
    'book.assigned_to_student' => 'Asignado a alumno',
    'book.due_date' => 'Fecha de devolución',
    'action' => 'Acción',
    'unassign' => 'Desasignar',

    'admin.assign_books_section' => 'Asignar libros a la clase',
    'admin.no_unassigned_books' => 'No hay libros sin clase disponibles.',
    'admin.assign' => 'Asignar a la clase',

    'admin.import_csv' => 'Importar clase desde CSV',
    'admin.import_csv.button' => 'Previsualizar',
    'admin.csv.format' => 'Formato CSV: Clase \n ProfesorNombre, ProfesorUsuario, ProfesorContraseña \n AlumnoNombre, AlumnoUsuario \n (Repetir la linea de alumnos)',
    'admin.csv.file' => 'Archivo CSV',
    'select.choose' => '-- Selecciona --',
    'admin.class_operations' => 'Alta y baja de clases',

    // Admin import preview
    'admin.import.preview_title' => 'Previsualización de importación',
    'admin.import.preview.class' => 'Clase',
    'admin.import.preview.teacher' => 'Profesor',
    'admin.import.preview.username' => 'usuario',
    'admin.import.preview.students' => 'Alumnos',
    'admin.import.preview.conflicts_title' => 'Conflictos detectados. No se puede confirmar hasta resolverlos:',
    'admin.import.preview.class_exists' => 'La clase ya existe: "{class}"',
    'admin.import.preview.prof_exists' => 'El usuario de profesor ya existe: "{user}"',
    'admin.import.preview.alumnos_exist' => 'Usuarios de alumnos ya existentes: {users}',
    'admin.import.preview.confirm' => 'Confirmar importación',
    'admin.import.preview.discard' => 'Descartar',

    'admin.delete_class' => 'Dar de baja una clase',
    'admin.delete_class.confirm' => 'Esta acción eliminará la clase, su profesor y alumnos. Los libros no se borrarán, solo se desasignarán. ¿Continuar?',
    'admin.delete_class.label' => 'Clase a eliminar',
    'admin.delete_class.button' => 'Eliminar clase',
    'admin.delete_class.note' => 'Se eliminarán registros de Profesor y Alumno asociados a la clase. Los libros quedarán sin clase y sin alumno.',

    // Admin messages
    'msg.import_preview_ready' => 'Previsualización lista. Revisa y confirma para crear.',
    'msg.import_ok_created' => 'Clase, profesor y alumnos creados correctamente.',
    'msg.import_empty' => 'No se recibió archivo CSV.',
    'msg.import_invalid' => 'Formato CSV no válido. Estructura: Primera línea = Clase; Segunda línea = "Profesor, ProfesorUsuario, ProfesorContraseña"; Resto = "Alumno, AlumnoUsuario".',
    'msg.import_preview_missing' => 'No hay previsualización pendiente.',
    'msg.import_preview_canceled' => 'Previsualización cancelada.',
    'msg.import_class_exists' => 'Ya existe una clase con ese nombre.',
    'msg.import_prof_exists' => 'Ya existe un usuario con el nombre del profesor.',
    'msg.import_alumnos_exist' => 'Uno o más alumnos ya existen como usuarios.',
    'msg.import_error' => 'Error al procesar el CSV e insertar datos.',

    'msg.class_deleted' => 'La clase y sus dependencias han sido eliminadas. Libros desasignados.',
    'msg.class_delete_error' => 'Error al eliminar la clase. No se realizaron cambios.',
    'msg.class_id_missing' => 'Debes seleccionar una clase válida para eliminar.',

    // Books messages
    'msg.book_created' => 'Libro creado correctamente.',
    'msg.book_create_error' => 'Error al crear el libro.',
    'msg.book_name_missing' => 'El nombre del libro es obligatorio.',
    'msg.book_deleted' => 'Libro eliminado correctamente.',
    'msg.book_not_deleted' => 'No se pudo eliminar (puede estar asignado a una clase o no existir).',
    'msg.book_delete_error' => 'Error al eliminar el libro.',
    'msg.book_id_missing' => 'Falta el identificador del libro.',

    // Books tab
    'books.title' => 'Libros',
    'books.none' => 'No hay libros en la base de datos.',
    'books.assigned_to_class' => 'Clase',
    'books.assigned_to_student' => 'Asignado a alumno',
    'books.due_date' => 'Fecha de devolución',
    'books.action' => 'Acción',
    'books.delete' => 'Dar de baja',
    'books.delete.confirm' => 'Dar de baja este libro? Se eliminará de la base de datos.',
    'books.add_new' => 'Añadir nuevo libro',
    'books.name' => 'Nombre',
    'books.add' => 'Añadir',

    // Reports
    'reports.title' => 'Estadísticas',
    'reports.students_per_class' => 'Alumnos por clase',
    'reports.no_data_classes' => 'No hay datos de clases/alumnos para mostrar.',
    'reports.books_per_class' => 'Libros por clase',
    'reports.no_data_books' => 'No hay datos de libros por clase para mostrar.',
    'reports.dataset.alumnos' => 'Número de alumnos',
    'reports.no_class_label' => 'Sin clase',

    // Profesor
    'prof.title' => 'Biblioteca Aula - Profesor',
    'prof.heading' => 'Profesor: {name}',
    'prof.class' => 'Clase: {name}',
    'prof.no_students' => 'No hay alumnos asignados a tu clase.',
    'prof.no_books' => 'No tiene libros asignados.',
    'prof.book_name' => 'Nombre del libro',
    'prof.assignment_date' => 'Fecha de Asignación',
    'prof.due_date' => 'Fecha de Devolución',
    'prof.action' => 'Acción',
    'prof.unassign' => 'Desasignar',
    'prof.unassign.confirm' => 'Desasignar este libro?',
    'prof.assign_book' => 'Asignar libro',
    'prof.book' => 'Libro',
    'prof.select_book' => '-- Seleccionar libro --',
    'prof.assign' => 'Asignar',

    // Alumno
    'alumno.title' => 'Biblioteca Aula - Alumno',
    'alumno.no_books' => 'No tienes libros asignados.',
    'alumno.book' => 'Libro',
    'alumno.assignment_date' => 'Fecha de Asignación',
    'alumno.due_date' => 'Fecha de Devolución',
];
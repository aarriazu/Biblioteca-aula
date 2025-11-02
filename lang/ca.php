<?php
return [
    // General / nav
    'lang.code' => 'ca',
    'nav.lang.es' => 'Castellà',
    'nav.lang.ca' => 'Català',
    'nav.logout' => 'Tancar sessió',

    // Index
    'app.title' => 'Biblioteca Aula - Inici de sessió',
    'index.title' => 'Biblioteca Aula - Inici de sessió',
    'staff.title' => 'Personal (Admin / Professor)',
    'label.user' => 'Usuari',
    'label.password' => 'Contrasenya',
    'button.login' => 'Inicia sessió',
    'student.title' => 'Alumne',
    'student.name' => 'Nom',
    'button.login.student' => 'Entrar com a alumne',

    // Admin
    'admin.title' => 'Biblioteca Aula - Admin',
    'admin.heading' => 'Panell Admin',
    'tab.classes' => 'Classes',
    'tab.books' => 'Llibres',
    'tab.reports' => 'Estadístiques',

    'admin.select_class' => 'Seleccionar classe',
    'admin.view' => 'Veure',
    'admin.class' => 'Classe',
    'admin.teacher' => 'Professor',
    'admin.students' => 'Alumnes de la classe',
    'admin.no_students' => 'No hi ha alumnes en aquesta classe.',

    'admin.assigned_books' => 'Llibres assignats a la classe',
    'admin.no_books_in_class' => 'No hi ha llibres assignats a aquesta classe.',
    'book.name' => 'Nom',
    'book.assigned_to_student' => 'Assignat a alumne',
    'book.due_date' => 'Data de devolució',
    'action' => 'Acció',
    'unassign' => 'Desassignar',

    'admin.assign_books_section' => 'Assignar llibres a la classe',
    'admin.no_unassigned_books' => 'No hi ha llibres sense classe disponibles.',
    'admin.assign' => 'Assignar a la classe',

    'admin.import_csv' => 'Importar classe des de CSV',
    'admin.import_csv.button' => 'Previsualitzar',
    'admin.csv.format' => 'Format CSV:\nPrimera línia: Classe \n ProfessorNom, ProfessorUsuari, ProfessorContrasenya \n AlumneNom, AlumneUsuari \n (Repetir llinea de Alumnes)',

    'admin.csv.file' => 'Fitxer CSV',
    'select.choose' => '-- Selecciona --',
    'admin.class_operations' => 'Alta i baixa de classes',

    // Admin import preview
    'admin.import.preview_title' => 'Previsualització d\'importació',
    'admin.import.preview.class' => 'Classe',
    'admin.import.preview.teacher' => 'Professor',
    'admin.import.preview.username' => 'usuari',
    'admin.import.preview.students' => 'Alumnes',
    'admin.import.preview.conflicts_title' => 'Conflictes detectats. No es pot confirmar fins que es resolguin:',
    'admin.import.preview.class_exists' => 'La classe ja existeix: "{class}"',
    'admin.import.preview.prof_exists' => 'L\'usuari de professor ja existeix: "{user}"',
    'admin.import.preview.alumnos_exist' => 'Usuaris d\'alumnes ja existents: {users}',
    'admin.import.preview.confirm' => 'Confirmar importació',
    'admin.import.preview.discard' => 'Descartar',

    'admin.delete_class' => 'Donar de baixa una classe',
    'admin.delete_class.confirm' => 'Aquesta acció eliminarà la classe, el seu professor i alumnes. Els llibres no s\'esborraran, només es desassignaran. Continuar?',
    'admin.delete_class.label' => 'Classe a eliminar',
    'admin.delete_class.button' => 'Eliminar classe',
    'admin.delete_class.note' => 'S\'eliminaran registres de Professor i Alumne associats a la classe. Els llibres quedaran sense classe i sense alumne.',

    // Admin messages
    'msg.import_preview_ready' => 'Previsualització llesta. Revisa i confirma per crear.',
    'msg.import_ok_created' => 'Classe, professor i alumnes creats correctament.',
    'msg.import_empty' => 'No s\'ha rebut cap fitxer CSV.',
    'msg.import_invalid' => 'Format CSV no vàlid. Estructura: Primera línia = Classe; Segona línia = "Professor, ProfessorUsuari, ProfessorContrasenya"; Resta = "Alumne, AlumneUsuari".',
    'msg.import_preview_missing' => 'No hi ha previsualització pendent.',
    'msg.import_preview_canceled' => 'Previsualització cancel·lada.',
    'msg.import_class_exists' => 'Ja existeix una classe amb aquest nom.',
    'msg.import_prof_exists' => 'Ja existeix un usuari amb el nom del professor.',
    'msg.import_alumnos_exist' => 'Un o més alumnes ja existeixen com a usuaris.',
    'msg.import_error' => 'Error en processar el CSV i inserir dades.',

    'msg.class_deleted' => 'La classe i les seves dependències han estat eliminades. Llibres desassignats.',
    'msg.class_delete_error' => 'Error en eliminar la classe. No s\'han fet canvis.',
    'msg.class_id_missing' => 'Has de seleccionar una classe vàlida per eliminar.',

    // Books messages
    'msg.book_created' => 'Llibre creat correctament.',
    'msg.book_create_error' => 'Error en crear el llibre.',
    'msg.book_name_missing' => 'El nom del llibre és obligatori.',
    'msg.book_deleted' => 'Llibre eliminat correctament.',
    'msg.book_not_deleted' => 'No s\'ha pogut eliminar (pot estar assignat a una classe o no existir).',
    'msg.book_delete_error' => 'Error en eliminar el llibre.',
    'msg.book_id_missing' => 'Falta l\'identificador del llibre.',

    // Books tab
    'books.title' => 'Llibres',
    'books.none' => 'No hi ha llibres a la base de dades.',
    'books.assigned_to_class' => 'Classe',
    'books.assigned_to_student' => 'Assignat a alumne',
    'books.due_date' => 'Data de devolució',
    'books.action' => 'Acció',
    'books.delete' => 'Donar de baixa',
    'books.delete.confirm' => 'Donar de baixa aquest llibre? S\'eliminarà de la base de dades.',
    'books.add_new' => 'Afegir nou llibre',
    'books.name' => 'Nom',
    'books.add' => 'Afegir',

    // Reports
    'reports.title' => 'Estadístiques',
    'reports.students_per_class' => 'Alumnes per classe',
    'reports.no_data_classes' => 'No hi ha dades de classes/alumnes per mostrar.',
    'reports.books_per_class' => 'Llibres per classe',
    'reports.no_data_books' => 'No hi ha dades de llibres per classe per mostrar.',
    'reports.dataset.alumnos' => 'Nombre d\'alumnes',
    'reports.no_class_label' => 'Sense classe',

    // Profesor
    'prof.title' => 'Biblioteca Aula - Professor',
    'prof.heading' => 'Professor: {name}',
    'prof.class' => 'Classe: {name}',
    'prof.no_students' => 'No hi ha alumnes assignats a la teva classe.',
    'prof.no_books' => 'No té llibres assignats.',
    'prof.book_name' => 'Nom del llibre',
    'prof.assignment_date' => 'Data d\'assignació',
    'prof.due_date' => 'Data de devolució',
    'prof.action' => 'Acció',
    'prof.unassign' => 'Desassignar',
    'prof.unassign.confirm' => 'Desassignar aquest llibre?',
    'prof.assign_book' => 'Assignar llibre',
    'prof.book' => 'Llibre',
    'prof.select_book' => '-- Seleccionar llibre --',
    'prof.assign' => 'Assignar',

    // Alumno
    'alumno.title' => 'Biblioteca Aula - Alumne',
    'alumno.no_books' => 'No tens llibres assignats.',
    'alumno.book' => 'Llibre',
    'alumno.assignment_date' => 'Data d\'assignació',
    'alumno.due_date' => 'Data de devolució',
];
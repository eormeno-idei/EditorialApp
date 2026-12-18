<?php

/**
 * USIM Customizable CRUD Stub: Spanish Screen Translations (es)
 */

return [
    'title' => 'Article Gallery',
    'menu_title' => 'Article Gallery',
    'icon' => '🗂️',

    'labels' => [
        'master_title' => 'Article Gallery',
        'empty_title' => 'Ningún elemento seleccionado',
        'empty_description' => 'Selecciona un registro en el panel izquierdo para inspeccionar o editar su detalle.',
    ],

    'actions' => [
        'new' => '+ Nuevo',
        'refresh' => 'Actualizar',
        'back' => 'Volver',
        'empty_create' => 'Crear nuevo registro',
        'save' => 'Guardar cambios',
        'cancel' => 'Restablecer',
        'delete' => 'Eliminar',
    ],

    'detail' => [
        'empty_heading' => 'Article Gallery',
        'creating_heading' => 'Nuevo registro',
        'editing_heading' => 'Editando: :item',
        'viewing_heading' => 'Detalle: :item',
    ],

    'lists' => [
        'items' => [
            'search_placeholder' => 'Buscar...',
            'empty_message' => 'No hay registros disponibles',
            'no_results_message' => 'Sin coincidencias para la búsqueda',
        ],
    ],

    'grids' => [
        'items' => [
            'search_placeholder' => 'Buscar...',
            'empty_message' => 'No hay registros disponibles',
            'no_results_message' => 'Sin coincidencias para la búsqueda',
            'load_more_label' => 'Ver más',
        ],
    ],

    'fields' => [
        'table_search' => [
            'placeholder' => 'Buscar registros...',
        ],
        'cover' => ['label' => 'Cover'],
        'title' => ['label' => 'Title', 'placeholder' => 'Ingresa Title...'],
        'status' => ['label' => 'Status', 'placeholder' => 'Seleccionar Status...'],
        'published_at' => ['label' => 'Published At', 'placeholder' => 'Ingresa Published At...'],
        'featured' => ['label' => 'Featured'],
        'content' => ['label' => 'Content', 'placeholder' => 'Ingresa Content...'],
    ],

    'confirm_delete' => [
        'title' => 'Confirmar eliminación',
        'message' => '¿Seguro que deseas eliminar ":item"? Esta acción no se puede deshacer.',
    ],

    'messages' => [
        'created' => 'Registro creado correctamente.',
        'updated' => 'Cambios guardados correctamente.',
        'deleted' => 'Registro eliminado.',
        'changes_discarded' => 'Se restablecieron los valores originales.',
        'not_found' => 'El registro solicitado ya no existe.',
        'refreshed' => 'Datos actualizados.',
        'external_update' => 'Este registro fue modificado externamente. Pulsa Actualizar para cargar la última versión.',
    ],
];

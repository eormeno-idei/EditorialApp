<?php

/**
 * USIM Customizable CRUD Stub: English Screen Translations (en)
 */

return [
    'title' => 'Article Gallery',
    'menu_title' => 'Article Gallery',
    'icon' => '🗂️',

    'labels' => [
        'master_title' => 'Article Gallery',
        'empty_title' => 'No item selected',
        'empty_description' => 'Select a record from the left panel to view or edit its details.',
    ],

    'actions' => [
        'new' => '+ New',
        'refresh' => 'Refresh',
        'back' => 'Back',
        'empty_create' => 'Create new record',
        'save' => 'Save changes',
        'cancel' => 'Reset',
        'delete' => 'Delete',
    ],

    'detail' => [
        'empty_heading' => 'Article Gallery',
        'creating_heading' => 'New record',
        'editing_heading' => 'Editing: :item',
        'viewing_heading' => 'Details: :item',
    ],

    'lists' => [
        'items' => [
            'search_placeholder' => 'Search...',
            'empty_message' => 'No records available',
            'no_results_message' => 'No matching records found',
        ],
    ],

    'grids' => [
        'items' => [
            'search_placeholder' => 'Search...',
            'empty_message' => 'No records available',
            'no_results_message' => 'No matching records found',
            'load_more_label' => 'See more',
        ],
    ],

    'fields' => [
        'table_search' => [
            'placeholder' => 'Search records...',
        ],
        'cover' => ['label' => 'Cover'],
        'title' => ['label' => 'Title', 'placeholder' => 'Enter Title...'],
        'status' => ['label' => 'Status', 'placeholder' => 'Select Status...'],
        'published_at' => ['label' => 'Published At', 'placeholder' => 'Enter Published At...'],
        'featured' => ['label' => 'Featured'],
        'content' => ['label' => 'Content', 'placeholder' => 'Enter Content...'],
    ],

    'confirm_delete' => [
        'title' => 'Confirm deletion',
        'message' => 'Are you sure you want to delete ":item"? This action cannot be undone.',
    ],

    'messages' => [
        'created' => 'Record created successfully.',
        'updated' => 'Changes saved successfully.',
        'deleted' => 'Record deleted.',
        'changes_discarded' => 'Original values restored.',
        'not_found' => 'The requested record no longer exists.',
        'refreshed' => 'Data refreshed.',
        'external_update' => 'This record was updated elsewhere. Click Refresh to load the latest version.',
    ],
];

<?php

/**
 * @file
 * Views data for Faculty Profile module.
 */

/**
 * Implements hook_views_data().
 */
function faculty_profile_views_data() {

    $data = [];

    $data['node_field_data']['mark_retired'] = [
        'title' => t('Mark as Retired'),
        'help' => t('Displays Mark as Retired button.'),
        'field' => [
            'id' => 'mark_retired',
        ],
    ];

    return $data;
}

<?php
/**
 * crm/module.php
 *
 * CRM module manifest — consumed by the CMS module loader.
 *
 * @return array Module metadata array.
 */

$base = (defined('SITE_URL') ? SITE_URL : '') . '/crm';

return [
    'name'        => 'CRM',
    'description' => 'Customer Relationship Management — customers, leads, tasks, companies and messages.',
    'icon'        => '&#128202;',
    'url'         => $base . '/',
    'admin_link'  => $base . '/',
    'admin_menu'  => [
        ['label' => 'CRM Dashboard',  'url' => $base . '/'],
        ['label' => 'Customers',      'url' => $base . '/customers/'],
        ['label' => 'Companies',      'url' => $base . '/companies/'],
        ['label' => 'Leads',          'url' => $base . '/leads/'],
        ['label' => 'Tasks',          'url' => $base . '/tasks/'],
        ['label' => 'Messages',       'url' => $base . '/messages/'],
        ['label' => 'Activity Log',   'url' => $base . '/activity.php'],
    ],
];

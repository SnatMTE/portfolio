<?php
/**
 * module.php
 *
 * CMS module manifest. Read by the CMS module loader when this directory
 * is placed inside the CMS (usually as /cms/downloads/).
 *
 * @author  M. Terra Ellis
 * @link    https://terra.me.uk
 */

// Use the actual folder name so the module works as either dlm/ or downloads/
$base = (defined('SITE_URL') ? SITE_URL : '') . '/' . basename(__DIR__);

return [
    'name'        => 'Downloads',
    'description' => 'Secure file hosting, uploads, and tracked downloads.',
    'icon'        => '&#128190;',
    'admin_link'  => $base . '/admin/',
    'url'         => $base . '/',
    'admin_menu'  => [
        ['label' => 'Dashboard',  'url' => $base . '/admin/'],
        ['label' => 'All Files',  'url' => $base . '/admin/files.php'],
        ['label' => 'Upload',     'url' => $base . '/upload.php'],
    ],
];

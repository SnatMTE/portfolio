<?php
/**
 * cms/core/module_loader.php
 *
 * Scans the CMS directory for installed modules.
 * A module is any subdirectory of CMS_ROOT containing a module.php manifest.
 *
 * @author  M. Terra Ellis
 * @link    https://terra.me.uk
 */

/**
 * Returns an array of active module metadata arrays.
 *
 * Each entry contains at minimum:
 *   'key'        – directory name (e.g. 'blog')
 *   'name'       – display name (e.g. 'Blog')
 *   'path'       – absolute filesystem path
 *   'url'        – public URL to the module index
 *   'admin_link' – URL to the module admin panel
 *
 * @return array<int, array<string, mixed>>
 */
function getActiveModules(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $active = [];

    // Any subdirectory of CMS_ROOT with a module.php manifest is treated as a module
    $manifestFiles = glob(CMS_ROOT . '/*/module.php') ?: [];
    sort($manifestFiles);

    foreach ($manifestFiles as $moduleFile) {
        $dir = dirname($moduleFile);
        $mod = basename($dir);

        $meta = [
            'key'        => $mod,
            'name'       => ucfirst($mod),
            'path'       => $dir,
            'url'        => SITE_URL . '/' . $mod . '/',
            'admin_link' => SITE_URL . '/' . $mod . '/admin/',
            'icon'       => defaultModuleIcon($mod),
            'description'=> '',
        ];

        $loaded = require $moduleFile;
        if (is_array($loaded)) {
            $meta = array_merge($meta, $loaded);
            // Always enforce correct path/key
            $meta['key']  = $mod;
            $meta['path'] = $dir;
        }

        $active[] = $meta;
    }

    $cached = $active;
    return $active;
}

/**
 * Returns a default icon character for known module types.
 *
 * @param string $moduleKey
 * @return string
 */
function defaultModuleIcon(string $moduleKey): string
{
    return match ($moduleKey) {
        'blog'      => '&#128221;',
        'calendar'  => '&#128197;',
        'crm'       => '&#128202;',
        'dlm'       => '&#128190;',
        'downloads' => '&#128190;',
        'forum'     => '&#128172;',
        'store'     => '&#128722;',
        default     => '&#128196;',
    };
}

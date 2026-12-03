<?php
/**
 * crm/core/database.php
 *
 * Provides getCRMDB() — the singleton PDO connection to crm.sqlite.
 * Mirrors the CMS database.php pattern so the architecture is consistent.
 *
 * Migration note:
 *   To move to MySQL, replace the PDO DSN string, remove the PRAGMA calls,
 *   and adjust CRM_DB_FILE to a proper DSN constant.  Every query already
 *   uses prepared statements with named placeholders.
 */

/**
 * Returns the singleton PDO connection to crm.sqlite.
 * Creates the db/ directory and initialises the schema on first call.
 *
 * @return PDO
 */
function getCRMDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dbDir = dirname(CRM_DB_FILE);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }

        try {
            $pdo = new PDO('sqlite:' . CRM_DB_FILE, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // WAL mode gives much better concurrent read performance.
            $pdo->exec('PRAGMA journal_mode=WAL');
            // Foreign key enforcement is off by default in SQLite.
            $pdo->exec('PRAGMA foreign_keys=ON');
        } catch (PDOException $e) {
            http_response_code(500);
            exit('CRM database connection failed.');
        }

        require_once CRM_ROOT . '/db/schema.php';
        initCRMSchema($pdo);

        // In CMS mode mirror CMS accounts into crm_users so the `users` view
        // used by CRM joins resolves names and roles from the shared user base.
        if (defined('CMS_ROOT') && function_exists('getCMSDB')) {
            syncCrmUsersFromCms($pdo);
        }

        // Seed demo data when the DEMO flag file is present.
        if (file_exists(CRM_ROOT . '/DEMO') && file_exists(CRM_ROOT . '/db/demo_seed.php')) {
            require_once CRM_ROOT . '/db/demo_seed.php';
            if (function_exists('seedDemoCRM')) {
                seedDemoCRM($pdo);
            }
        }
    }

    return $pdo;
}

/**
 * Mirrors CMS user accounts into crm_users for CMS-integrated mode.
 *
 * CRM pages join the `users` view against the CRM database, so shadow rows
 * with matching IDs keep assignee/creator lookups working with CMS accounts.
 *
 * @param PDO $pdo  Active CRM database connection.
 * @return void
 */
function syncCrmUsersFromCms(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $cmsUsers = getCMSDB()->query(
            'SELECT id, username, email, password_hash, role_id, created_at FROM users'
        )->fetchAll();

        $exists = $pdo->prepare('SELECT id FROM crm_users WHERE id = :id');
        $update = $pdo->prepare(
            'UPDATE crm_users
             SET username = :username, email = :email, password_hash = :password_hash, role_id = :role_id
             WHERE id = :id'
        );
        $insert = $pdo->prepare(
            'INSERT INTO crm_users (id, username, email, password_hash, role_id, created_at)
             VALUES (:id, :username, :email, :password_hash, :role_id, :created_at)'
        );

        foreach ($cmsUsers as $u) {
            try {
                $exists->execute([':id' => $u['id']]);
                if ($exists->fetchColumn() !== false) {
                    $update->execute([
                        ':username'      => $u['username'],
                        ':email'         => $u['email'],
                        ':password_hash' => $u['password_hash'],
                        ':role_id'       => (int) $u['role_id'],
                        ':id'            => $u['id'],
                    ]);
                } else {
                    $insert->execute([
                        ':id'            => $u['id'],
                        ':username'      => $u['username'],
                        ':email'         => $u['email'],
                        ':password_hash' => $u['password_hash'],
                        ':role_id'       => (int) $u['role_id'],
                        ':created_at'    => $u['created_at'],
                    ]);
                }
            } catch (PDOException $e) {
                // Username/email clash with a legacy standalone CRM user — leave it alone
            }
        }
    } catch (Throwable $e) {
        // Mirroring is best-effort; the CRM keeps working without names
    }
}

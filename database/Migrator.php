<?php
/**
 * /database/Migrator.php
 * ──────────────────────────────────────────────────────────────────────────
 * FUD Academic Result SMS Portal — Database Migration Engine
 *
 * Responsibilities:
 *  1. Connect to MySQL without a database selected.
 *  2. CREATE the database if it does not exist.
 *  3. Reconnect to the database.
 *  4. CREATE the `migrations` tracking table if needed.
 *  5. Discover, order, and run any pending migration files.
 *  6. Record each successfully run migration so it is never re-run.
 * ──────────────────────────────────────────────────────────────────────────
 */
class Migrator
{
    private PDO    $pdo;
    private string $dbName;
    private string $migrationsDir;
    private string $host;
    private string $user;
    private string $pass;
    private string $port;

    /** Collected log entries [ ['level'=>'info'|'success'|'error'|'warn', 'msg'=>'...'] ] */
    public array $log = [];

    public function __construct(
        string $host           = '127.0.0.1',
        string $dbName         = 'fud_sms_portal',
        string $user           = 'root',
        string $pass           = '',
        string $port           = '3306',
        string $migrationsDir  = ''
    ) {
        $this->host          = $host;
        $this->dbName        = $dbName;
        $this->user          = $user;
        $this->pass          = $pass;
        $this->port          = $port;
        $this->migrationsDir = $migrationsDir ?: __DIR__ . '/migrations';
    }

    // ── Public API ──────────────────────────────────────────────────────────

    /**
     * Run all pending migrations. Returns [ 'ran' => int, 'errors' => int ].
     */
    public function migrate(): array
    {
        $this->ensureDatabase();
        $this->connectToDatabase();
        $this->ensureMigrationsTable();

        $pending = $this->getPendingMigrations();
        $ran     = 0;
        $errors  = 0;

        if (empty($pending)) {
            $this->info('✔ All migrations are already up to date.');
            return ['ran' => 0, 'errors' => 0];
        }

        foreach ($pending as $file) {
            $migration = require $file;
            $name      = $migration['name']        ?? basename($file, '.php');
            $desc      = $migration['description'] ?? $name;

            try {
                $this->pdo->beginTransaction();
                ($migration['up'])($this->pdo);
                $this->pdo->commit();
                $this->recordMigration($name);
                $this->success("✔ Ran: [{$name}] — {$desc}");
                $ran++;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $this->error("✘ Failed: [{$name}] — " . $e->getMessage());
                $errors++;
                break; // Stop on first failure to preserve FK order
            }
        }

        return ['ran' => $ran, 'errors' => $errors];
    }

    /**
     * Roll back the last N migrations. Returns count rolled back.
     */
    public function rollback(int $steps = 1): int
    {
        $this->connectToDatabase();
        $this->ensureMigrationsTable();

        $stmt = $this->pdo->query(
            "SELECT migration_name FROM migrations ORDER BY id DESC LIMIT {$steps}"
        );
        $toRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $count      = 0;

        foreach ($toRollback as $migName) {
            $file = $this->findMigrationFile($migName);
            if (!$file) {
                $this->warn("⚠ File not found for rollback: {$migName}");
                continue;
            }
            $migration = require $file;
            try {
                $this->pdo->beginTransaction();
                ($migration['down'])($this->pdo);
                $this->pdo->commit();
                $stmt2 = $this->pdo->prepare("DELETE FROM migrations WHERE migration_name = ?");
                $stmt2->execute([$migName]);
                $this->success("↩ Rolled back: [{$migName}]");
                $count++;
            } catch (Throwable $e) {
                if ($this->pdo->inTransaction()) $this->pdo->rollBack();
                $this->error("✘ Rollback failed: [{$migName}] — " . $e->getMessage());
                break;
            }
        }

        return $count;
    }

    /**
     * Return list of all migrations with their status.
     */
    public function status(): array
    {
        $this->ensureDatabase();
        $this->connectToDatabase();
        $this->ensureMigrationsTable();

        $ran = $this->getRanMigrationNames();
        $all = $this->discoverMigrationFiles();

        $list = [];
        foreach ($all as $file) {
            $migration = require $file;
            $name      = $migration['name']        ?? basename($file, '.php');
            $desc      = $migration['description'] ?? '';
            $list[]    = [
                'name'   => $name,
                'desc'   => $desc,
                'status' => in_array($name, $ran, true) ? 'ran' : 'pending',
            ];
        }
        return $list;
    }

    /**
     * Expose the live PDO connection (used by db.php after migration).
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // ── Private Helpers ─────────────────────────────────────────────────────

    private function ensureDatabase(): void
    {
        $dsn = "mysql:host={$this->host};port={$this->port};charset=utf8mb4";
        $pdo = new PDO($dsn, $this->user, $this->pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $pdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$this->dbName}`
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $this->info("✔ Database `{$this->dbName}` is ready.");
    }

    private function connectToDatabase(): void
    {
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbName};charset=utf8mb4";
        $this->pdo = new PDO($dsn, $this->user, $this->pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    private function ensureMigrationsTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id`             INT AUTO_INCREMENT PRIMARY KEY,
                `migration_name` VARCHAR(200) NOT NULL UNIQUE,
                `ran_at`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    private function discoverMigrationFiles(): array
    {
        $files = glob($this->migrationsDir . '/*.php');
        if (!$files) return [];
        sort($files); // Natural order by filename prefix (001_, 002_, …)
        return $files;
    }

    private function getRanMigrationNames(): array
    {
        return $this->pdo
            ->query("SELECT migration_name FROM migrations ORDER BY id ASC")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    private function getPendingMigrations(): array
    {
        $ran   = $this->getRanMigrationNames();
        $files = $this->discoverMigrationFiles();

        return array_filter($files, function (string $file) use ($ran) {
            $migration = require $file;
            $name      = $migration['name'] ?? basename($file, '.php');
            return !in_array($name, $ran, true);
        });
    }

    private function findMigrationFile(string $migName): ?string
    {
        foreach ($this->discoverMigrationFiles() as $file) {
            $migration = require $file;
            if (($migration['name'] ?? '') === $migName) {
                return $file;
            }
        }
        return null;
    }

    private function recordMigration(string $name): void
    {
        $stmt = $this->pdo->prepare("INSERT IGNORE INTO migrations (migration_name) VALUES (?)");
        $stmt->execute([$name]);
    }

    // ── Logging helpers ─────────────────────────────────────────────────────
    private function info(string $msg):    void { $this->log[] = ['level' => 'info',    'msg' => $msg]; }
    private function success(string $msg): void { $this->log[] = ['level' => 'success', 'msg' => $msg]; }
    private function error(string $msg):   void { $this->log[] = ['level' => 'error',   'msg' => $msg]; }
    private function warn(string $msg):    void { $this->log[] = ['level' => 'warn',    'msg' => $msg]; }
}

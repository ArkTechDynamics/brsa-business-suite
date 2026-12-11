<?php

namespace App\Tenancy;

use App\Tenancy\Exceptions\InvalidTenantIdentifierException;
use App\Tenancy\Exceptions\TenantDatabaseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Owns the tenant database connections.
 *
 * For each tenant a dedicated Laravel connection is registered at runtime
 * (config `database.connections.tenant_<id>`), pointing to the tenant
 * database. The connection template comes from config/tenancy_brsa.php so no
 * credential is ever stored in the tenant context.
 *
 * Everything here is dormant until a middleware/job calls it: nothing in this
 * class is registered by a service provider.
 */
final class TenantDatabaseManager
{
    private ?string $previousDefaultConnection = null;

    public function __construct(
        private readonly string $centralConnection = 'saleprosaas_landlord',
        private readonly string $connectionPrefix = 'tenant_',
        private readonly string $databaseTemplate = 'brsa_tenant_{tenant}',
    ) {
    }

    /**
     * Build a manager from config/tenancy_brsa.php.
     */
    public static function fromConfig(): self
    {
        return new self(
            (string) config('tenancy_brsa.central_connection', 'saleprosaas_landlord'),
            (string) config('tenancy_brsa.tenant_connection_prefix', 'tenant_'),
            (string) config('tenancy_brsa.database.name_template', 'brsa_tenant_{tenant}')
        );
    }

    public function centralConnection(): string
    {
        return $this->centralConnection;
    }

    /**
     * Physical database name for a new tenant, from the configured template.
     */
    public function databaseNameFor(string $tenantId): string
    {
        $name = str_replace('{tenant}', $tenantId, $this->databaseTemplate);

        if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $name) !== 1) {
            throw InvalidTenantIdentifierException::forDatabaseName($name);
        }

        return $name;
    }

    /**
     * Laravel connection name for a tenant (safe config key).
     */
    public function connectionNameFor(TenantContext $tenant): string
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $this->connectionPrefix) !== 1) {
            throw TenantDatabaseException::invalidConnectionPrefix($this->connectionPrefix);
        }

        return $this->connectionPrefix . str_replace('-', '_', $tenant->id);
    }

    /**
     * Register the tenant connection in the runtime configuration.
     *
     * @return string The connection name.
     */
    public function configure(TenantContext $tenant): string
    {
        $name = $this->connectionNameFor($tenant);
        $template = (array) config('tenancy_brsa.database.tenant_connection', []);

        if ($template === []) {
            throw TenantDatabaseException::missingConnectionTemplate($name);
        }

        $template['database'] = $tenant->database;

        config(["database.connections.{$name}" => $template]);

        return $name;
    }

    /**
     * Resolved connection for the tenant (configured on the fly if needed).
     */
    public function connection(TenantContext $tenant): ConnectionInterface
    {
        $name = $this->configure($tenant);

        return DB::connection($name);
    }

    /**
     * Make the tenant connection the default one for the current process.
     *
     * The previous default is remembered so restoreDefault() can undo it.
     */
    public function useAsDefault(TenantContext $tenant): void
    {
        $name = $this->connectionNameFor($tenant);

        if (config("database.connections.{$name}") === null) {
            $this->configure($tenant);
        }

        if ($this->previousDefaultConnection === null) {
            $this->previousDefaultConnection = (string) config('database.default');
        }

        config(['database.default' => $name]);
    }

    /**
     * Restore the default connection that was active before useAsDefault().
     */
    public function restoreDefault(): void
    {
        if ($this->previousDefaultConnection !== null) {
            config(['database.default' => $this->previousDefaultConnection]);
            $this->previousDefaultConnection = null;
        }
    }

    /**
     * Forget the tenant connection (called at the end of a request/job so a
     * long-running worker never leaks a connection or a PDO handle).
     */
    public function purge(TenantContext $tenant): void
    {
        DB::purge($this->connectionNameFor($tenant));
    }

    /**
     * Create the tenant database when it does not exist yet.
     *
     * Identifier, charset and collation are whitelisted before being
     * interpolated: MySQL does not support bound parameters for DDL.
     */
    public function createDatabase(TenantContext $tenant): void
    {
        $charset = (string) config('tenancy_brsa.database.charset', 'utf8mb4');
        $collation = (string) config('tenancy_brsa.database.collation', 'utf8mb4_unicode_ci');

        $this->assertSqlToken('charset', $charset);
        $this->assertSqlToken('collation', $collation);

        try {
            DB::connection($this->centralConnection)->statement(sprintf(
                'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET %s COLLATE %s',
                $tenant->database,
                $charset,
                $collation
            ));
        } catch (Throwable $e) {
            throw TenantDatabaseException::cannotCreate($tenant, $e);
        }
    }

    /**
     * Whether the tenant database already exists (MySQL/MariaDB).
     */
    public function databaseExists(TenantContext $tenant): bool
    {
        try {
            return DB::connection($this->centralConnection)->selectOne(
                'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?',
                [$tenant->database]
            ) !== null;
        } catch (Throwable $e) {
            throw TenantDatabaseException::cannotInspect($tenant, $e);
        }
    }

    /**
     * Drop the tenant database.
     *
     * Double guarded: disabled by default in configuration, and never called
     * by the provisioning pipeline automatically.
     */
    public function dropDatabase(TenantContext $tenant): void
    {
        if (!config('tenancy_brsa.provisioning.allow_database_drop', false)) {
            throw TenantDatabaseException::dropNotAllowed($tenant);
        }

        try {
            DB::connection($this->centralConnection)->statement(sprintf(
                'DROP DATABASE IF EXISTS `%s`',
                $tenant->database
            ));
        } catch (Throwable $e) {
            throw TenantDatabaseException::cannotDrop($tenant, $e);
        }
    }

    private function assertSqlToken(string $field, string $value): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $value) !== 1) {
            throw TenantDatabaseException::unsafeSqlToken($field, $value);
        }
    }
}

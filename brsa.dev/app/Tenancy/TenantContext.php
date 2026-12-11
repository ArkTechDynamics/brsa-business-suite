<?php

namespace App\Tenancy;

use App\Tenancy\Exceptions\InvalidTenantIdentifierException;

/**
 * Immutable description of a resolved tenant.
 *
 * It carries everything the runtime needs to select the tenant database and
 * to take decisions (status, plan), but never a database password or any
 * other secret: connection credentials stay in configuration.
 *
 * Invariants enforced at construction:
 * - id is a safe DNS label / database suffix;
 * - database is a safe MySQL identifier;
 * - domain is a normalised valid host.
 */
final readonly class TenantContext
{
    public string $id;
    public string $domain;
    public string $database;
    public TenantStatus $status;
    public TenantPlan $plan;

    /** @var array<string, mixed> */
    public array $metadata;

    /**
     * @param array<string, mixed> $metadata Free-form tenant attributes (branding, modules, limits...).
     */
    public function __construct(
        string $id,
        string $domain,
        string $database,
        TenantStatus $status = TenantStatus::Pending,
        TenantPlan $plan = TenantPlan::BrsaStart,
        array $metadata = [],
    ) {
        if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $id) !== 1) {
            throw InvalidTenantIdentifierException::forTenantId($id);
        }

        if (preg_match('/^[A-Za-z0-9_]{1,64}$/', $database) !== 1) {
            throw InvalidTenantIdentifierException::forDatabaseName($database);
        }

        $domain = TenantDomain::normalize($domain);
        if (!TenantDomain::isValid($domain)) {
            throw InvalidTenantIdentifierException::forDomain($domain);
        }

        $this->id = $id;
        $this->domain = $domain;
        $this->database = $database;
        $this->status = $status;
        $this->plan = $plan;
        $this->metadata = $metadata;
    }

    /**
     * @param array<string, mixed> $data Keys: id, domain, database, status (string|TenantStatus),
     *                                  plan (string|TenantPlan), metadata (array).
     */
    public static function fromArray(array $data): self
    {
        $status = $data['status'] ?? TenantStatus::Pending;
        if (!$status instanceof TenantStatus) {
            $status = TenantStatus::from((string) $status);
        }

        $plan = $data['plan'] ?? TenantPlan::BrsaStart;
        if (!$plan instanceof TenantPlan) {
            $plan = TenantPlan::from((string) $plan);
        }

        return new self(
            (string) ($data['id'] ?? ''),
            (string) ($data['domain'] ?? ''),
            (string) ($data['database'] ?? ''),
            $status,
            $plan,
            (array) ($data['metadata'] ?? []),
        );
    }

    public function getKey(): string
    {
        return $this->id;
    }

    public function isServable(): bool
    {
        return $this->status->canServe();
    }

    public function metadata(string $key, mixed $default = null): mixed
    {
        return $this->metadata[$key] ?? $default;
    }

    public function withStatus(TenantStatus $status): self
    {
        return new self($this->id, $this->domain, $this->database, $status, $this->plan, $this->metadata);
    }

    public function withDomain(string $domain): self
    {
        return new self($this->id, $domain, $this->database, $this->status, $this->plan, $this->metadata);
    }

    public function withPlan(TenantPlan $plan): self
    {
        return new self($this->id, $this->domain, $this->database, $this->status, $plan, $this->metadata);
    }

    /**
     * Replace the metadata bag (use array_replace with metadata() for a merge).
     *
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return new self($this->id, $this->domain, $this->database, $this->status, $this->plan, $metadata);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'domain' => $this->domain,
            'database' => $this->database,
            'status' => $this->status->value,
            'plan' => $this->plan->value,
            'metadata' => $this->metadata,
        ];
    }
}

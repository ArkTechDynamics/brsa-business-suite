<?php

namespace Modules\Dms\Enums;

enum ActivityAction: string
{
    case Uploaded = 'uploaded';
    case Viewed = 'viewed';
    case Downloaded = 'downloaded';
    case Updated = 'updated';
    case Shared = 'shared';
    case Unshared = 'unshared';
    case Archived = 'archived';
    case Restored = 'restored';
    case Deleted = 'deleted';
    case VersionAdded = 'version_added';
    case Linked = 'linked';
    case Unlinked = 'unlinked';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Téléversé',
            self::Viewed => 'Consulté',
            self::Downloaded => 'Téléchargé',
            self::Updated => 'Mis à jour',
            self::Shared => 'Partagé',
            self::Unshared => 'Partage révoqué',
            self::Archived => 'Archivé',
            self::Restored => 'Restauré',
            self::Deleted => 'Supprimé',
            self::VersionAdded => 'Nouvelle version',
            self::Linked => 'Associé',
            self::Unlinked => 'Association retirée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Uploaded, self::VersionAdded => 'success',
            self::Downloaded => 'primary',
            self::Shared, self::Linked => 'info',
            self::Archived, self::Unshared, self::Unlinked => 'secondary',
            self::Deleted => 'danger',
            self::Restored => 'warning',
            default => 'light',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}

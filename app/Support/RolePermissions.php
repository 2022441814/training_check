<?php

namespace App\Support;

use App\Enums\UserRoles;

/**
 * Single source of truth for what each role is allowed to do.
 *
 * Every route middleware, controller check, policy and Blade @can()
 * reads from this matrix so the rules cannot drift apart again.
 */
final class RolePermissions
{
    /** Read records from every organization (compliance view). */
    public const VIEW_ALL_ORGANIZATIONS = 'records.view-all';

    /** Create, update and delete training records. */
    public const TRAININGS_MANAGE = 'trainings.manage';

    /** Browse the open training catalogue and enrol or withdraw. */
    public const TRAININGS_ENROLL = 'trainings.enroll';

    /** Open the participant directory (scoped to the role's organization). */
    public const PARTICIPANTS_VIEW = 'participants.view';

    /** Create, update and delete participant records. */
    public const PARTICIPANTS_MANAGE = 'participants.manage';

    /** Upload and remove training evidence. */
    public const EVIDENCE_MANAGE = 'evidence.manage';

    /** Add, remove and re-check external links. */
    public const LINKS_MANAGE = 'links.manage';

    /** Open the audit-ready media vault. */
    public const VAULT_VIEW = 'vault.view';

    /** Run a vault integrity verification. */
    public const VAULT_VERIFY = 'vault.verify';

    /** Open compliance reports and exports. */
    public const REPORTS_VIEW = 'reports.view';

    /** Open the append-only change audit trail. */
    public const AUDIT_VIEW = 'audit-trail.view';

    /** Open link health monitoring. */
    public const LINK_HEALTH_VIEW = 'link-health.view';

    /** Create calendar events for trainings. */
    public const CALENDAR_MANAGE = 'calendar.manage';

    /** Connect a personal calendar and manage the personal ICS feed. */
    public const CALENDAR_SETTINGS = 'calendar.settings';

    /**
     * Create, edit and remove login accounts across the whole platform.
     *
     * Only super_admin holds this: it is deliberately absent from every
     * entry in MAP below, so no tenant role can ever grant it to itself.
     */
    public const USERS_MANAGE = 'users.manage';

    /**
     * Register, edit and remove organizations (tenants).
     *
     * Super administrator only, for the same reason as USERS_MANAGE: a tenant
     * must never be able to create or rename its own tenant record.
     */
    public const ORGANIZATIONS_MANAGE = 'organizations.manage';

    /**
     * Capability map per role.
     *
     * super_admin is intentionally omitted: Gate::before grants every
     * ability to a super administrator.
     *
     * @var array<string, list<string>>
     */
    private const MAP = [
        UserRoles::ORGANIZATION_ADMIN => [
            self::TRAININGS_MANAGE,
            self::PARTICIPANTS_VIEW,
            self::PARTICIPANTS_MANAGE,
            self::EVIDENCE_MANAGE,
            self::LINKS_MANAGE,
            self::VAULT_VIEW,
            self::VAULT_VERIFY,
            self::REPORTS_VIEW,
            self::AUDIT_VIEW,
            self::LINK_HEALTH_VIEW,
            self::CALENDAR_MANAGE,
            self::CALENDAR_SETTINGS,
        ],

        UserRoles::TRAINING_COORDINATOR => [
            self::TRAININGS_MANAGE,
            self::PARTICIPANTS_VIEW,
            self::PARTICIPANTS_MANAGE,
            self::EVIDENCE_MANAGE,
            self::LINKS_MANAGE,
            self::VAULT_VIEW,
            self::VAULT_VERIFY,
            self::REPORTS_VIEW,
            self::AUDIT_VIEW,
            self::LINK_HEALTH_VIEW,
            self::CALENDAR_MANAGE,
            self::CALENDAR_SETTINGS,
        ],

        /*
         * Auditors are read-only but need the full picture across every
         * organization: they verify records, they never change them.
         */
        UserRoles::AUDITOR => [
            self::VIEW_ALL_ORGANIZATIONS,
            self::PARTICIPANTS_VIEW,
            self::VAULT_VIEW,
            self::REPORTS_VIEW,
            self::AUDIT_VIEW,
            self::LINK_HEALTH_VIEW,
            self::CALENDAR_SETTINGS,
        ],

        /*
         * Regular users only ever see their own training records, manage
         * their own calendar feed, and enrol themselves in the open
         * catalogue of their organization.
         */
        UserRoles::USER => [
            self::TRAININGS_ENROLL,
            self::CALENDAR_SETTINGS,
        ],
    ];

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW_ALL_ORGANIZATIONS,
            self::TRAININGS_MANAGE,
            self::TRAININGS_ENROLL,
            self::PARTICIPANTS_VIEW,
            self::PARTICIPANTS_MANAGE,
            self::EVIDENCE_MANAGE,
            self::LINKS_MANAGE,
            self::VAULT_VIEW,
            self::VAULT_VERIFY,
            self::REPORTS_VIEW,
            self::AUDIT_VIEW,
            self::LINK_HEALTH_VIEW,
            self::CALENDAR_MANAGE,
            self::CALENDAR_SETTINGS,
            self::USERS_MANAGE,
            self::ORGANIZATIONS_MANAGE,
        ];
    }

    /**
     * @return list<string>
     */
    public static function forRole(string $role): array
    {
        if ($role === UserRoles::SUPER_ADMIN) {
            return self::all();
        }

        return self::MAP[$role] ?? [];
    }

    public static function allows(string $role, string $ability): bool
    {
        return in_array($ability, self::forRole($role), true);
    }

    /**
     * Human readable capability labels used on the profile screen.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::VIEW_ALL_ORGANIZATIONS => 'View records from every organization',
            self::TRAININGS_MANAGE => 'Create and edit training records',
            self::TRAININGS_ENROLL => 'Browse the catalogue and enrol in trainings',
            self::PARTICIPANTS_VIEW => 'View the participant directory',
            self::PARTICIPANTS_MANAGE => 'Manage participants and attendance',
            self::EVIDENCE_MANAGE => 'Upload and remove evidence files',
            self::LINKS_MANAGE => 'Manage external links and snapshots',
            self::VAULT_VIEW => 'Open the media vault',
            self::VAULT_VERIFY => 'Run vault integrity checks',
            self::REPORTS_VIEW => 'Generate compliance reports',
            self::AUDIT_VIEW => 'Read the change audit trail',
            self::LINK_HEALTH_VIEW => 'Monitor external link health',
            self::CALENDAR_MANAGE => 'Publish trainings to calendars',
            self::CALENDAR_SETTINGS => 'Connect a personal calendar feed',
            self::USERS_MANAGE => 'Add, edit and remove user accounts',
            self::ORGANIZATIONS_MANAGE => 'Register, edit and remove organizations',
        ];
    }
}

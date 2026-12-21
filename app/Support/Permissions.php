<?php

namespace App\Support;

/** Permission names are `<resource>.<action>` (contract section 6). */
class Permissions
{
    public const ACTIONS = ['view', 'create', 'update', 'delete'];

    /** resource => allowed actions */
    public static function all(): array
    {
        $full = self::ACTIONS;

        return [
            'users' => $full,
            'roles' => $full,
            'apps' => $full,
            'entities' => $full,
            'employees' => $full,
            'site_settings' => $full,
            'audit_logs' => ['view'],
            'announcements' => $full,
            'documents' => $full,
            'document_categories' => $full,
        ];
    }

    /** Resources hr_editor may manage. */
    public const HR_RESOURCES = ['announcements', 'documents', 'document_categories'];

    /** @return list<string> */
    public static function names(): array
    {
        $names = [];
        foreach (self::all() as $resource => $actions) {
            foreach ($actions as $a) {
                $names[] = "$resource.$a";
            }
        }

        return $names;
    }
}

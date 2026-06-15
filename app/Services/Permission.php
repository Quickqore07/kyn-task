<?php

namespace App\Services;

use App\Models\User;

class Permission
{
    public static function schema(): array
    {
        return [
            [
                'name' => 'user',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'delete' => 0,
                ],
            ],
            [
                'name' => 'role',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'delete' => 0,
                ],
            ],
            [
                'name' => 'task',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'change-status' => 0,
                    'comment' => 0,
                ],
            ],
            [
                'name' => 'company',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'delete' => 0,
                ],
            ],
            [
                'name' => 'social_media',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'delete' => 0,
                ],
            ],
            [
                'name' => 'task_type',
                'actions' => [
                    'index' => 0,
                    'create' => 0,
                    'show' => 0,
                    'update' => 0,
                    'delete' => 0,
                ],
            ],
        ];
    }

    public static function merge(?array $stored): array
    {
        $schema = self::schema();

        if ($stored === null) {
            return $schema;
        }

        if (in_array('*', $stored, true)) {
            return array_map(function (array $module): array {
                $actions = [];

                foreach ($module['actions'] as $action => $value) {
                    $actions[$action] = 1;
                }

                return [
                    'name' => $module['name'],
                    'actions' => $actions,
                ];
            }, $schema);
        }

        $storedByName = collect($stored)->keyBy('name');

        return array_map(function (array $module) use ($storedByName): array {
            $storedModule = $storedByName->get($module['name']);

            if (! is_array($storedModule)) {
                return $module;
            }

            $actions = [];

            foreach ($module['actions'] as $action => $value) {
                $actions[$action] = (int) ($storedModule['actions'][$action] ?? 0);
            }

            return [
                'name' => $module['name'],
                'actions' => $actions,
            ];
        }, $schema);
    }

    public static function fromRequest(array $input): array
    {
        $permissions = [];

        foreach (self::schema() as $module) {
            $name = $module['name'];
            $actions = [];

            foreach (array_keys($module['actions']) as $action) {
                $actions[$action] = ! empty($input[$name][$action]) ? 1 : 0;
            }

            $permissions[] = [
                'name' => $name,
                'actions' => $actions,
            ];
        }

        return $permissions;
    }

    public static function can(?User $user, string $module, string $action): bool
    {
        if (! $user?->role) {
            return false;
        }

        $permissions = $user->role->permission ?? [];

        if (in_array('*', $permissions, true)) {
            return true;
        }

        foreach ($permissions as $item) {
            if (($item['name'] ?? null) !== $module) {
                continue;
            }

            return (bool) ($item['actions'][$action] ?? false);
        }

        return false;
    }
}

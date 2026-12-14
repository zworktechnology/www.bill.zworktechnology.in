<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/** Helpers around config/access.php. */
class Access
{
    /** @return list<string> */
    public static function systemPermissions(): array
    {
        return collect(config('access.modules'))
            ->flatMap(fn ($m, $module) => array_map(fn ($a) => "{$module}.{$a}", $m['actions']))
            ->values()->all();
    }

    public static function isSystem(string $permission): bool
    {
        return in_array($permission, self::systemPermissions(), true);
    }

    public static function module(string $permission): string
    {
        return Str::before($permission, '.');
    }

    public static function action(string $permission): string
    {
        return Str::contains($permission, '.') ? Str::after($permission, '.') : $permission;
    }

    public static function moduleLabel(string $module): string
    {
        return config("access.modules.{$module}.label") ?? Str::headline($module);
    }

    /**
     * Permissions grouped by module, built-in modules first.
     *
     * @param  Collection<int, Permission>  $permissions
     * @return Collection<string, Collection>
     */
    public static function group(Collection $permissions): Collection
    {
        $order = array_keys(config('access.modules'));

        return $permissions->groupBy(fn ($p) => self::module($p->name))
            ->map(function (Collection $items, string $module) {
                $actions = config("access.modules.{$module}.actions", []);

                // Built-in actions in their natural order (view, create, update, delete), then custom ones A–Z.
                return $items->sortBy(fn ($p) => [
                    ($i = array_search(self::action($p->name), $actions, true)) === false ? PHP_INT_MAX : $i,
                    $p->name,
                ])->values();
            })
            ->sortBy(fn ($items, $module) => [array_search($module, $order, true) === false ? 1 : 0, array_search($module, $order, true), $module]);
    }
}

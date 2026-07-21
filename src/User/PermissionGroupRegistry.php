<?php

declare(strict_types=1);

namespace CraftCms\Cms\User;

use CraftCms\Cms\User\Data\Permission;
use CraftCms\Cms\User\Data\PermissionGroup;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

#[Singleton]
class PermissionGroupRegistry
{
    /** @var list<PermissionGroup> */
    private array $groups = [];

    public function register(PermissionGroup ...$groups): void
    {
        foreach ($groups as $group) {
            $this->groups[] = $this->copyGroup($group);
        }
    }

    public function remove(string ...$handles): void
    {
        $this->groups = array_values(array_filter(
            $this->groups,
            fn (PermissionGroup $group) => ! in_array($group->handle, $handles, true),
        ));
    }

    /** @return Collection<int, PermissionGroup> */
    public function groups(): Collection
    {
        return app(UserPermissions::class)
            ->getAllPermissions()
            ->map($this->copyGroup(...));
    }

    /**
     * @internal
     *
     * @return Collection<int, PermissionGroup>
     */
    public function registeredGroups(): Collection
    {
        return Collection::make($this->groups)->map($this->copyGroup(...));
    }

    private function copyGroup(PermissionGroup $group): PermissionGroup
    {
        return new PermissionGroup(
            heading: $group->heading,
            permissions: $this->copyPermissions($group->permissions),
        );
    }

    /**
     * @param  Collection<int, Permission>  $permissions
     * @return Collection<int, Permission>
     */
    private function copyPermissions(Collection $permissions): Collection
    {
        return $permissions->map(fn (Permission $permission) => new Permission(
            key: $permission->key,
            label: $permission->label,
            info: $permission->info,
            warning: $permission->warning,
            nested: $this->copyPermissions($permission->nested),
        ));
    }
}

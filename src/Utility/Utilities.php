<?php

declare(strict_types=1);

namespace CraftCms\Cms\Utility;

use CraftCms\Cms\Config\GeneralConfig;
use CraftCms\Cms\Edition;
use CraftCms\Cms\Support\Facades\Volumes;
use CraftCms\Cms\Utility\Events\UtilitiesResolving;
use CraftCms\Cms\Utility\Utilities\AssetIndexes;
use CraftCms\Cms\Utility\Utilities\DbBackup;
use CraftCms\Cms\Utility\Utilities\ProjectConfig as ProjectConfigUtility;
use CraftCms\Cms\Utility\Utilities\SystemMessages as SystemMessagesUtility;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Collection;

use function CraftCms\Cms\currentUser;

#[Singleton]
readonly class Utilities
{
    public function __construct(
        private GeneralConfig $generalConfig,
        private UtilityTypeRegistry $utilityTypeRegistry,
    ) {}

    /**
     * Returns all available utility type classes.
     *
     * @return Collection<class-string<Utility>>
     */
    public function getAllUtilityTypes(): Collection
    {
        $utilityTypes = $this->utilityTypeRegistry->all()
            /** @var class-string<Utility> $class */
            ->reject(fn (string $class) => match ($class) {
                SystemMessagesUtility::class => ! Edition::isAtLeast(Edition::Pro),
                AssetIndexes::class => Volumes::getAllVolumes()->isEmpty(),
                DbBackup::class => $this->generalConfig->backupCommand === false,
                default => false,
            });

        event($event = new UtilitiesResolving($utilityTypes));

        $disabledUtilities = array_flip($this->generalConfig->disabledUtilities);

        return $event->types
            /** @var class-string<Utility> $class */
            ->filter(fn (string $class) => ! isset($disabledUtilities[$class::id()]) && $class::isSelectable());
    }

    /**
     * Returns all utility type classes that the user has permission to use.
     *
     * @return Collection<class-string<Utility>>
     */
    public function getAuthorizedUtilityTypes(): Collection
    {
        return Collection::make($this->getAllUtilityTypes())
            ->filter(fn (string $class) => $this->checkAuthorization($class));
    }

    /**
     * Returns whether the current user is authorized to use a given utility.
     *
     * @param  class-string<Utility>  $class  The utility class
     */
    public function checkAuthorization(string $class): bool
    {
        $user = currentUser();

        // The Project Config utility is for admins only!
        if ($class === ProjectConfigUtility::class && ! $user?->isAdmin()) {
            return false;
        }

        $utilityId = $class::id();

        if (! $user?->can("utility:$utilityId")) {
            return false;
        }

        // Make sure the utility isn't disabled
        if (in_array($utilityId, $this->generalConfig->disabledUtilities)) {
            return false;
        }

        return true;
    }

    /**
     * Returns a utility class by its ID
     *
     * @return class-string<Utility>|null
     */
    public function getUtilityTypeById(string $id): ?string
    {
        return $this->getAllUtilityTypes()
            /** @var class-string<Utility> $class */
            ->first(fn (string $class) => $class::id() === $id);
    }

    /**
     * Retrieves the total badge count for all utilities
     * the current user is authorized to access.
     */
    public function getUtilitiesBadgeCount(): int
    {
        return $this->getAuthorizedUtilityTypes()
            /** @var class-string<Utility> $class */
            ->sum(fn (string $class) => $class::badgeCount());
    }
}

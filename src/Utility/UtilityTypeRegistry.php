<?php

declare(strict_types=1);

namespace CraftCms\Cms\Utility;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Utility\Utilities\AssetIndexes;
use CraftCms\Cms\Utility\Utilities\ClearCaches;
use CraftCms\Cms\Utility\Utilities\DbBackup;
use CraftCms\Cms\Utility\Utilities\DeprecationErrors;
use CraftCms\Cms\Utility\Utilities\FindAndReplace;
use CraftCms\Cms\Utility\Utilities\Migrations;
use CraftCms\Cms\Utility\Utilities\PhpInfo;
use CraftCms\Cms\Utility\Utilities\ProjectConfig;
use CraftCms\Cms\Utility\Utilities\QueueManager;
use CraftCms\Cms\Utility\Utilities\SystemMessages;
use CraftCms\Cms\Utility\Utilities\SystemReport;
use CraftCms\Cms\Utility\Utilities\Updates;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<Utility> */
#[Singleton]
class UtilityTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(Utility::class, [
            Updates::class,
            SystemReport::class,
            ProjectConfig::class,
            PhpInfo::class,
            SystemMessages::class,
            AssetIndexes::class,
            QueueManager::class,
            ClearCaches::class,
            DeprecationErrors::class,
            DbBackup::class,
            FindAndReplace::class,
            Migrations::class,
        ]);
    }
}

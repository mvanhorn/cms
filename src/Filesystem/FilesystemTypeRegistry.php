<?php

declare(strict_types=1);

namespace CraftCms\Cms\Filesystem;

use CraftCms\Cms\Component\TypeRegistry;
use CraftCms\Cms\Filesystem\Contracts\FsInterface;
use CraftCms\Cms\Filesystem\Filesystems\Local;
use Illuminate\Container\Attributes\Singleton;

/** @extends TypeRegistry<FsInterface> */
#[Singleton]
class FilesystemTypeRegistry extends TypeRegistry
{
    public function __construct()
    {
        parent::__construct(FsInterface::class, [
            Local::class,
        ]);
    }
}

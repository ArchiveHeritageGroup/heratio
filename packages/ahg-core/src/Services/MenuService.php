<?php

namespace AhgCore\Services;

/**
 * @deprecated Renamed to AhgCore\Services\MenuTreeReader (the layout menu
 *             reader). This alias keeps old references working; new code
 *             should use MenuTreeReader. The menu editor is the unrelated
 *             AhgMenuManage\Services\MenuService.
 */
class_alias(MenuTreeReader::class, MenuService::class);

<?php
namespace X\Module;

use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

class Admin {
    public static function buildMenu (&$aGlobalMenu, mixed &$aModuleMenu) {
        foreach ($aModuleMenu as $i=>$arMenu) {
            if (($arMenu['items_id'] ?? '') === 'menu_util') {
                $aModuleMenu[$i]['items'][]= array(
                        'parent_menu' => 'menu_util', 
                        //'icon' => 'default_menu_icon',
                        //'page_icon' => 'default_page_icon',
                        'sort' => '900',
                        'text' => Loc::getMessage('X_MODULE_ADMIN_TEXT'),
                        'title' => Loc::getMessage('X_MODULE_ADMIN_TITLE'),
                        'url'  =>  '/bitrix/admin/x_module_modules.php'
                        
                    );
                if (isset($GLOBALS['USER']) && $GLOBALS['USER']->IsAdmin()) {
                    $aModuleMenu[$i]['items'][] = [
                        'parent_menu' => 'menu_util',
                        'sort' => '910',
                        'text' => Loc::getMessage('X_MODULE_ADMIN_LOGS_TEXT'),
                        'title' => Loc::getMessage('X_MODULE_ADMIN_LOGS_TITLE'),
                        'url' => '/bitrix/admin/x_module_modules.php?view=logs&lang='.LANGUAGE_ID,
                    ];
                }
                break;
            }
        }
    }
    
}


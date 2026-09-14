<?php
namespace X\Module\Util;

use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

class Options
{
    
    /*
     * получает на вход объект модуля, код вкладки и возвращает массив вкладки или false,
     * если вкладка выключена в config.php
     * Так же может содержать $dctStrings - массив с заголовками вкладки,
     * иначе последние будут подключатся из X_MODULE_UTIL_OPTIONS_
    */
    public static function getTab (\X\Module\Module $module, string $Сode, array $dctStrings=[])
    {
        if (!$module->getConfig('optionspage','showtab_'.$Сode)) return false;
        
        $StrCode = strtoupper($Сode);
        
        $dctTab = $dctStrings;
        $dctTab['DIV'] = $Сode;
        if (!$dctTab['TAB']) $dctTab['TAB'] = Loc::getMessage('X_MODULE_UTIL_OPTIONS_TAB_'.$StrCode);
        if (!$dctTab['TITLE']) $dctTab['TITLE'] = Loc::getMessage('X_MODULE_UTIL_OPTIONS_TABTITLE_'.$StrCode);
        if (!$dctTab['SUBTITLE']) $dctTab['SUBTITLE'] = Loc::getMessage('X_MODULE_UTIL_OPTIONS_TABSUBTITLE_'.$StrCode);
        return $dctTab;
    }

    public static function getOptionsPageFile (): string
    {
        \Bitrix\Main\Loader::includeModule('x.module');
        $module = new \X\Module\Module;
        return $module->MODULE_PATH_ABS.'/options_page.php';
    }
}
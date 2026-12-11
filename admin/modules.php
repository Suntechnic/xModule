<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use X\Module\Modules;
use X\Module\Util\Html;

require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_before.php';

if (\Bitrix\Main\Context::getCurrent()->getRequest()->getQuery('view') === 'logs') {
    require __DIR__.'/views/logs.php';
    return;
}

/** @var CMain $APPLICATION */
if ($APPLICATION->GetGroupRight('x.module') !== 'W') {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
    return;
}
if (!Loader::includeModule('x.module')) return;

Loc::loadMessages(__FILE__);
$tabControl = new CAdminTabControl('tabControl', [[
    'DIV' => 'modules',
    'TAB' => Loc::getMessage('X_MODULE_ADMIN_MODULES_TABBASEDMODULES'),
    'TITLE' => Loc::getMessage('X_MODULE_ADMIN_MODULES_TABTITLEBASEDMODULES'),
]]);

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php';

$modules = new Modules();
$tabControl->Begin();
$tabControl->BeginNextTab();
foreach ($modules as $module) {
    echo Html::adminTabRow(
        '<b>'.htmlspecialcharsbx((string)$module->MODULE_NAME).'</b> ('
        .htmlspecialcharsbx($module->MODULE_ID).')<br>'
        .htmlspecialcharsbx((string)$module->MODULE_DESCRIPTION),
        htmlspecialcharsbx((string)Loc::getMessage('X_MODULE_ADMIN_MODULES_INSTALLED'))
    );
}
if (!$modules->count()) {
    echo Html::adminTabRow(htmlspecialcharsbx((string)Loc::getMessage('X_MODULE_ADMIN_MODULES_NOMODULES')));
}
$tabControl->End();

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_admin.php';

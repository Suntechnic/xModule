<?php
use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

if (!defined('ADMIN_SECTION') || ADMIN_SECTION !== true || !check_bitrix_sessid()) return;

Loc::loadMessages(__FILE__);
$request = Application::getInstance()->getContext()->getRequest();
$ModuleId = $request->get('id');
if (!is_string($ModuleId)) return;
if (!ModuleManager::isModuleInstalled($ModuleId)) {
    CAdminMessage::ShowNote(Loc::getMessage('X_MODULE_UNSTEP_COMPLETE'));
    return;
}
?>
<form method="post">
    <?=bitrix_sessid_post()?>
    <input type="hidden" name="lang" value="<?=htmlspecialcharsbx(LANGUAGE_ID)?>">
    <input type="hidden" name="id" value="<?=htmlspecialcharsbx($ModuleId)?>">
    <input type="hidden" name="uninstall" value="Y">
    <input type="hidden" name="x_module_uninstall" value="<?=htmlspecialcharsbx($ModuleId)?>">
    <p><label><input type="radio" name="savedata" value="Y" checked>
        <?=htmlspecialcharsbx(Loc::getMessage('X_MODULE_UNSTEP_SAVE'))?></label></p>
    <p><label><input type="radio" name="savedata" value="N">
        <?=htmlspecialcharsbx(Loc::getMessage('X_MODULE_UNSTEP_DELETE'))?></label></p>
    <input type="submit" class="adm-btn-save" value="<?=htmlspecialcharsbx(Loc::getMessage('X_MODULE_UNSTEP_SUBMIT'))?>">
</form>

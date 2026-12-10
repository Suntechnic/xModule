<?php
if (!check_bitrix_sessid()) return;
if (!class_exists('X\Module\Module')) include __DIR__.'/../lib/module.php';
$module = new \X\Module\Module;
\CAdminMessage::ShowNote($module->getMessage('INSTALL_MESSAGE'));
$Notice = \X\Module\Module::routeConfigurationNotice();
if ($Notice !== null) {
    \CAdminMessage::ShowMessage($Notice);
}

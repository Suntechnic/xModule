<?php
if (!check_bitrix_sessid()) return;
if (!class_exists('X\Module\Module')) include __DIR__.'/../lib/module.php';
$module = new \X\Module\Module;
\CAdminMessage::ShowNote($module->getMessage('UNINSTALL_MESSAGE'));
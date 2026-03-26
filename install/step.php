<?php
if (!check_bitrix_sessid()) return;
if (!class_exists('X\Module\Module')) include __DIR__.'/../lib/module.php';
\CAdminMessage::ShowNote($module->getMessage('INSTALL_MESSAGE'));
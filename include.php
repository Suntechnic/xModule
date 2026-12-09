<?php
// \Bitrix\Main\Loader::includeModule('x.module');

$tmpMODULE_PATH_ABS = __DIR__; // Папка модуля, например: /home/bitrix/www/local/modules/x.module
$tmpMODULE_DIR = basename($tmpMODULE_PATH_ABS); // Название папки модуля, например: x.module
$tmpMODULE_SPACE = explode('.',$tmpMODULE_DIR)[0]; // Пространство имён, например: x
$tmpMODULE_UID = explode('.',$tmpMODULE_DIR)[1]; // Уникальный идентификатор, например: module

$Class = '\\'.ucfirst($tmpMODULE_SPACE).'\\'.ucfirst($tmpMODULE_UID).'\Module'; // Класс модуля, например: \X\Module\Module
unset($tmpMODULE_PATH_ABS,$tmpMODULE_DIR,$tmpMODULE_SPACE,$tmpMODULE_UID);

$module = new $Class(); unset($Class);

$module->regEntities();
$module->loadComposerLibs();

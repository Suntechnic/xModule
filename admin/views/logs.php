<?php

use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use X\Module\Logs;
use X\Module\LogEntry;
use X\Module\Module;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) return;

/** @var CMain $APPLICATION */
/** @var CUser $USER */
if (!$USER->IsAdmin()) {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
    return;
}
if (!Loader::includeModule('x.module')) return;

Loc::loadMessages(__FILE__);
$message = static fn (string $Code): string => htmlspecialcharsbx((string)Loc::getMessage('X_MODULE_LOGS_'.$Code));
$dctBase = ['view' => 'logs', 'lang' => LANGUAGE_ID];
$url = static fn (array $dctParams): string => htmlspecialcharsbx(
    '/bitrix/admin/x_module_modules.php?'.http_build_query($dctBase + $dctParams, '', '&', PHP_QUERY_RFC3986)
);

$request = Context::getCurrent()->getRequest();
$logs = new Logs(Module::logRoot());
$lstModules = $logs->getModules();
$ModuleId = $request->getQuery('module');
$ModuleId = in_array($ModuleId, $lstModules, true) ? $ModuleId : '';
$Name = $request->getQuery('file');
$Name = is_string($Name) ? $Name : '';
$Before = $request->getQuery('before');
$Before = is_string($Before) ? filter_var($Before, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
$dctPage = $Name !== '' && $ModuleId !== '' ? $logs->readPage($ModuleId, $Name, $Before === false ? null : $Before) : null;
$lstFiles = [];
if ($Name === '') {
    foreach ($ModuleId === '' ? $lstModules : [$ModuleId] as $ListModuleId) {
        foreach ($logs->getFiles($ListModuleId) as $dctFile) {
            $lstFiles[] = $dctFile;
        }
    }
    usort($lstFiles, static fn (array $dctFirst, array $dctSecond): int =>
        ($dctSecond['MTIME'] <=> $dctFirst['MTIME'])
        ?: ([$dctFirst['MODULE'], $dctFirst['NAME']] <=> [$dctSecond['MODULE'], $dctSecond['NAME']])
    );
}

$APPLICATION->SetTitle(Loc::getMessage('X_MODULE_LOGS_TITLE'));
header('Cache-Control: no-store');
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php';

if ($Name !== ''):
    $dctFileQuery = ['module' => $ModuleId, 'file' => $Name]; ?>
    <p>
        <a class="adm-btn" href="<?=$url(['module' => $ModuleId])?>"><?=$message('BACK')?></a>
        <?php if ($dctPage !== null): ?>
            <a class="adm-btn" href="<?=$url($dctFileQuery)?>"><?=$message('REFRESH')?></a>
            <?php if ($dctPage['BEFORE'] !== null): ?>
                <a class="adm-btn" href="<?=$url($dctFileQuery + ['before' => $dctPage['BEFORE']])?>"><?=$message('PREVIOUS')?></a>
            <?php endif; ?>
        <?php endif; ?>
    </p>
    <?php if ($dctPage === null): ?>
        <p><?=$message('UNAVAILABLE')?></p>
    <?php else: ?>
        <h2><?=htmlspecialcharsbx($ModuleId.' / '.$Name)?></h2>
        <?php if ($dctPage['LIMITED']): ?>
            <p><?=$message('LIMITED')?></p>
        <?php endif; ?>
        <?php if ($dctPage['TEXT'] === ''): ?>
            <p><?=$message('EMPTY_FILE')?></p>
        <?php else: ?>
            <?php
            $escape = static fn (string $Text): string => htmlspecialchars($Text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $lstLines = explode("\n", $dctPage['TEXT']);
            if (end($lstLines) === '') {
                array_pop($lstLines);
            }
            ?>
            <style>
                .x-log-table { border-collapse: collapse; width: 100%; background: #fff; }
                .x-log-table th, .x-log-table td { text-align: left; vertical-align: top; padding: 9px 12px; border-bottom: 1px solid #dfe5e8; }
                .x-log-table th { background: #edf2f4; color: #424f56; }
                .x-log-table tr { --accent: #535e65; --tint: #edf0f2; }
                .x-log-table .error { --accent: #982c29; --tint: #ffebe8; }
                .x-log-table .warning { --accent: #825306; --tint: #fff1cd; }
                .x-log-table .info { --accent: #155e87; --tint: #e4f3fc; }
                .x-log-table .debug { --accent: #505477; --tint: #eeeff7; }
                .x-log-table .success { --accent: #176444; --tint: #e4f6ed; }
                .x-log-table td:first-child { border-left: 3px solid var(--accent); font-variant-numeric: tabular-nums; }
                .x-log-table td { overflow-wrap: anywhere; }
                .x-log-table .badge { display: inline-block; padding: 2px 7px; border-radius: 4px; background: var(--tint); color: var(--accent); font-size: 12px; font-weight: bold; }
                .x-log-table td:last-child { width: 65%; }
                .x-log-table .body { white-space: pre-wrap; }
                .x-log-table summary { cursor: pointer; color: #365a70; }
                .x-log-table pre { white-space: pre-wrap; margin: 6px 0 0; }
            </style>
            <div style="overflow:auto;max-height:70vh">
                <table class="x-log-table">
                    <thead><tr><th><?=$message('TIME')?></th><th><?=$message('LEVEL')?></th><th><?=$message('MESSAGE')?></th></tr></thead>
                    <tbody>
                    <?php foreach ($lstLines as $Line): ?>
                        <?php $dctEntry = LogEntry::parse(rtrim($Line, "\r")); ?>
                        <tr class="<?=$dctEntry['TONE']?>">
                            <td><?=$escape($dctEntry['TIME']) ?: '—'?></td>
                            <td><span class="badge"><?=$dctEntry['LEVEL'] !== '' ? $escape($dctEntry['LEVEL']) : $message('NO_LEVEL')?></span></td>
                            <td><div class="body"><?=$escape($dctEntry['MESSAGE'])?></div>
                                <?php if ($dctEntry['DETAILS'] !== ''): ?>
                                    <details><summary><?=$message('DETAILS')?></summary><pre><?=$escape($dctEntry['DETAILS'])?></pre></details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php else: ?>
    <form method="get" action="/bitrix/admin/x_module_modules.php">
        <input type="hidden" name="view" value="logs">
        <input type="hidden" name="lang" value="<?=htmlspecialcharsbx(LANGUAGE_ID)?>">
        <label for="x-module-log-module"><?=$message('MODULE')?></label>
        <select id="x-module-log-module" name="module">
            <option value=""><?=$message('ALL_MODULES')?></option>
            <?php foreach ($lstModules as $ListModuleId): ?>
                <option value="<?=htmlspecialcharsbx($ListModuleId)?>"<?=$ModuleId === $ListModuleId ? ' selected' : ''?>><?=htmlspecialcharsbx($ListModuleId)?></option>
            <?php endforeach; ?>
        </select>
        <input type="submit" value="<?=$message('FILTER')?>">
    </form>
    <?php if (!$lstFiles): ?>
        <p><?=$message('NO_FILES')?></p>
    <?php else: ?>
        <div class="adm-list-table-wrap" style="margin-top:12px;overflow-x:auto">
            <table class="adm-list-table">
                <thead>
                    <tr class="adm-list-table-header">
                        <?php foreach (['MODULE', 'FILE', 'SIZE', 'MODIFIED'] as $Column): ?>
                            <td class="adm-list-table-cell"><div class="adm-list-table-cell-inner"><?=$message($Column)?></div></td>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lstFiles as $dctFile): ?>
                        <tr class="adm-list-table-row">
                            <td class="adm-list-table-cell"><?=htmlspecialcharsbx($dctFile['MODULE'])?></td>
                            <td class="adm-list-table-cell"><a href="<?=$url(['module' => $dctFile['MODULE'], 'file' => $dctFile['NAME']])?>"><?=htmlspecialcharsbx($dctFile['NAME'])?></a></td>
                            <td class="adm-list-table-cell"><?=htmlspecialcharsbx(CFile::FormatSize($dctFile['SIZE']))?></td>
                            <td class="adm-list-table-cell"><?=htmlspecialcharsbx(ConvertTimeStamp($dctFile['MTIME'], 'FULL'))?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif;

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_admin.php';

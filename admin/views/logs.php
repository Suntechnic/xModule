<?php

use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use X\Module\Logs;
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
            <pre style="white-space:pre-wrap;overflow-wrap:anywhere;overflow:auto;max-height:70vh"><?=htmlspecialchars($dctPage['TEXT'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')?></pre>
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

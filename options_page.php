<?php

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use X\Module\Modules;
use X\Module\Util\Html;
use X\Module\Util\Options;

/** @var CMain $APPLICATION */
global $APPLICATION;

$ModuleId = $dctModuleProps['MODULE_ID'] ?? '';
if ($ModuleId === '') return;
if ($APPLICATION->GetGroupRight($ModuleId) !== 'W') {
    $APPLICATION->AuthForm(GetMessage('ACCESS_DENIED'));
    return;
}
if (!Loader::includeModule($ModuleId)) return;

$selfModule = Modules::getModule($ModuleId);
$refOptions = $selfModule->getOptions();
$refTechOptions = [];
$lstAgents = [];
$dctOptionsTab = $refOptions ? Options::getTab($selfModule, 'options') : false;
$dctTechTab = Options::getTab($selfModule, 'optionstech');
if ($dctTechTab) {
    foreach (array_diff_key($selfModule->getOptionsSets(), $refOptions) as $Code => $_) {
        $refTechOptions[$Code] = ['title' => $Code];
    }
}
$lstTabs = [];
if ($dctOptionsTab) $lstTabs[] = $dctOptionsTab;
if ($dctTechTab && $refTechOptions) $lstTabs[] = $dctTechTab;
if ($dctTab = Options::getTab($selfModule, 'agents')) {
    $lstAgents = $selfModule->getAgents();
    if ($lstAgents) $lstTabs[] = $dctTab;
}
$refAjaxControllers = $selfModule->getAjaxControllers();
if ($refAjaxControllers && ($dctTab = Options::getTab($selfModule, 'ajax'))) {
    $lstTabs[] = $dctTab;
}
$refDocs = [];
foreach (['readme', 'changelog'] as $Code) {
    if (($dctTab = Options::getTab($selfModule, $Code)) && ($Doc = $selfModule->getDoc($Code)) !== '') {
        $lstTabs[] = $dctTab;
        $refDocs[$Code] = $Doc;
    }
}
if (!$lstTabs) return;

$tabControl = new CAdminTabControl('tabControl', $lstTabs);
$BackUrl = '/bitrix/admin/settings.php?mid='.rawurlencode($ModuleId).'&lang='.rawurlencode(LANG);
$request = Application::getInstance()->getContext()->getRequest();
$refEditable = ($dctOptionsTab ? $refOptions : []) + $refTechOptions;

if ($refEditable && $request->isPost() && $request->getPost('update_options') === 'Y' && check_bitrix_sessid()) {
    $refPosted = $request->getPost('options');
    if ($refPosted === null || (is_array($refPosted) && is_array($refPosted['module'] ?? []))) {
        $refValues = $refPosted['module'] ?? [];
        foreach ($refEditable as $Code => $dctOpt) {
            if (is_string($refValues[$Code] ?? null)) {
                $selfModule->setOption($Code, $refValues[$Code]);
            } elseif (!array_key_exists($Code, $refValues) && isset($dctOpt['value'])) {
                $selfModule->setOption($Code, '');
            }
        }
    }
    LocalRedirect($BackUrl.'&'.$tabControl->ActiveTabParam());
}

?>
<form method="post" name="post_form" action="<?=htmlspecialcharsbx($BackUrl)?>">
    <?=bitrix_sessid_post()?>
    <input type="hidden" name="update_options" value="Y">
    <?php
    $tabControl->Begin();
    foreach ($lstTabs as $dctTab) {
        $tabControl->BeginNextTab();
        if ($dctTab['SUBTITLE']) {
            echo Html::adminTabRow(htmlspecialcharsbx($dctTab['SUBTITLE']));
        }

        $Tab = $dctTab['DIV'];
        if ($Tab === 'options' || $Tab === 'optionstech') {
            foreach ($Tab === 'options' ? $refOptions : $refTechOptions as $Code => $dctOpt) {
                echo Html::adminTabRow(
                    htmlspecialcharsbx((string)($dctOpt['title'] ?? $Code)),
                    Html::optionInput($Code, $dctOpt, $selfModule->getOption($Code), 'module', $selfModule)
                );
            }
        } elseif ($Tab === 'agents') {
            foreach ($lstAgents as $dctAgent) {
                echo Html::adminTabRow(htmlspecialcharsbx((string)($dctAgent['title'] ?? '')), Html::agent($dctAgent));
            }
        } elseif ($Tab === 'ajax') {
            foreach ($refAjaxControllers as $Class => $Alias) {
                echo Html::adminTabRow(htmlspecialcharsbx($Class.' => '.$Alias));
            }
        } elseif (isset($refDocs[$Tab])) {
            echo Html::adminTabRow(\CBXSanitizer::Sanitize($refDocs[$Tab], 'MIDDLE'));
        }
    }
    if ($refEditable) $tabControl->Buttons(['back_url' => $BackUrl]);
    $tabControl->End();
    ?>
</form>

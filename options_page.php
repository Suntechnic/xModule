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
$sanitizer = new \CBXSanitizer();
$sanitizer->SetLevel(\CBXSanitizer::SECURE_LEVEL_MIDDLE);
$sanitizer->AddTags(['em' => []]);
$sanitizer->ApplyDoubleEncode(false);
foreach (['readme', 'changelog'] as $Code) {
    if (($dctTab = Options::getTab($selfModule, $Code)) && ($Doc = $selfModule->getDoc($Code)) !== '') {
        $lstTabs[] = $dctTab;
        $refDocs[$Code] = $sanitizer->SanitizeHtml($Doc);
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
<?php if ($refDocs): ?>
    <style>
        .x-module-doc {
            max-width: 90ch;
            overflow-x: auto;
            text-align: start;
            font-size: 14px;
            font-weight: normal;
            line-height: 1.55;
        }
        .x-module-doc > :first-child { margin-block-start: 0; }
        .x-module-doc > :last-child { margin-block-end: 0; }
        .x-module-doc :is(ul, ol) { padding-inline-start: 1.75em; }
        .x-module-doc pre {
            overflow-x: auto;
            padding: 0.75em 1em;
            border: 1px solid #dce5e9;
            border-radius: 4px;
            background: #f5f8f9;
        }
        .x-module-doc img { max-width: 100%; height: auto; }
        .x-module-doc table { border-collapse: collapse; }
        .adm-detail-content .x-module-doc :is(th, td) {
            padding: 0.35em 0.65em;
            border: 1px solid #dce5e9;
            font-size: inherit;
        }
    </style>
<?php endif; ?>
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
            ?>
            <tr>
                <td colspan="2">
                    <article class="x-module-doc"><?=$refDocs[$Tab]?></article>
                </td>
            </tr>
            <?php
        }
    }
    if ($refEditable) $tabControl->Buttons(['back_url' => $BackUrl]);
    $tabControl->End();
    ?>
</form>

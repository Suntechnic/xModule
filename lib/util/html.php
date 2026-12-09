<?php
namespace X\Module\Util;

class Html
{
    /** Формирует строку таблицы из подготовленных HTML-фрагментов. */
    public static function adminTabRow (string $title, string $conten = ''): string
    {
        ob_start();
        if ($conten !== ''): ?>
            <tr>
                <td width="40%"><?=$title?></td>
                <td width="60%"><?=$conten?></td>
            </tr>
        <?php else: ?>
            <tr><th colspan="2" style="text-align:center;"><?=$title?></th></tr>
        <?php endif;
        return ob_get_clean();
    }

    /** Показывает сигнатуру и расписание агента без элементов управления. */
    public static function agent (array $dctAgent, $TimeResult = null): string
    {
        return htmlspecialcharsbx((string)($dctAgent['name'] ?? ''))
            .' ('.(int)($dctAgent['interval'] ?? 0).' с, '
            .htmlspecialcharsbx((string)($dctAgent['period'] ?? 'N')).')';
    }

    /** Формирует поле опции и экранирует имена, значения и подписи. */
    public static function optionInput (
        string $CodeOption,
        array $dctOpt,
        $CurVal = null,
        string $Section = 'module',
        ?\X\Module\Module $module = null
    ): string {
        $Name = htmlspecialcharsbx('options['.$Section.']['.$CodeOption.']');
        $CurVal = (string)($CurVal ?? '');
        $refOptions = $dctOpt['options'] ?? null;
        if (is_string($refOptions) && $module && is_callable([$module, $refOptions])) {
            $refOptions = $module->{$refOptions}();
        }

        ob_start();
        if (is_array($refOptions)): ?>
            <select name="<?=$Name?>" class="typeselect">
                <option value=""></option>
                <?php foreach ($refOptions as $Val => $Title): ?>
                    <option value="<?=htmlspecialcharsbx((string)$Val)?>"<?php if ((string)$Val === $CurVal): ?> selected<?php endif; ?>><?=htmlspecialcharsbx((string)$Title)?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif (isset($dctOpt['value'])):
            $Val = (string)$dctOpt['value'];
            $InputId = htmlspecialcharsbx($CodeOption.'_'.(new \Bitrix\Main\Type\RandomSequence())->randString(8));
            ?>
            <input type="checkbox" id="<?=$InputId?>" name="<?=$Name?>" value="<?=htmlspecialcharsbx($Val)?>"
                class="adm-designed-checkbox"<?php if ($Val === $CurVal): ?> checked<?php endif; ?>>
            <label class="adm-designed-checkbox-label" for="<?=$InputId?>"
                title="<?=htmlspecialcharsbx((string)($dctOpt['title'] ?? $CodeOption))?>"></label>
        <?php else: ?>
            <input type="text" name="<?=$Name?>" value="<?=htmlspecialcharsbx($CurVal)?>">
        <?php endif;
        return ob_get_clean();
    }
}

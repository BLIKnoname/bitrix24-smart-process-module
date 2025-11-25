<?php
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

if (!check_bitrix_sessid()) {
    return;
}

?>
<form action="<?= $APPLICATION->GetCurPage() ?>">
    <p><?= Loc::getMessage('YOURCOMPANY_TESTMODULE_UNINSTALL_SUCCESS') ?></p>
    <input type="hidden" name="lang" value="<?= LANGUAGE_ID ?>">
    <input type="submit" name="" value="<?= Loc::getMessage('MOD_BACK') ?>">
</form>

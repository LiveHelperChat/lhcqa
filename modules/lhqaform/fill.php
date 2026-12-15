<?php

$chatId = isset($Params['user_parameters']['chat_id']) ? (int)$Params['user_parameters']['chat_id'] : 0;
$chat = $chatId > 0 ? erLhcoreClassModelChat::fetch($chatId) : false;

if ($chat instanceof erLhcoreClassModelChat && erLhcoreClassChat::hasAccessToRead($chat)) {

    $formId = \LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::getFormIdForChat($chat);

    if ($formId <= 0) {
        exit;
    }

    $tpl = erLhcoreClassTemplate::getInstance('lhqaform/fill.tpl.php');
    $tpl->set('chat', $chat);

    $qaOptions = erLhcoreClassModelChatConfig::fetch('lhcqa_options');
    $data = (array)$qaOptions->data;
    $tpl->set('form_id', $formId);
    $tpl->set('highlight_options', \LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::sanitizeHighlightOptions(isset($data['highlight_options']) ? $data['highlight_options'] : array()));

    echo $tpl->fetch();
}

exit;

?>
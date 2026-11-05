<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAnyForm()) : ?>
<td nowrap>
    <?php if ($info->qaChats > 0) : ?>
        <a href="<?php echo erLhcoreClassDesign::baseurl('form/collected')?>/<?php echo (int)$info->qaFormId?>/(chat_time)/1<?php echo isset($input) ? erLhcoreClassSearchHandler::getURLAppendFromInput($input,false,array('user_ids')) : ''?>/(user_ids)/<?php echo $info->userId?>"><?php echo (int)round($info->qaScore);?> %</a>
    <?php else : ?>
        n/a
    <?php endif;?>
</td>
<td nowrap>
    <?php if ($info->qaChats > 0) : ?>
        <a href="<?php echo erLhcoreClassDesign::baseurl('form/collected')?>/<?php echo (int)$info->qaFormId?>/(chat_time)/1<?php echo isset($input) ? erLhcoreClassSearchHandler::getURLAppendFromInput($input,false,array('user_ids')) : ''?>/(user_ids)/<?php echo $info->userId?>"><?php echo $info->qaChats;?></a>
    <?php else : ?>
        n/a
    <?php endif;?>
</td>
<?php endif; ?>
<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAggregateForms()) : ?>
    <?php $qaTotalChats = isset($info->qaTotalChats) ? (int)$info->qaTotalChats : 0; ?>
<td nowrap>
    <?php if ($qaTotalChats > 0) : ?>
        <?php echo (int)round(isset($info->qaTotalScore) ? $info->qaTotalScore : 0);?> %
    <?php else : ?>
        n/a
    <?php endif;?>
</td>
<td nowrap>
    <?php if ($qaTotalChats > 0) : ?>
        <?php echo $qaTotalChats;?>
    <?php else : ?>
        n/a
    <?php endif;?>
</td>
<?php endif; ?>
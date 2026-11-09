<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAnyForm()) : ?>
<?php
$qaChatSum = 0;
$qaChatCount = 0;
foreach ($agentStatistic as $agent) {
    $qaChatSum += $agent->qaSum ?? 0;
    $qaChatCount += $agent->qaChats ?? 0;
}
?>
<td>
    <span class="text-nowrap"><?php echo htmlspecialchars($qaChatCount > 0 ? round($qaChatSum / $qaChatCount, 2) : 0)?> % <span class="material-icons text-muted fs-6 align-middle" role="img" title="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across all evaluations'))?>" aria-label="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across all evaluations'))?>">assessment</span></span>
</td>
<td>
    <span class="text-nowrap"><?php echo htmlspecialchars($agentStatistic_avg['qaChats'])?> <span class="material-icons text-muted fs-6 align-middle" role="img" title="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across agents with non-zero values'))?>" aria-label="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across agents with non-zero values'))?>">person</span></span>
</td>
<?php endif; ?>
<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAggregateForms()) : ?>
<?php
$qaTotalSum = 0;
$qaTotalCount = 0;
foreach ($agentStatistic as $agent) {
    $qaTotalSum += $agent->qaTotalSum ?? 0;
    $qaTotalCount += $agent->qaTotalChats ?? 0;
}
?>
<td>
    <span class="text-nowrap"><?php echo htmlspecialchars($qaTotalCount > 0 ? round($qaTotalSum / $qaTotalCount, 2) : 0)?> % <span class="material-icons text-muted fs-6 align-middle" role="img" title="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across all evaluations'))?>" aria-label="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across all evaluations'))?>">assessment</span></span>
</td>
<td>
    <span class="text-nowrap"><?php echo htmlspecialchars(isset($agentStatistic_avg['qaTotalChats']) ? $agentStatistic_avg['qaTotalChats'] : 0)?> <span class="material-icons text-muted fs-6 align-middle" role="img" title="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across agents with non-zero values'))?>" aria-label="<?php echo htmlspecialchars(erTranslationClassLhTranslation::getInstance()->getTranslation('chat/statistic','Average across agents with non-zero values'))?>">person</span></span>
</td>
<?php endif; ?>
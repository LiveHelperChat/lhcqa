<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAnyForm()) : ?>
<td>
    <?php echo htmlspecialchars((int)round($agentStatistic_avg['qaScore']))?> %
</td>
<td>
    <?php echo htmlspecialchars($agentStatistic_avg['qaChats'])?>
</td>
<?php endif; ?>
<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAggregateForms()) : ?>
<td>
    <?php echo htmlspecialchars((int)round(isset($agentStatistic_avg['qaTotalScore']) ? $agentStatistic_avg['qaTotalScore'] : 0))?> %
</td>
<td>
    <?php echo htmlspecialchars(isset($agentStatistic_avg['qaTotalChats']) ? (int)round($agentStatistic_avg['qaTotalChats']) : 0)?>
</td>
<?php endif; ?>
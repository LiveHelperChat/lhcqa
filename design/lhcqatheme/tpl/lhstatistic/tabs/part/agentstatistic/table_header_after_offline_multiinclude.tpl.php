<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAnyForm()) : ?>
<th>QA (score)</th>
<th>QA (chats)</th>
<?php endif; ?>
<?php if (\LiveHelperChatExtension\lhcqa\providers\Statistic\Assessment::hasAggregateForms()) : ?>
<th>QA (total score)</th>
<th>QA (total evaluations)</th>
<?php endif; ?>
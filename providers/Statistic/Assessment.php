<?php

namespace LiveHelperChatExtension\lhcqa\providers\Statistic;

class Assessment
{
    private static $options = null;

    /**
     * Fetch and cache lhcqa_options data
     */
    public static function getOptions()
    {
        if (self::$options === null) {
            $qaOptions = \erLhcoreClassModelChatConfig::fetch('lhcqa_options');
            self::$options = (array)$qaOptions->data;
        }

        return self::$options;
    }

    /**
     * Reset cached options (useful after settings update)
     */
    public static function resetCache()
    {
        self::$options = null;
    }

    /**
     * Sanitize highlight options: keys must be identifiers, labels plain strings.
     * Input:  ['qa_spelling_remarks' => ['add' => '...', 'update' => '...', 'remove' => '...']]
     */
    public static function sanitizeHighlightOptions($options)
    {
        $clean = array();

        if (!is_array($options)) {
            return $clean;
        }

        foreach ($options as $key => $labels) {
            if (!is_string($key) || !preg_match('/^[A-Za-z0-9_]{1,100}$/', $key) || !is_array($labels)) {
                continue;
            }

            $item = array();
            foreach (array('add', 'update', 'remove') as $labelKey) {
                $item[$labelKey] = isset($labels[$labelKey]) && is_scalar($labels[$labelKey]) ? mb_substr((string)$labels[$labelKey], 0, 200) : '';
            }

            $clean[$key] = $item;
        }

        return $clean;
    }

    /**
     * Default QA survey (form_id)
     */
    public static function getDefaultFormId()
    {
        $options = self::getOptions();

        return isset($options['form_id']) ? (int)$options['form_id'] : 0;
    }

    /**
     * Sanitized per-department survey map: form_id => array(dep_id, ...)
     */
    public static function getSurveyMap()
    {
        $options = self::getOptions();

        $survey = array();

        if (isset($options['survey']) && is_array($options['survey'])) {
            foreach ($options['survey'] as $formId => $depIds) {

                $formId = (int)$formId;

                if ($formId <= 0 || !is_array($depIds)) {
                    continue;
                }

                $cleanDepIds = array();

                foreach ($depIds as $depId) {
                    $depId = (int)$depId;
                    if ($depId > 0 && !in_array($depId, $cleanDepIds, true)) {
                        $cleanDepIds[] = $depId;
                    }
                }

                if (!empty($cleanDepIds)) {
                    $survey[$formId] = $cleanDepIds;
                }
            }
        }

        return $survey;
    }

    /**
     * Resolve which QA survey should be used for a chat.
     * Department assignment wins, otherwise default form_id is used.
     */
    public static function getFormIdForChat($chat)
    {
        $depId = ($chat instanceof \erLhcoreClassModelChat && $chat->dep_id > 0) ? (int)$chat->dep_id : 0;

        if ($depId > 0) {
            foreach (self::getSurveyMap() as $formId => $depIds) {
                if (in_array($depId, $depIds, true)) {
                    return (int)$formId;
                }
            }
        }

        return self::getDefaultFormId();
    }

    /**
     * Is at least one QA survey configured (default or per-department)
     */
    public static function hasAnyForm()
    {
        return self::getDefaultFormId() > 0 || count(self::getSurveyMap()) > 0;
    }

    /**
     * All configured form ids (default + per-department surveys)
     */
    public static function getAllFormIds()
    {
        $formIds = array();

        if (self::getDefaultFormId() > 0) {
            $formIds[] = self::getDefaultFormId();
        }

        foreach (array_keys(self::getSurveyMap()) as $formId) {
            if (!in_array($formId, $formIds, true)) {
                $formIds[] = $formId;
            }
        }

        return $formIds;
    }

    /**
     * Agent evaluation forms selected for the combined QA column
     */
    public static function getAggregateFormIds()
    {
        $options = self::getOptions();

        $formIds = array();

        if (isset($options['aggregate_forms']) && is_array($options['aggregate_forms'])) {
            foreach ($options['aggregate_forms'] as $formId) {
                $formId = (int)$formId;
                if ($formId > 0 && !in_array($formId, $formIds, true)) {
                    $formIds[] = $formId;
                }
            }
        }

        return $formIds;
    }

    /**
     * Is combined QA column enabled
     */
    public static function hasAggregateForms()
    {
        return count(self::getAggregateFormIds()) > 0;
    }

    public static function statisticAggregate($params)
    {
        if (!self::hasAnyForm() && !self::hasAggregateForms()) {
            return;
        }

        $params['status_extension']['qa_list'] = [];
        $params['status_extension']['qa_total_list'] = [];

        $avgScore = array();

        if (self::hasAnyForm()) {

            $filterAggregate = $params['filter']['filter'];
            $filterAggregate['filterin']['`lh_chat`.`user_id`'] = array_keys($params['filter']['user_list']);
            $filterAggregate['filterin']['`lh_abstract_form_collected`.`form_id`'] = self::getAllFormIds();
            $filterAggregate['innerjoin']['lh_chat'] = array('`lh_abstract_form_collected`.`chat_id`','`lh_chat`.`id`');
            $filterAggregate['group'] = '`lh_chat`.`user_id`';

            $avgScore = \erLhAbstractModelFormCollected::getCount(
                $filterAggregate,                           // $params
                '',                                         // $operattion
                false,                                      // $field
                '`lh_chat`.`user_id`, MAX(`lh_abstract_form_collected`.`form_id`) as form_id, AVG(`lh_abstract_form_collected`.`attr_int_1`) as qa_score, SUM(`lh_abstract_form_collected`.`attr_int_1`) as qa_sum, COUNT(`lh_chat`.`id`) as qa_count',   // $rawSelect
                false,                                      // $fetchColumn
                true                                        // $fetchAll
            );

            // Transform $avgScore array into qa_list keyed by user_id
            // Input:  [['user_id' => 1, 'form_id' => 6, 'qa_score' => 74.0000, 'qa_count' => 1], ...]
            // Output: [1 => ['score' => 74.0000, 'chats' => 1, 'form_id' => 6], ...]
            foreach ($avgScore as $row) {
                $params['status_extension']['qa_list'][$row['user_id']] = [
                    'score' => round($row['qa_score'],2),
                    'chats' => $row['qa_count'],
                    'sum' => (float)$row['qa_sum'],
                    'form_id' => (int)$row['form_id']
                ];
            }
        }

        // Combined column: regular chat QA evaluations + selected agent evaluation forms
        if (self::hasAggregateForms()) {

            $totalList = array();

            foreach ($avgScore as $row) {
                $userId = (int)$row['user_id'];
                $totalList[$userId] = array(
                    'sum' => (float)$row['qa_sum'],
                    'count' => (int)$row['qa_count'],
                );
            }

            $filterEvaluation = array(
                'filterin' => array(
                    '`lh_abstract_form_collected`.`form_id`' => self::getAggregateFormIds(),
                    '`lh_abstract_form_collected`.`evaluated_user_id`' => array_keys($params['filter']['user_list']),
                ),
                'filtergt' => array('`lh_abstract_form_collected`.`evaluated_user_id`' => 0),
                'group' => '`lh_abstract_form_collected`.`evaluated_user_id`',
            );

            if (isset($params['filter']['filter']['filtergte']['time'])) {
                $filterEvaluation['filtergte']['`lh_abstract_form_collected`.`ctime`'] = (int)$params['filter']['filter']['filtergte']['time'];
            }

            if (isset($params['filter']['filter']['filterlte']['time'])) {
                $filterEvaluation['filterlte']['`lh_abstract_form_collected`.`ctime`'] = (int)$params['filter']['filter']['filterlte']['time'];
            }

            $evaluationRows = \erLhAbstractModelFormCollected::getCount(
                $filterEvaluation,
                '',
                false,
                '`lh_abstract_form_collected`.`evaluated_user_id` AS user_id, SUM(`lh_abstract_form_collected`.`attr_int_1`) AS qa_sum, COUNT(*) AS qa_count',
                false,
                true
            );

            foreach ($evaluationRows as $row) {
                $userId = (int)$row['user_id'];

                if (!isset($totalList[$userId])) {
                    $totalList[$userId] = array('sum' => 0, 'count' => 0);
                }

                $totalList[$userId]['sum'] += (float)$row['qa_sum'];
                $totalList[$userId]['count'] += (int)$row['qa_count'];
            }

            foreach ($totalList as $userId => $total) {
                $params['status_extension']['qa_total_list'][$userId] = array(
                    'score' => $total['count'] > 0 ? round($total['sum'] / $total['count'], 2) : 0,
                    'count' => $total['count'],
                    'sum' => $total['sum'],
                );
            }
        }
    }

    public static function statisticAggregateItem($params)
    {
        $params['item']['qaChats'] = $params['status_extension']['qa_list'][$params['item']['userId']]['chats'] ?? 0;
        $params['item']['qaScore'] = $params['status_extension']['qa_list'][$params['item']['userId']]['score'] ?? 0;
        $params['item']['qaSum'] = $params['status_extension']['qa_list'][$params['item']['userId']]['sum'] ?? 0;
        $params['item']['qaFormId'] = $params['status_extension']['qa_list'][$params['item']['userId']]['form_id'] ?? 0;
        $params['item']['qaTotalChats'] = $params['status_extension']['qa_total_list'][$params['item']['userId']]['count'] ?? 0;
        $params['item']['qaTotalScore'] = $params['status_extension']['qa_total_list'][$params['item']['userId']]['score'] ?? 0;
        $params['item']['qaTotalSum'] = $params['status_extension']['qa_total_list'][$params['item']['userId']]['sum'] ?? 0;
    }

    public static function statisticAggregateAvg($params)
    {
        $params['attr'][] = 'qaChats';
        $params['attr'][] = 'qaScore';
        $params['attr'][] = 'qaTotalChats';
        $params['attr'][] = 'qaTotalScore';
    }

    public static function statisticXLSColumn($params)
    {
        $params['last_column']++;
        $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['last_column'], 2, 'QA Chats');
        $params['last_column']++;
        $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['last_column'], 2, 'QA Score');

        if (self::hasAggregateForms()) {
            $params['last_column']++;
            $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['last_column'], 2, 'QA (total score)');
            $params['last_column']++;
            $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['last_column'], 2, 'QA (total evaluations)');
        }
    }

    public static function statisticXLSColumnValue($params)
    {
        $params['key']++;
        $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['key'], $params['i'], $params['item']->qaChats);
        $params['key']++;
        $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['key'], $params['i'], $params['item']->qaScore);

        if (self::hasAggregateForms()) {
            $params['key']++;
            $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['key'], $params['i'], $params['item']->qaTotalScore);
            $params['key']++;
            $params['xls']->getActiveSheet()->setCellValueByColumnAndRow($params['key'], $params['i'], $params['item']->qaTotalChats);
        }
    }

    public static function performanceColumns($params)
    {
        if ($params['scope'] !== 'op') {
            return;
        }

        $params['columns'][] = 'qaChats';
        $params['columns'][] = 'qaScore';
        if (isset($params['translations'])) {
            $params['translations']['qaChats'] = \erTranslationClassLhTranslation::getInstance()->getTranslation('chat/dashboardwidgets', 'QA Chats');
            $params['translations']['qaScore'] = \erTranslationClassLhTranslation::getInstance()->getTranslation('chat/dashboardwidgets', 'QA Score');
        }
    }

    public static function performanceAggregate($params)
    {
        if ($params['scope'] !== 'op' || !array_intersect(array('qaChats', 'qaScore'), $params['configuration']['columns'])) {
            return;
        }

        if (!self::hasAnyForm() || empty($params['filter']['filtergte']['time'])) {
            return;
        }

        $filter = array(
            'limit' => false,
            'filterin' => array('form_id' => self::getAllFormIds()),
            'filtergte' => array('`lh_chat`.`time`' => $params['filter']['filtergte']['time']),
            'innerjoin' => array('lh_chat' => array('`lh_abstract_form_collected`.`chat_id`', '`lh_chat`.`id`')),
            'group' => '`lh_chat`.`user_id`',
        );

        if (!empty($params['user_list'])) {
            $filter['filterin']['`lh_chat`.`user_id`'] = array_keys($params['user_list']);
        }

        $rows = \erLhAbstractModelFormCollected::getCount(
            $filter,
            '',
            false,
            '`lh_chat`.`user_id` AS user_id, COUNT(`lh_abstract_form_collected`.`id`) AS qa_count, AVG(`lh_abstract_form_collected`.`attr_int_1`) AS qa_score',
            false,
            true
        );

        $params['result']['qaChats'] = array();
        $params['result']['qaScore'] = array();
        foreach ($rows as $row) {
            $row['qa_score'] = round((float)$row['qa_score'], 2);
            $params['result']['qaChats'][] = array('user_id' => $row['user_id'], 'qaChats' => $row['qa_count']);
            $params['result']['qaScore'][] = array('user_id' => $row['user_id'], 'qaScore' => $row['qa_score'] . ' %');
        }
    }
}

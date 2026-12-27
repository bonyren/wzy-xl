<?php
// +----------------------------------------------------------------------
// | WZYCODING [ SIMPLE SOFTWARE IS THE BEST ]
// +----------------------------------------------------------------------
// | Copyright (c) 2018~2025 wzycoding All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( https://spdx.org/licenses/GPL-2.0.html )
// +----------------------------------------------------------------------
// | Author: wzycoding <wzycoding@qq.com>
// +----------------------------------------------------------------------
namespace app\mp\service;

use app\Defs;
use think\Db;
use think\Log;
use app\index\logic\Defs as IndexDefs;
use app\index\logic\Subject as SubjectLogic;
use app\mp\service\RequestContext;
use app\common\service\Redis as RedisService;

class Subjects extends Bases
{
    //获取测评列表
    public function getList($map=[], $page=1, $rows=DEFAULT_PAGE_ROWS, $paging=false)
    {
        $where = isset($map['where']) ? $map['where'] : [];
        $field = isset($map['field']) ? $map['field'] : '*';
        if ($search =& $map['search']) {
            if (!emptyInArray($search, 'type')) {
                $where['type'] = $search['type'];
            }
            /*
            if (!emptyInArray($search, 'category_id')) {
                $where[] = ['exp', Db::raw("FIND_IN_SET({$search['category_id']},category_id)")];
            }*/
            if(!emptyInArray($search, 'category_id')){
                $subjectIds = Db::table('subject_category_relate')->where(['category_id'=>$search['category_id']])->column('subject_id');
                if(empty($subjectIds)){
                    if(!$paging){
                        return [];
                    }else{
                        return ['total'=>0, 'rows'=>[]];
                    }
                }
                $where['id'] = ['in', $subjectIds];
            }
            if (!emptyInArray($search, 'name')) {
                $where['name'] = ['like', "%{$search['name']}%"];
            }
            if (!emptyInArray($search, 'label')) {
                $where['label'] = ['like', "%{$search['label']}%"];
            }
        }
        $where['delete_flag'] = 0;
        //发布，冻结
        $where['status'] = ['in', [IndexDefs::ENTITY_PUBLISH_STATUS]];
        $order = empty($map['order']) ? 'sort asc,id desc' : $map['order'];
        $records =  Db::table('subject')
            ->field($field)
            ->where($where)
            ->page($page, $rows)
            ->order($order)
            ->select();
        if (empty($paging)) {
            //不分页
            return $records;
        } else {
            //分页返回
            $total = Db::table('subject')->where($where)->count();
            return ['total'=>$total,'rows'=>$records];
        }
    }

    //获取单个测评信息
    public function getSubjectById($id){
        if (empty($id)) {
            return null;
        }
        return Db::table('subject')->where(['id'=>$id])->field(true)->find();
    }

    //收藏测评
    public function collect($uid, $subject_id, $type){
        //取消收藏
        if ($type == 0) {
            Db::table('subject_collect')->where(['customer_id' => $uid, 'subject_id' => $subject_id])->delete();
            return;
        }
        //添加收藏
        if (!$this->isCollected($uid, $subject_id)) {
            Db::table('subject_collect')->insert(['customer_id' => $uid, 'subject_id' => $subject_id]);
        }
    }

    //是否收藏
    public function isCollected($uid, $subject_id){
        return (bool)Db::table('subject_collect')->where(['customer_id' => $uid, 'subject_id' => $subject_id])->value('id');
    }

    //获取测评分类
    public function getCategories(){
        return Db::table('categories')
            ->order('id asc')->column('id,name,status,img_url');
    }

    //获取未完成测评
    public function getUnFinishTest($uid, $subject_id, $cb_order_id=0, $survey_order_id=0){
        $where = ['customer_id'=>$uid,
            'subject_id'=>$subject_id,
            'pay_status'=>Defs::PAY_SUCCESS,
            //'finished'=>0,//未完成
            'cb_order_id'=>$cb_order_id,
            'survey_order_id'=>$survey_order_id
        ];
        $order =  Db::table('subject_order')->where($where)->order('order_time desc')->find();
        if($order && !$order['finished']){
            return $order;
        }else{
            return null;
        }
    }

    //获取订单信息
    public function getOrderByNo($order_no, $order_type='H5')
    {
        if (empty($order_no)) {
            return null;
        }
        $table = Defs::DB_TABLE_DEFS[$order_type]['order'];
        $row = Db::table($table)->where(['order_no'=>$order_no])->field(true)->find();
        if ($row && !empty($row['result'])) {
            $result = json_decode($row['result'], true);
            if($result && isset($result['reportList'])) {
                $row['report_list'] = $result['reportList'];
            }else{
                Log::error("failed to decode result for subject order: {$order_no}");
                $row['report_list'] = [];
            }
        }else if($row){
            $row['report_list'] = [];
        }
        return $row;
    }
    public function getOrderById($id)
    {
        if (empty($id)) {
            return null;
        }
        $row = Db::table('subject_order')->where(['id'=>$id])->field(true)->find();
        if ($row && !empty($row['result'])) {
            $result = json_decode($row['result'], true);
            if($result && isset($result['reportList'])) {
                $row['report_list'] = $result['reportList'];
            }else{
                Log::error("failed to decode result for subject id: {$id}");
                $row['report_list'] = [];
            }
        }
        return $row;
    }
	//生成测评订单
    public function generateOrder($uid,
                                  $subject_id,
                                  $channel=Defs::CHANNEL_WX,
                                  $cb_order_id=0,
                                  $survey_order_id=0){
        if (empty($uid) || empty($subject_id)) {
            exception('参数错误');
        }
        $subject = $this->getSubjectById($subject_id);
        if (empty($subject)) {
            exception('测评不存在');
        }
        if(empty($subject['custom_test']) && $subject['items'] == 0){
            exception('测评量表包含的题目为空');
        }
        $orderAmount = $subject['current_price'];
        if($survey_order_id){
            $survey = Db::table('survey_order')->alias('O')->join('survey S', 'O.survey_id=S.id')
                ->where('O.id', $survey_order_id)->field('S.*')->find();
            if(empty($survey)) {
                exception('普查测试订单不存在');
            }
            if(intval($survey['cfg_free'])){
                //免费
                $orderAmount = 0;
            }
        }
        $order = [];
        $order['order_no'] = generateSequenceNo($uid, Defs::SUBJECT_ORDER_NO_SEQ_NUM_KEY, 'S');
        $order['customer_id'] = $uid;
        $order['subject_id'] = $subject_id;
        $order['channel_id'] = intval($channel);
        $order['cb_order_id'] = intval($cb_order_id);
        $order['survey_order_id'] = intval($survey_order_id);
        $order['total_items'] = $subject['items'];
        //items必须从null重置为''
        $order['items'] = '';
        //微信公众号
        $order['order_amount'] = $orderAmount;
        $order['pay_status'] = $order['order_amount'] > 0 ? Defs::PAY_WAIT : Defs::PAY_SUCCESS;
        //测试项目版本号
        $order['item_version'] = $subject['item_version'];
        //测前调查
        $order['question_form'] = $subject['question_form'];
        $res = Db::table('subject_order')->insert($order);
        if (empty($res)) {
            exception('数据库新增订单异常');
        }
        //更新测评、用户数据
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants_show');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('total_amount', $order['order_amount']);

        Db::table('customer')->where(['id'=>$uid])->setInc('total_test_quantity');
        Db::table('customer')->where(['id'=>$uid])->setInc('total_test_amount', $order['order_amount']);
        Db::table('customer')->where(['id'=>$uid])->setField('latest_test_time', Db::raw('now()'));
        
        return $order;
    }
    //重新生成测评订单，由于测评项目的版本变更
    public function regenerateOrder($order_no){
        $order = $this->getOrderByNo($order_no);
        if(!$order){
            exception("无法找到该订单");
        }
        $subject_id = $order['subject_id'];
        $subject = $this->getSubjectById($subject_id);
        if (empty($subject)) {
            exception('测评不存在');
        }
        $order = [];
        $order['total_items'] = $subject['items'];
        $order['test_items'] = 0;
        $order['curr_item'] = 0;
        $order['items'] = '';
        $order['result'] = null;
        $order['finished'] = 0;
        $order['question_form'] = $subject['question_form'];
        $order['question_answer'] = '';
        $order['item_version'] = $subject['item_version'];
        Db::table('subject_order')->where('order_no', $order_no)->update($order);
    }
    //刷新测评订单编号
    public function refreshOrderNo($customerId, $orderNo){
        $infos = Db::table('subject_order')->where(['customer_id'=>$customerId, 'order_no'=>$orderNo])->find();
        if(!$infos){
            return false;
        }
        $orderNoNew = generateSequenceNo($customerId, Defs::SUBJECT_ORDER_NO_SEQ_NUM_KEY, 'S');
        Db::table('subject_order')->where(['customer_id'=>$customerId, 'order_no'=>$orderNo])->setField('order_no', $orderNoNew);
        return $orderNoNew;
    }
    public function refreshOrderNoById($customerId, $id){
        $infos = Db::table('subject_order')->where(['id'=>$id])->find();
        if(!$infos){
            return false;
        }
        $orderNoNew = generateSequenceNo($customerId, Defs::SUBJECT_ORDER_NO_SEQ_NUM_KEY, 'S');
        Db::table('subject_order')->where(['id'=>$id])->setField('order_no', $orderNoNew);
        return $orderNoNew;
    }

    //测评订单支付成功
    public function paySuccessOrder($order_no)
    {
        $order = $this->getOrderByNo($order_no);
        if (empty($order)) {
            exception('订单不存在：'.$order_no);
        }
        //更新订单状态
        Db::table('subject_order')->where(['order_no'=>$order_no])->update([
            'notify_time' => date('Y-m-d H:i:s'),
            'pay_status' => Defs::PAY_SUCCESS,
        ]);
    }

    public function getSubjectItems($subject_id){
        $rows = Db::table('subject_item')
            ->where(['subject_id'=>$subject_id])
            ->field(true)
            ->order('sort asc, id asc')
            ->select();
        if (empty($rows)) {
            return [];
        }
        $items = [];
        foreach ($rows as $k=>$v) {
            //自动生成prev_id, next_id
            $prevId = 0;
            if($k>0){
                $prevId = $rows[$k - 1]['id'];
            }
            $nextId = 0;
            if($k<(count($rows)-1)){
                $nextId = $rows[$k + 1]['id'];
            }
            $v['prev_id'] = intval($prevId);
            $v['next_id'] = intval($nextId);
            $v['item'] = nl2br($v['item']);

            $i = 1;
            while($i<=12){
                if(!empty($v['option_'.$i])){
                    $v['option_'.$i] = nl2br($v['option_'.$i]);
                }
                $i++;
            }
            $items[$v['id']] = $v;
        }
        return $items;
    }
    public function getSubjectItem($item_id){
        $row = Db::table('subject_item')
            ->where(['id'=>$item_id])
            ->field(true)
            ->find();
        if($row){
            //set prev_id, next_id value
            $itemIds = Db::table('subject_item')->where(['subject_id'=>$row['subject_id']])
                ->order('sort asc, id asc')
                ->column('id');
            $row['prev_id'] = 0;
            $row['next_id'] = 0;
            $targetKey = array_search($item_id, $itemIds);
            if($targetKey !== false){
                if($targetKey > 0){
                    $row['prev_id'] = $itemIds[$targetKey-1];
                }
                if($targetKey < (count($itemIds) -1)){
                    $row['next_id'] = $itemIds[$targetKey+1];
                }
            }
        }
        return $row;
    }

    /**
     * @param $order_no
     * @param $item_id
     * @param $item_option 单选:$item_option为option id, 多选:$item_option为数组(可以为空数组), 填写: $item_option为文本(可以为空文本)
     * @return array
     * @throws \think\Exception
     */
    public function answerItem($order_no, $item_id, $item_type, $item_option, $order_type='H5', $uid=0){
        if (empty($order_no) || empty($item_id) || empty($item_type)) {
            exception('缺少参数');
        }
        //订单
        $order = $this->getOrderByNo($order_no, $order_type);
        if (empty($order)) {
            exception('评测订单不存在：'.$order_no);
        }
        if ($uid && isset($order['customer_id']) && $order['customer_id'] != $uid) {
            exception('无权操作该测评订单');
        }
        if ($order['finished']) {
            exception('测评已完成');
        }
        //量表
        $subject = $this->getSubjectById($order['subject_id']);
        if(empty($subject)){
            exception('评测量表不存在：'.$order_no);
        }
        if($order['item_version'] != $subject['item_version']){
            //测评项目版本发生了变更，需要重新测评
            exception("测评项目版本发生了变更，需要重新测评", -1);//特殊异常，特殊处理
        }
        /*提升性能，精确查找*/
        /*
        $subjectItems = $this->getSubjectItems($order['subject_id']);
        if(empty($subjectItems)){
            exception('量表项目不存在');
        }
        if(!isset($subjectItems[$item_id])){
            exception('量表题目不存在');
        }
        //当前item
        $item = $subjectItems[$item_id];
        if (empty($item)) {
            exception('评测题目不存在：'.$item_id);
        }*/
        //当前测评项
        $item = $this->getSubjectItem($item_id);
        if (empty($item)) {
            exception('评测题目不存在：'.$item_id);
        }
        //更新
        $update = [];
        $update['curr_item'] = $item_id;
        $answer = [];

        if ($order['test_items'] == '0') {
            $update['test_items'] = 1;
        } else {
            //解析已有的答案
            $itemExists = explode(',', $order['items']);
            foreach ($itemExists as $itemExist) {
                $itemIdExist = explode('&', $itemExist)[0];
                if($itemIdExist == $item_id){
                    //忽略之后的已存项目，对“上一题”非常重要
                    break;
                }
                $answer[$itemIdExist] = $itemExist;
            }
            //已测试的题目数量
            $update['test_items'] = count($answer) + 1;
        }
        if($item_type == Defs::QUESTION_TEXT){
            //', &'是特殊字符, 必须将其替换
            $item_option = htmlspecialchars_decode($item_option);
            $item_option = str_replace(',', ';', $item_option);
            $item_option = str_replace('&', ' ', $item_option);
            $item_option = htmlspecialchars($item_option);
        }else if($item_type == Defs::QUESTION_CHECKBOX){
            //确保$item_option must be array
            if(empty($item_option)) $item_option = [];
            //多选, 用-隔开
            $item_option = join('-', $item_option);
        }
        $answer[$item_id] = $item_id . '&' . $item_type . '&' . $item_option;
        $update['items'] = join(',', $answer);

        if (empty($item['next_id'])) {
            //测评结束
            $update['finished'] = 1;
            $update['finish_time'] = date('Y-m-d H:i:s');
            $result = SubjectLogic::I()->generateTestResult($order['subject_id'], $this->parseOrderItems($update['items']));
            $update['warning_level'] = Defs::MEASURE_WARNING_UNKOWN_LEVEL;
            array_walk($result, function($item) use (&$update){
                //取最大值作为订单的预警级别
                if(!isset($item['warning_level'])){
                    return;
                }
                if($item['warning_level'] > $update['warning_level']){
                    $update['warning_level'] = $item['warning_level'];
                }
            });
            //测评结果
            $update['result'] = json_encode(['reportList'=>$result], JSON_UNESCAPED_UNICODE);
            if (!empty($order['cb_order_id'])) {
                //组合量表
                $this->updateCombinationOrderStatus($order['cb_order_id'], $order['subject_id']);
            }
            if (!empty($order['survey_order_id'])) {
                //普查
                $this->updateSurveyOrderStatus($order['survey_order_id'], $order['subject_id']);
            }
        }
        $orderTable = Defs::DB_TABLE_DEFS[$order_type]['order'];
        //更新
        Db::table($orderTable)->where(['order_no'=>$order_no])->update($update);
        //附加夹带数据
        $order['test_allow_view_report'] = $subject['test_allow_view_report'];
        return array_merge($order,$update);
    }
    public function answerCustomItem($order_no, $custom_data, $order_type='H5', $uid=0){
        //订单
        $order = $this->getOrderByNo($order_no, $order_type);
        if (empty($order)) {
            exception('评测订单不存在：'.$order_no);
        }
        if ($uid && isset($order['customer_id']) && $order['customer_id'] != $uid) {
            exception('无权操作该测评订单');
        }
        if ($order['finished']) {
            exception('测评已完成');
        }
        //量表
        $subject = $this->getSubjectById($order['subject_id']);
        if(empty($subject)){
            exception('评测量表不存在：'.$order_no);
        }
        if($order['item_version'] != $subject['item_version']){
            //测评项目版本发生了变更，需要重新测评
            exception("测评项目版本发生了变更，需要重新测评", -1);//特殊异常，特殊处理
        }
        if(empty($subject['custom_answer'])){
            exception('无法找到定制化测评答题');
        }
        if(!SubjectLogic::I()->checkReportAlgo($subject)){
            exception('个性化测评资料缺失：'.$order_no);
        }
        list($class, $method) = explode(':', $subject['custom_answer']);
        try{
            $nextData = call_user_func([new $class(), $method], $order_no, $order_type, $custom_data);
        }catch(\Exception $e){
            exception("定制回答异常，msg: " . $e->getMessage());
        }
        if(empty($nextData)){
            //测评结束
            $update = [];
            $update['finished'] = 1;
            $update['finish_time'] = date('Y-m-d H:i:s');
            if (!empty($order['cb_order_id'])) {
                //组合量表
                $this->updateCombinationOrderStatus($order['cb_order_id'], $order['subject_id']);
            }
            if (!empty($order['survey_order_id'])) {
                //普查
                $this->updateSurveyOrderStatus($order['survey_order_id'], $order['subject_id']);
            }
            $orderTable = Defs::DB_TABLE_DEFS[$order_type]['order'];
            //更新
            Db::table($orderTable)->where(['order_no'=>$order_no])->update($update);
        }
        //刷新订单
        $order = $this->getOrderByNo($order_no, $order_type);
        //附加夹带数据
        $order['test_allow_view_report'] = $subject['test_allow_view_report'];
        return [$order, $nextData];
    }
    public function getSubjectStandards($subject_id){
        $rows = Db::table('subject_standard')->where(['subject_id'=>$subject_id])
            ->field(true)
            ->order('sort asc, id asc')
            ->select();
        return $rows;
    }

    public function getStandardLatitude($subject_id){
        $rows = Db::table('subject_standard_latitude')->where(['subject_id'=>$subject_id])
            ->field(true)
            ->order('id asc')
            ->select();
        if (empty($rows)) {
            $rows = [];
        }
        return $rows;
    }

    public function parseOrderItems($items){
        $items = explode(',',$items);
        if (empty($items)) {
            return [];
        }
        $parsed = [];
        foreach ($items as $k=>$v) {
            $sections = explode('&', $v);
            if(count($sections) != 3){
                continue;
            }
            if (empty($sections[0]) || empty($sections[1]) || empty($sections[2])) {
                //会忽略掉空文本
                continue;
            }
            //判断
            $itemId = $sections[0];
            $itemType = $sections[1];
            $optionValue = $sections[2];

            //没有忽略掉“填写文本”也没有关系，generateTestResult会将其过滤掉
            if($itemType == Defs::QUESTION_CHECKBOX){
                //多选, 数组
                if(empty($optionValue)){
                    //允许不选择
                    $parsed[$itemId] = ['type'=>$itemType, 'value'=>[]];
                }else{
                    $parsed[$itemId] = ['type'=>$itemType, 'value'=>explode('-', $optionValue)];
                }
            }else{
                $parsed[$itemId] = ['type'=>$itemType, 'value'=>$optionValue];//单选, 或者填写
            }
        }
        return $parsed;
    }

    public function cleanSubject($subject_id) {
        Db::table('subject')->where(['id'=>$subject_id])->delete();
        Db::table('subject_item')->where(['subject_id'=>$subject_id])->delete();
        Db::table('subject_item_standard')->where(['subject_id'=>$subject_id])->delete();
        Db::table('subject_standard')->where(['subject_id'=>$subject_id])->delete();
        Db::table('subject_standard_latitude')->where(['subject_id'=>$subject_id])->delete();
    }

    public function getCombinationOrderInfo($order_id){
        $row = Db::table('combination_order')->where('id',$order_id)->find();
        if (empty($row)) {
           return false;
        }
        $row['data'] = json_decode($row['data'], true);
        $row['next_test_id'] = 0;
        if ($row['finished'] == 0) {
            //没完成
            foreach ($row['data'] as $sid=>$finished) {
                if (empty($finished)) {
                    //下一个量表
                    $row['next_test_id'] = $sid;
                    break;
                }
            }
        }
        return $row;
    }
    public function getSurveyOrderInfo($order_id){
        $row = Db::table('survey_order')->where('id',$order_id)->find();
        if (empty($row)) {
           return false;
        }
        $row['data'] = json_decode($row['data'], true);
        $row['next_test_id'] = 0;
        if ($row['finished'] == 0) {
            //没完成
            foreach ($row['data'] as $sid=>$finished) {
                if (empty($finished)) {
                    //下一个量表
                    $row['next_test_id'] = $sid;
                    break;
                }
            }
        }
        return $row;
    }

    public function updateCombinationOrderStatus($order_id, $subject_id){
        $row = $this->getCombinationOrderInfo($order_id);
        if (empty($row)) {
            return false;
        }
        //更新为完成
        $row['data'][$subject_id] = 1;
        $ing = array_filter($row['data'],function($finished){
            return $finished == 0;
        });
        if (empty($ing)) {
            //全部完成
            $row['finished'] = 1;
        }
        Db::table('combination_order')->where('id', $order_id)->update([
            'data' => json_encode($row['data']),
            'finished' => $row['finished'],
        ]);
        return true;
    }
    public function updateSurveyOrderStatus($order_id, $subject_id){
        $row = $this->getSurveyOrderInfo($order_id);
        if (empty($row)) {
            return false;
        }
        //更新为完成
        $row['data'][$subject_id] = 1;
        $ing = array_filter($row['data'],function($finished){
            return $finished == 0;
        });
        if (empty($ing)) {
            //全部完成
            $row['finished'] = 1;
        }
        Db::table('survey_order')->where('id', $order_id)->update([
            'data' => json_encode($row['data']),
            'finished' => $row['finished'],
        ]);
        return true;
    }

}
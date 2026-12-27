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

namespace app\index\logic;
use think\Log;
use think\Db;
use app\index\logic\Subject as SubjectLogic;
use app\index\logic\SurveyOrganization as SurveyOrganizationLogic;

class SubjectOrder extends Base
{
    public function loadOrders(
        $search = [],
        $page=1, 
        $rows=DEFAULT_PAGE_ROWS, 
        $sort='', 
        $order='',
        $customer_id=0,
        $subject_id=0,
        $combination_id=0, 
        $survey_id=0, 
        $survey_organization_id=0){
        $where = [];
        //订单号
        if (isset($search['order_no']) && $search['order_no']) {
            $where['O.order_no'] = $search['order_no'];
        }
        //量表
        if($subject_id){
            $where['O.subject_id'] = $subject_id;
        }else{
            if (isset($search['subject_id']) && $search['subject_id']) {
                $where['O.subject_id'] = $search['subject_id'];
            }
        }
        //来源
        if (isset($search['channel_id']) && $search['channel_id']) {
            $where['O.channel_id'] = $search['channel_id'];
        }
        //预警
        if(isset($search['warning_level']) && $search['warning_level'] !== ''){
            $where['O.warning_level'] = $search['warning_level'];
        }
        //用户
        if($customer_id){
            $where['O.customer_id'] = $customer_id;
        }else{
            //用户昵称
            if (isset($search['nickname']) && $search['nickname']) {
                $customerIds = Db::table('customer')->where('nickname','like',"%{$search['nickname']}%")->column('id');
                if (empty($customerIds)) {
                    return json([]);
                }
                $where['O.customer_id'] = ['in', $customerIds];
            }
            //用户姓名
            if (isset($search['real_name']) && $search['real_name']) {
                $customerIds = Db::table('customer')->where('real_name','like',"%{$search['real_name']}%")->column('id');
                if (empty($customerIds)) {
                    return json([]);
                }
                $where['O.customer_id'] = ['in', $customerIds];
            }
        }
        //订单状态
        if(isset($search['status']) && $search['status'] !== ''){
            $where['O.finished'] = $search['status'];
        }
        //支付状态
        if(isset($search['pay_status']) && $search['pay_status']){
            $where['O.pay_status'] = $search['pay_status'];
        }
        //组合测试
        if($combination_id){
            $orderIds = Db::table('combination_order')->where('combination_id', $combination_id)->column('id');
            if(!$orderIds){
                return json([]);
            }
            $where['O.cb_order_id'] = ['in', $orderIds];
        }
        //普查测试
        if($survey_id && empty($survey_organization_id)){
            $orderIds = Db::table('survey_order')->where('survey_id', $survey_id)->column('id');
            if(!$orderIds){
                return json([]);
            }
            $where['O.survey_order_id'] = ['in', $orderIds];
        }else if($survey_id && $survey_organization_id){
            $orderIds = Db::table('survey_order')->where(['survey_id'=>$survey_id, 'survey_organization_id'=>$survey_organization_id])->column('id');
            if(!$orderIds){
                return json([]);
            }
            $where['O.survey_order_id'] = ['in', $orderIds];
        }

                    //排序
        $order = '';
        if($combination_id){
            //组合测试订单
            if($order) $order .= ',';
            $order .= 'O.cb_order_id desc';
        }
        if($survey_id){
            //普查测试订单
            if($order) $order .= ',';
            $order .= 'O.survey_order_id desc';
        }
        if($order) $order .= ',';
        $order .= 'O.order_time desc';

        //total
        $total = Db::table('subject_order')->alias('O')->where($where)->count();
        if (empty($total)) {
            return json([]);
        }
        //records
        $items =  Db::table('subject_order')->alias('O')
            ->join('subject S', 'O.subject_id=S.id', 'LEFT')
            ->join('customer C', 'O.customer_id=C.id', 'LEFT')
            ->join('combination_order CO', 'O.cb_order_id=CO.id', 'LEFT')
            ->join('survey_order SO', 'O.survey_order_id=SO.id', 'LEFT')
            ->where($where)
            ->field('O.order_no, O.customer_id, O.subject_id, O.order_amount, O.order_time, O.finish_time, 
                O.test_items, O.total_items, O.finished, O.pay_status, O.channel_id, O.warning_level,
                O.cb_order_id, O.survey_order_id,
                S.name as subject_name, 
                C.nickname, C.real_name, C.company,
                CO.combination_id,
                CO.finished as combination_order_finished,
                SO.survey_id,
                SO.finished as survey_order_finished, SO.personal_data as survey_personal_data')
            ->page($page, $rows)
            ->order($order)
            ->select();
        //组合
        $combinations = Db::table('subject_combination')->column('name', 'id');
        if(empty($combinations)) $combinations = [];
        //普查
        $surveies = Db::table('survey')->column('name', 'id');
        if(empty($surveies)) $surveies = [];

        foreach ($items as $k=>$v) {
            $items[$k]['category_name'] = SubjectLogic::I()->getCategoryNameStr($v['subject_id']);
            //评估时间/耗时(分钟)
            if($v['finish_time']){
                $items[$k]['time_cost'] = $v['order_time'] . ' / <strong>' . round((strtotime($v['finish_time']) -strtotime($v['order_time']))/60, 2) . '</strong>';
            }else{
                $items[$k]['time_cost'] = $v['order_time'] . ' / <strong>未完成</strong>';
            }
            if($survey_id){
                if(empty($v['survey_personal_data'])){
                    $items[$k]['survey_personal_data'] = $items[$k]['nickname'];
                }else{
                    $personalData = json_decode($items[$k]['survey_personal_data'], true);
                    if(isset($personalData['sex'])){
                        $personalData['sex'] = $personalData['sex'] == 1?'男':'女';
                    }
                    if(isset($personalData['organization'])){
                        $personalData['organization'] = SurveyOrganizationLogic::I()->loadFullText($personalData['organization'], '');
                    }
                    $items[$k]['survey_personal_data'] = implode('<br/>', array_values($personalData));
                }
            }
            //belongs_to
            $items[$k]['belongs_to'] = '';
            if($items[$k]['combination_id']){
                //组合
                $items[$k]['belongs_to'] = $combinations[$items[$k]['combination_id']]??'';
            }else if($items[$k]['survey_id']){
                //普查
                $items[$k]['belongs_to'] = $surveies[$items[$k]['survey_id']]??'';
            }
            //完成度
            $items[$k]['completion'] = '';
            if($v['total_items']){
                //类似'0 岁～6岁儿童发育行为评估量表'完全定制测评, total_items=0
                $items[$k]['completion'] = floor($v['test_items']/$v['total_items']*100) . '%';
            }
        }
        return ['total'=>$total,'rows'=>$items];
    }
}
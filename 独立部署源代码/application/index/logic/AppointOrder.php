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
use app\index\model\Setting;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\Defs;
use app\index\logic\Defs as IndexDefs;
use app\index\service\EventLogs as EventLogsService;
use app\index\model\AppointOrder as AppointOrderModel;
use EasyWeChat\Factory;
use app\index\service\RequestContext;
use app\index\service\OperationLogs as OperationLogsService;

class AppointOrder extends Base
{
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){
        if($sort == 'order_time'){
            //订单时间
            $order = 'O.order_time ' . $order;
        }else if($sort == 'appoint_time_full') {
            //预约时间
            $order = "O.appoint_date " . $order . ", O.appoint_time " . $order;
        }else{
            $order = 'O.order_time desc';
        }
        $conditions = [];
        //订单号
        if(!emptyInArray($search, 'order_no')){
            $conditions['O.order_no'] = $search['order_no'];
        }
        //用户昵称
        if(!emptyInArray($search, 'nickname')){
            $conditions['C.nickname'] = ['like', '%'.$search['nickname'].'%'];
        }
        //专家姓名
        if(!emptyInArray($search, 'real_name')){
            $conditions['E.real_name'] = ['like', '%'.$search['real_name'].'%'];
        }
        //专家ID
        if(!emptyInArray($search, 'expert_id')){
            $conditions['O.expert_id'] = $search['expert_id'];
        }
        //客户ID
        if(!emptyInArray($search, 'customer_id')){
            $conditions['O.customer_id'] = $search['customer_id'];
        }
        //用户姓名
        if(!emptyInArray($search, 'linkman')){
            $conditions['O.linkman'] = ['like', '%'.$search['linkman'].'%'];
        }
        //用户电话
        if(!emptyInArray($search, 'cellphone')){
            $conditions['O.cellphone'] = ['like', '%'.$search['cellphone'].'%'];
        }
        //订单状态
        if(isset($search['status']) && $search['status']){
            $conditions['O.status'] = $search['status'];
        }
        //支付状态
        if(isset($search['pay_status']) && $search['pay_status']){
            $conditions['O.pay_status'] = $search['pay_status'];
        }
        $totalCount = Db::table('expert_order')
            ->alias('O')
            ->join('expert E', 'O.expert_id=E.id')
            ->join('customer C', 'O.customer_id=C.id')
            ->where($conditions)->count();
        $records = Db::table('expert_order')->alias('O')
            ->join('expert E', 'O.expert_id=E.id')
            ->join('customer C', 'O.customer_id=C.id')
            ->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field("O.*, E.real_name as expert_real_name, E.cellphone as expert_cellphone, C.nickname, concat(O.appoint_date, ' ', O.appoint_time, '(', O.appoint_duration, ')') as appoint_date_time")
            ->select();
        //进一步处理
        foreach($records as &$record){
            $showTime = convertAppointTimesToShow($record['appoint_time']);
            $record['appoint_time_full'] = $record['appoint_date'] . ' ' . $showTime . '(' . $record['appoint_duration'] . '分钟)';
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    public function getInfos($orderNo){
        $infos = Db::table('expert_order')->where('order_no', $orderNo)->field(true)->find();
        if(!$infos){
            return null;
        }
        $showTime = convertAppointTimesToShow($infos['appoint_time']);
        $infos['appoint_time_full'] = $infos['appoint_date'] . ' ' . $showTime . '(' . $infos['appoint_duration'] . '分钟)';
        return $infos;
    }
    public function getOrderInfos($customerId, $orderNo){
        $infos = Db::table('expert_order')->where(['customer_id'=>$customerId, 'order_no'=>$orderNo])->field(true)->find();
        if(!$infos){
            return null;
        }
        $showTime = convertAppointTimesToShow($infos['appoint_time']);
        $infos['appoint_time_full'] = $infos['appoint_date'] . ' ' . $showTime . '(' . $infos['appoint_duration'] . '分钟)';
        return $infos;
    }
    public function getOrderInfosById($id){
        $infos = Db::table('expert_order')->where(['id'=>$id])->field(true)->find();
        if(!$infos){
            return null;
        }
        $showTime = convertAppointTimesToShow($infos['appoint_time']);
        $infos['appoint_time_full'] = $infos['appoint_date'] . ' ' . $showTime . '(' . $infos['appoint_duration'] . '分钟)';
        return $infos;
    }
    public function refreshOrderNo($customerId, $orderNo){
        $infos = Db::table('expert_order')->where(['customer_id'=>$customerId, 'order_no'=>$orderNo])->field(true)->find();
        if(!$infos){
            return false;
        }
        $orderNoNew = generateSequenceNo($customerId, Defs::APPOINT_ORDER_NO_SEQ_NUM_KEY, 'E');
        Db::table('expert_order')->where(['customer_id'=>$customerId, 'order_no'=>$orderNo])->setField('order_no', $orderNoNew);
        return $orderNoNew;
    }
    public function refreshOrderNoById($customerId, $id){
        $infos = Db::table('expert_order')->where(['id'=>$id, 'customer_id'=>$customerId])->field(true)->find();
        if(!$infos){
            return false;
        }
        $orderNoNew = generateSequenceNo($customerId, Defs::APPOINT_ORDER_NO_SEQ_NUM_KEY, 'E');
        Db::table('expert_order')->where(['id'=>$id, 'customer_id'=>$customerId])->setField('order_no', $orderNoNew);
        return $orderNoNew;
    }
    public function getLinkmen($customerId){
        $records = Db::table('expert_order')->distinct(true)
            ->where(['customer_id'=>$customerId])
            ->field('linkman, cellphone')
            ->order('order_time desc')
            ->select();
        return $records;
    }    
    /**
     * 订单完成
     *
     * @param  mixed $orderNo
     * @return void
     */
    public function finish($orderNo){
        Db::table('expert_order')->where('order_no', $orderNo)->update([
            'finish_time'=>Db::raw('now()'),
            'status'=>IndexDefs::ORDER_FINISH_STATUS
        ]);
        //操作日志
        $id = Db::table('expert_order')->where('order_no', $orderNo)->value('id');
        if(empty($id)) $id = 0;
        OperationLogsService::I()->orderLog('预约订单完成', '订单号: ' . $orderNo, OperationLogsService::OPT_UPDATE_TYPE, $id);
        return true;
    }    
    /**
     * 订单取消
     *
     * @param  mixed $orderNo
     * @return void
     */
    public function cancel($orderNo){
        Db::table('expert_order')->where('order_no', $orderNo)->update([
            'status'=>IndexDefs::ORDER_CANCELLED_STATUS
        ]);
        //操作日志
        $id = Db::table('expert_order')->where('order_no', $orderNo)->value('id');
        if(empty($id)) $id = 0;
        OperationLogsService::I()->orderLog('预约订单取消', '订单号: ' . $orderNo, OperationLogsService::OPT_UPDATE_TYPE, $id);
        return true;
    }    
    /**
     * 订单退款
     *
     * @param  mixed $orderNo
     * @return void
     */
    public function refund($orderNo){
        exception("功能禁用");
        //功能禁用
        $order = Db::table('expert_order')->where('order_no', $orderNo)->field(true)->find();
        if(empty($order)){
            exception('无法找到该订单');
        }
        //一次性全部退完
        $orderAmount = $order['order_amount'];
        //更新微信配置
        wxPaySetting();
        //调用微信退款请求需要双向证书
        $app = Factory::payment(config('wx.payment'));
        // 参数分别为：微信订单号、商户退款单号、订单金额、退款金额、其他参数
        $refundOrderNo = generateSequenceNo($order['customer_id'], Defs::APPOINT_ORDER_REFUND_NO_SEQ_NUM_KEY, 'ER');
        $result = $app->refund->byOutTradeNumber($orderNo,
            $refundOrderNo,
            $orderAmount*100,
            $orderAmount*100);
        if(empty($result)){
            logEvent("咨询预约订单{$orderNo}退款失败", EventLogsService::eSeverityWarning);
            exception('退款失败: ' . var_export($result, true));
        }
        Log::notice("预约退款成功: " . var_export($result, true));
        Db::table('expert_order')->where('order_no', $orderNo)->update([
            'refund_order_no'=>$refundOrderNo,
            'refund_amount'=>$orderAmount,
            'refund_time'=>date('Y-m-d H:i:s'),
            'pay_status'=>Defs::PAY_REFUND
        ]);
        //操作日志
        $id = $order['id'];
        if(empty($id)) $id = 0;
        OperationLogsService::I()->orderLog('预约订单退款', '订单号: ' . $orderNo, OperationLogsService::OPT_UPDATE_TYPE, $id);
        return true;
    }
    public function changeTime($orderNo, $appointDate, $appointTime){
        Db::table('expert_order')->where('order_no', $orderNo)->update([
            'appoint_date'=>$appointDate,
            'appoint_time'=>$appointTime
        ]);
        //操作日志
        $id = Db::table('expert_order')->where('order_no', $orderNo)->value('id');
        if(empty($id)) $id = 0;
        OperationLogsService::I()->orderLog('预约订单更改时间', "订单号: {$orderNo} 更新后 {$appointDate} {$appointTime}", OperationLogsService::OPT_UPDATE_TYPE, $id);
        return true;
    }
    /******************************************************************************************************************/
    public function generateOrder($customerId, 
        $expertId, 
        $orderAmount, 
        $appointDate, 
        $appointTime, 
        $appointDuration, 
        $appointMode,
        $payStatus){
        $existOrder = Db::table('expert_order')->where(['customer_id'=>$customerId, 'expert_id'=>$expertId,'appoint_date'=>$appointDate,'appoint_time'=>$appointTime])->find();
        if($existOrder) {
            $orderNo = $existOrder['order_no'];
            Db::table('expert_order')->where(['order_no'=>$orderNo])->update([
                'order_amount' => $orderAmount,
                'order_time' => date('Y-m-d H:i:s'),
                'appoint_duration' => $appointDuration,
                'appoint_mode' => $appointMode
            ]);
        }else {
            $orderNo = generateSequenceNo($customerId, Defs::APPOINT_ORDER_NO_SEQ_NUM_KEY, 'E');
            Db::table('expert_order')->insert([
                'order_no' => $orderNo,
                'customer_id' => $customerId,
                'expert_id' => $expertId,
                'order_amount' => $orderAmount,
                'order_time' => date('Y-m-d H:i:s'),
                'appoint_date' => $appointDate,
                'appoint_time' => $appointTime,
                'appoint_duration' => $appointDuration,
                'appoint_mode' => $appointMode,
                'status' => IndexDefs::ORDER_PENDING_STATUS,
                'pay_status' => $payStatus
            ]);
        }
        return $orderNo;
    }
    /******************************************************************************************************************/
    public function getOrders($customerId, $status=0){
        $conditions = ['EO.customer_id'=>$customerId];
        if($status){
            $conditions['EO.status'] = $status;
        }
        $records = Db::table('expert_order')->alias('EO')
            ->join('expert E', 'EO.expert_id=E.id')
            ->where($conditions)
            ->field("EO.*, E.real_name as expert_name, E.workimg_url, E.cellphone as expert_cellphone, concat(EO.appoint_date, ' ', EO.appoint_time, '(', EO.appoint_duration, ')') as appoint_date_time")
            ->order("EO.order_time desc")
            ->select();
        foreach($records as &$record){
            $record['status_text'] = IndexDefs::$orderStatusDefs[$record['status']];
        }
        return $records;
    }
    public function cancelOrder($customerId, $id){
        Db::table('expert_order')->where(['id'=>$id, 'customer_id'=>$customerId])->update([
            'status'=>IndexDefs::ORDER_CANCELLED_STATUS
        ]);
        return true;
    }
}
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
use EasyWeChat\Factory;
use app\index\logic\Defs as IndexDefs;
use app\index\logic\Subject as SubjectLogic;
use app\mp\service\RequestContext;
use app\common\service\Redis as RedisService;
use app\mp\controller\Wx;
use app\index\logic\Expert as ExpertLogic;
use app\index\logic\Sms as SmsLogic;
use app\index\logic\AppointOrder as AppointOrderLogic;
use app\index\service\EventLogs as EventLogsService;

class Expert extends Bases
{
    public function loadExperts($categoryId, $name, $page, $rows){
        $conditions = ['E.delete_flag'=>0, 'E.status'=>IndexDefs::ENTITY_PUBLISH_STATUS];
        if($name){
            $conditions['E.real_name'] = ['like', '%' . $name . '%'];
        }
        if($categoryId){
            $conditions['ECR.category_id'] = $categoryId;
            $total = Db::table('expert')->alias('E')
                ->join('expert_category_relate ECR', 'E.id=ECR.expert_id')
                ->where($conditions)
                ->count();
            $records = Db::table('expert')->alias('E')
                ->join('expert_category_relate ECR', 'E.id=ECR.expert_id')
                ->where($conditions)
                ->page($page, $rows)
                ->field('id, workimg_url, real_name, expert_quality, appoint_fee, consult_quantity')
                ->select();
        }else {
            $total = Db::table('expert')->alias('E')
                ->where($conditions)
                ->count();
            $records = Db::table('expert')->alias('E')
                ->where($conditions)
                ->page($page, $rows)
                ->field(true)
                ->select();
        }
        foreach($records as &$record){
            //咨询对象
            $targetNames =  Db::table('expert_target_relate')->alias('ETR')
                ->join('expert_target ET', 'ETR.target_id=ET.id')
                ->where(['ETR.expert_id'=>$record['id']])
                ->column('ET.target');
            $record['target_names'] = $targetNames;
            //擅长领域
            $fieldNames =  Db::table('expert_field_relate')->alias('EFR')
                ->join('expert_field_item EFI', 'EFR.field_item_id=EFI.id')
                ->where(['EFR.expert_id'=>$record['id']])
                ->column('EFI.field_item');
            $record['field_names'] = $fieldNames;
            $record['expert_quality'] = nl2br($record['expert_quality']);
            $record['workimg_url'] = generateThumbnailUrl($record['workimg_url'], 300);
        }
        $totalReturn = ($page-1)*$rows + count($records);
        return [
            'rows'=>$records,
            'page_end'=>($totalReturn>=$total)
        ];
    }
    public function getExpert($expertId){
        $record = Db::table('expert')->where(['id'=>$expertId, 'delete_flag'=>0])->field(true)->find();
        if(!$record){
            wexception("专家不存在");
        }
        if($record['status'] == IndexDefs::ENTITY_DRAFT_STATUS){
            wexception("专家未发布");
        }
        if($record['status'] == IndexDefs::ENTITY_END_STATUS){
            wexception("专家已中止");
        }
        //转换擅长领域
        $record['field_items_all'] = Db::table('expert_field_relate')->alias('EFR')
            ->join('expert_field_item EFI', 'EFI.id=EFR.field_item_id')
            ->where(['EFR.expert_id'=>$expertId])
            ->column('EFI.field_item');
        $record['field_items'] = array_slice($record['field_items_all'], 0);
        //咨询对象
        $record['targets_all'] = Db::table('expert_target_relate')->alias('ETR')
            ->join('expert_target ET', 'ETR.target_id=ET.id')
            ->where(['ETR.expert_id'=>$expertId])
            ->column('ET.target');
        $record['targets'] = array_slice($record['targets_all'], 0 , 3);
        //从业年限
        if($record['first_job_time']){
            $years = date_diff(date_create(date('Y-m-d')), date_create($record['first_job_time']))->days/365;
            $record['job_years'] = floor($years);
        }else{
            $record['job_years'] = '';
        }
        return $record;
    }
    public function getAvailableAppointTime($expertId){
        $weekDayList = [];
        $nowDay = date('Y-m-d');
        $appoint_order_ahead_of_days = systemSetting('appoint_order_ahead_of_days');
        $appoint_order_allow_days = systemSetting('appoint_order_allow_days');
        //2天后可预约，给专家足够的调配时间
        $nowDay = date('Y-m-d', strtotime($nowDay . " +{$appoint_order_ahead_of_days} days"));
        $i=0;
        while($i < $appoint_order_allow_days){
            //判断是否可预约
            $weekDay = date('w', strtotime($nowDay));

            $appointTimes = Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay])->order('appoint_time asc')->column('appoint_time');
            $appointTimes45 = [];
            $appointTimes15 = [];
            foreach($appointTimes as $appointTime){
                //45分钟，09:00-09:15,09:15-09:30,09:30-09:45
                //15分钟，09:45-10:00
                $intervals = explode(',', $appointTime);
                if(count($intervals) == 1){
                    //15分钟
                    $appointTimes15[] = $appointTime;
                }else if(count($intervals) == 3){
                    //45分钟
                    $appointTimes45[] = $appointTime;
                }
            }
            //不可预约的时间
            $appointedTimes45 = Db::table('expert_order')
                ->where(['expert_id'=>$expertId, 'appoint_date'=>$nowDay, 'appoint_duration'=>45, 'status'=>['neq', IndexDefs::ORDER_CANCELLED_STATUS]])
                ->order('appoint_time asc')
                ->column('appoint_time');
            $appointedTimes15 = Db::table('expert_order')
                ->where(['expert_id'=>$expertId, 'appoint_date'=>$nowDay, 'appoint_duration'=>15, 'status'=>['neq', IndexDefs::ORDER_CANCELLED_STATUS]])
                ->order('appoint_time asc')
                ->column('appoint_time');

            $available45AppointTimes = array_values(array_diff($appointTimes45, $appointedTimes45));
            $available15AppointTimes = array_values(array_diff($appointTimes15, $appointedTimes15));
            $available = ($available45AppointTimes||$available15AppointTimes)?true:false;
            if($available){
                //该天有时间可预约
                $weekDayList[] = [
                    'weekDay'=>$weekDay,
                    'available'=>$available,
                    'date'=>$nowDay,
                    'label'=>sprintf('%s | %s', getWeekdayText($weekDay), date('m-d', strtotime($nowDay))),
                    'available45AppointTimes'=>$available45AppointTimes,
                    'available15AppointTimes'=>$available15AppointTimes
                ];
            }
            $nowDay = date('Y-m-d', strtotime($nowDay . ' +1 day'));
            $i++;
        }
        return $weekDayList;
    }
    public function submitAppointOrder($uid, $postData){
        $expertId = $postData['expertId']??0;
        $appointDate = $postData['appointDate']??'';
        $appointDuration = $postData['appointDuration']??'';
        $appointTime = $postData['appointTime']??'';
        $appointMode = $postData['appointMode']??'';
        if(empty($expertId) || empty($appointDate) || empty($appointDuration) || empty($appointTime) || empty($appointMode)){
            wexception('数据不完整');
        }
        //预约方式/时长白名单校验，防止写入非预期值或用异常时长绕过金额分支
        if(!array_key_exists($appointMode, IndexDefs::$appointModeDefs)){
            wexception('无效的预约方式');
        }
        if(!in_array(intval($appointDuration), [15, 45], true)){
            wexception('无效的预约时长');
        }
        $realName = $postData['realName']??'';
        $cellphone = $postData['cellphone']??'';
        $smsCode = $postData['sms']??'';
        $remark = $postData['remark']??'';
        //新建联系人，则校验短信验证码
        if (!SmsLogic::I()->verifyCaptcha($cellphone, $smsCode, 'APPOINT')) {
            //验证码错误
            Log::notice('sms captcha code wrong: ' . $smsCode);
            wexception('短信验证码错误');
        }
        //专家
        $expertInfos = ExpertLogic::I()->getInfos($expertId);
        if(!$expertInfos){
            wexception('无法找到该专家');
        }
        //时段冲突校验：与前端 getAvailableAppointTime 可用时段计算保持一致，
        //同专家/同日期/同时长/同时段且未取消的他人订单视为已占用，防止重复预约（含绕过前端直接提交）
        $conflict = Db::table('expert_order')
            ->where([
                'expert_id' => $expertId,
                'appoint_date' => $appointDate,
                'appoint_duration' => $appointDuration,
                'appoint_time' => $appointTime,
                'status' => ['neq', IndexDefs::ORDER_CANCELLED_STATUS]
            ])
            ->where('customer_id', '<>', $uid)
            ->find();
        if(!empty($conflict)){
            wexception('该时段已被预约，请选择其他时间');
        }
        //创建订单
        $orderAmount = $appointDuration==15?$expertInfos['appoint_review_fee']:$expertInfos['appoint_fee'];
        $payStatus = systemSetting('appoint_order_pay_model') == '线下支付'?Defs::PAY_OFFLINE:Defs::PAY_WAIT;
        $orderNo = AppointOrderLogic::I()->generateOrder(
            $uid,
            $expertId,
            $orderAmount,
            $appointDate,
            $appointTime,
            $appointDuration,
            $appointMode,
            $payStatus
        );
        //更新专家数据
        Db::table('expert')->where(['id'=>$expertId])->update([
            'latest_appoint_time'=>Db::raw('now()'),
            'total_appoint_quantity'=>Db::raw('total_appoint_quantity+1'),
            'total_appoint_amount'=>Db::raw('total_appoint_amount+'.$orderAmount)
        ]);
        //更新客户数据
        Db::table('customer')->where(['id'=>$uid])->update([
            'latest_appoint_time'=>Db::raw('now()'),
            'total_appoint_quantity'=>Db::raw('total_appoint_quantity+1'),
            'total_appoint_amount'=>Db::raw('total_appoint_amount+'.$orderAmount)
        ]);
        //短信通知专家
        $appointTimeSms = convertAppointTimesToShow($appointTime);
        if(systemSetting('send_appoint_order_to_expert') == 'yes'){
            $smsResult = SmsLogic::I()->sendAppoitOrderToExpert($expertInfos['cellphone'], date('m月d日', strtotime($appointDate)) . ' ' . $appointTimeSms);
            if(!$smsResult){
                logEvent("发送预约通知短信到专家{$expertInfos['cellphone']}失败", EventLogsService::eSeverityError);
                Log::error("failed to send sms to expert {$expertInfos['cellphone']}");
            }
        }
        //短信通知客服
        $supportTels = explode(',', systemSetting('send_appoint_order_to_support_tels'));
        foreach($supportTels as $supportTel){
            if(!validateMobile($supportTel)){
                Log::notice("the customer support tel {$supportTel} is not valid, skip");
                continue;
            }
            $smsResult = SmsLogic::I()->sendAppoitOrderToSupport($supportTel, date('m月d日', strtotime($appointDate)) . ' ' . $appointTimeSms);
            if(!$smsResult){
                logEvent("发送预约通知短信到客服{$supportTel}失败", EventLogsService::eSeverityError);
                Log::error("failed to send sms to support {$supportTel}");
            }
        }
        //更新联系人，电话
        Db::table('expert_order')->where(['order_no'=>$orderNo])->update([
            'linkman'=>$realName,
            'cellphone'=>$cellphone,
            'remark'=>$remark
        ]);
        return $orderNo;
    }
    public function appointPay($uid, $orderNo){
        $data = ['orderNo'=>$orderNo];
        $data['url'] = url('mp/Expert/appointSuccess',['orderNo'=>$orderNo]);
        $orderInfos = AppointOrderLogic::I()->getOrderInfos($uid, $orderNo);
        if(!$orderInfos){
            wexception('订单不存在');
        }
        $orderAmount = floatval($orderInfos['order_amount']);
        if (systemSetting('appoint_order_pay_model') == '线下支付' || !$orderAmount) {
            //线下支付, 或者订单金额为0，直接更改为"线下支付", "已支付"
            $payStatus = systemSetting('appoint_order_pay_model') == '线下支付'?Defs::PAY_OFFLINE:Defs::PAY_SUCCESS;
            Db::table('expert_order')->where(['order_no' => $orderInfos['order_no']])
                ->setField('pay_status', $payStatus);
            //状态->"已预约"
            Db::table('expert_order')->where(['order_no' => $orderInfos['order_no']])
                ->setField('status', IndexDefs::ORDER_APPOINTED_STATUS);
            //短信通知客户
            if(systemSetting('send_appoint_order_to_customer') == 'yes'){
                $appointTimeSms = convertAppointTimesToShow($orderInfos['appoint_time']);
                $smsResult = SmsLogic::I()->sendAppoitOrderToCustomer($orderInfos['cellphone'], 
                    date('m月d日', strtotime($orderInfos['appoint_date'])) . ' ' . $appointTimeSms,
                    systemSetting('appoint_order_office_address'));
                if(!$smsResult){
                    logEvent("发送预约通知短信到客户{$orderInfos['cellphone']}失败", EventLogsService::eSeverityError);
                    Log::error("failed to send sms to customer {$orderInfos['cellphone']}");
                }
            }
            $data['need_pay'] = false;
        } else {
            if($uid == 1){
                wexception("当前环境不支持支付操作");
            }
            $data['need_pay'] = true;
            //更新支付配置
            wxPaySetting();
            if(empty(config('wx.official_account')['app_id']) || empty(config('wx.payment')['mch_id'])){
                wexception("请配置微信公众号和微信支付参数");
            }
            $app = Factory::payment(array_merge(config('wx.payment'), ['app_id'=>config('wx.official_account')['app_id']]));
            $res = $app->order->unify([
                'body' => '预约费用',
                'out_trade_no' => $orderInfos['order_no'],
                'total_fee' => $orderInfos['order_amount'] * 100, //分为单位，整数
                'notify_url' => url('mp/Wx/paidExpertOrder','',false,true), //微信异步通知地址，不能携带参数
                'trade_type' => 'JSAPI', //H5支付
                'openid' => $uid,
            ]);
            Log::notice("{$orderNo} wechat pay return " .  var_export($res, true));
            if(empty($res)){
                Log::error("{$orderNo} 微信下单失败：返回空");
                wexception('微信下单失败：返回空');
            }
            if(!is_array($res)){
                Log::error("{$orderNo} 微信下单失败：返回 " . $res);
                wexception('微信下单失败：返回' . $res);
            }
            if ($res['return_code'] == 'FAIL') {
                logEvent("咨询预约订单{$orderNo}支付失败, {$res['return_msg']}", EventLogsService::eSeverityWarning);
                wexception('微信下单失败：' . $res['return_msg']);
            }
            if ($res['result_code'] == 'FAIL') {
                logEvent("咨询预约订单{$orderNo}支付失败, {$res['err_code_des']}", EventLogsService::eSeverityWarning);
                Log::error("{$orderNo} 微信下单失败：返回 " . var_export($res, true));
                wexception('微信下单失败：' . $res['err_code_des']);
            }
            if(!isset($res['prepay_id'])){
                Log::error("{$orderNo} 微信下单失败：无prepay_id, 返回 " . var_export($res, true));
                wexception('微信下单失败：无法找到prepay_id');
            }
            //prepay_id:预支付交易会话标识。用于后续接口调用中使用，该值有效期为2小时
            Db::table('expert_order')->where(['order_no'=>$orderInfos['order_no']])->setField('prepay_id',$res['prepay_id']);
            $data['config'] = $app->jssdk->bridgeConfig($res['prepay_id'],false); // 返回数组
        }
        return $data;
    }
}
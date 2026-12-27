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

namespace app\mp\logic;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\index\logic\Defs as IndexDefs;
use app\mp\service\Subjects;
use app\Defs;
use app\index\logic\Subject as SubjectLogic;
use EasyWeChat\Factory;
use app\mp\service\Users;
use app\index\logic\Expert as ExpertLogic;
use app\index\logic\AppointOrder as AppointOrderLogic;
use app\index\service\EventLogs as EventLogsService;
use app\index\logic\Sms as SmsLogic;

class Wx extends Base
{
    public function webOauth($code, $referer_url){
        //更新微信配置
        wxPaySetting();
        //登录成功
        try {
            $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
            $user = $app->oauth->userFromCode($code);
            $userInfo = $user->toArray();//获取 OAuth 授权结果用户信息
            Log::notice('Wx oauth return user: ' . var_export($userInfo, true));
            if(empty($userInfo['is_snapshotuser'])){
                //不是snapshot页的虚拟用户
                $wxUser = Users::I()->saveUserFromWx($userInfo['raw']);
            }else{
                $wxUser = Users::I()->saveUserFromWx($userInfo['raw']);
            }
            //设置session
            Users::I()->setLoginSession($wxUser);
        }catch (\Exception $e){
            Log::error("webOauth failed to create/update user, error:" . $e->getMessage());
            wexception("微信用户授权失败, msg: " . $e->getMessage());
        }
        /*新微信用户量表扫码和授权回调cookie中的PHPSESSID会不同，session保存referer_url无效*/
		//$refererUrl = Session::pull('referer_url');
        $refererUrl = htmlspecialchars_decode($referer_url);
		if($refererUrl){
            Log::notice("webOauth success to pull referer_url {$refererUrl}");
			return $refererUrl;
		}else{
            Log::error("webOauth failed to pull referer_url");
			return 'mp/Index/index';
		}
    }
    public function events(){
        //更新微信配置
        wxPaySetting();
        $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
        $app->server->push(function ($message) {
            $msg = 'success';
            Log::notice('Wx events: ' . var_export($message, true));
            switch ($message['MsgType']) {
                case 'event':
                    if ($message['Event'] == 'subscribe' || $message['Event'] == 'SCAN') {
                        if ($message['EventKey'] && $message['Ticket']) { //扫二维码
                            $arr = explode('_', str_replace('qrscene_','',$message['EventKey']));
                            switch ($arr[0]) {
                                case 'test': //扫量表二维码,test_id_subjectId
                                    $msg = $this->replySubjectLink($arr[2]);
                                    break;
                                case 'expert': //专家二维码,expert_id_expertId
                                    $msg = $this->replyExpertLink($arr[2]);
                                    break;
                                case 'combination': //组合测试, combination_id_combinationId
                                    $msg = $this->replyCombinationLink($arr[2]);
                                    break;
                                case 'AioBindReport': //扫一体机评估报告二维码,AioBindReport_orderNo
                                    $msg = $this->replyReportLink($arr[1], $message['FromUserName']);
                                    break;
                            }

                        }
                    } else if ($message['Event'] == 'CLICK') {
                        $event_key = $message['EventKey'];
                        $reply = Db::table('wx_menus')->where(['key'=>$event_key])->value('msg');
                        if ($reply) {
                            $msg = $reply;
                        }
                    }
                    break;
                default:
                    ;
            }
            return $msg;
        });
        $response = $app->server->serve();
        $response->send();
    }
    //回复测评链接
    protected function replySubjectLink($subject_id){
        $subject = Subjects::I()->getSubjectById($subject_id);
        if (empty($subject)) {
            return 'success';
        }
        $items = [
            new \EasyWeChat\Kernel\Messages\NewsItem([
                'title'       => $subject['name'],
                'description' => '点击开始测评',
                'url'         => url('mp/Subject/detail',['id'=>$subject_id],false,true),
                'image'       => generateUploadFullUrl($subject['image_url']),
            ]),
        ];
        return new \EasyWeChat\Kernel\Messages\News($items);
    }
    //组合测试
    protected function replyCombinationLink($id){
        $row = Db::table('subject_combination')->where(['id'=>$id])->find();
        if (empty($row)) {
            return 'success';
        }
        $items = [
            new \EasyWeChat\Kernel\Messages\NewsItem([
                'title'       => $row['name'],
                'description' => '点击开始测评',
                'url'         => url('mp/Subject/combination_test',['combination_id'=>$id],false,true),
                'image'       => generateUploadFullUrl($row['banner']),
            ]),
        ];
        return new \EasyWeChat\Kernel\Messages\News($items);
    }
    //回复专家名片
    protected function replyExpertLink($expert_id){
        $expert = ExpertLogic::I()->getInfos($expert_id);
        if (empty($expert)) {
            return 'success';
        }
        $items = [
            new \EasyWeChat\Kernel\Messages\NewsItem([
                'title'       => $expert['real_name'],
                'description' => '点击查看专家',
                'url'         => url('mp/Expert/detail',['expertId'=>$expert_id],false,true),
                'image'       => generateUploadFullUrl($expert['workimg_url']),
            ]),
        ];
        return new \EasyWeChat\Kernel\Messages\News($items);
    }
    //回复报表链接
    protected function replyReportLink($order_no, $open_id)
    {
        $order = Subjects::I()->getOrderByNo($order_no);
        if (empty($order)) {
            return 'success';
        }
        $subject = Subjects::I()->getSubjectById($order['subject_id']);
        $items = [
            new \EasyWeChat\Kernel\Messages\NewsItem([
                'title'       => $subject['name'],
                'description' => '点击查看测试报告',
                'url'         => url('mp/Subject/report',['order_no'=>$order_no,'bind_openid'=>$open_id],false,true),
                'image'       => generateUploadFullUrl($subject['image_url']),
            ]),
        ];
        return new \EasyWeChat\Kernel\Messages\News($items);
    }
    //评估订单支付成功后异步通知
    public function paidSubjectOrder()
    {
        //更新支付配置
        wxPaySetting();
        $app = Factory::payment(config('wx.payment'));
        $response = $app->handlePaidNotify(function ($msg, $fail){
            file_put_contents(LOG_PATH.'wx_pay.log',var_export($msg,true),FILE_APPEND);
            // return_code 表示通信状态，不代表支付状态
            if ($msg['return_code'] == 'FAIL') {
                return $fail('通信失败，请稍后再通知我');
            }

            $order = Subjects::I()->getOrderByNo($msg['out_trade_no']);
            if (empty($order) || $order['pay_status'] == Defs::PAY_SUCCESS) {
                return true;
            }
            $save = [];
            $save['notify_time'] = date('Y-m-d H:i:s');
            // 用户是否支付成功
            if ($msg['result_code'] == 'SUCCESS') {
                $save['pay_status'] = Defs::PAY_SUCCESS;
                $save['pay_time'] = date('Y-m-d H:i:s', strtotime($msg['time_end']));
            } else {
                // 用户支付失败
                $save['pay_status'] = Defs::PAY_FAIL;
            }
            Db::table('subject_order')->where(['order_no'=>$order['order_no']])->update($save);
            //transactions
            $this->saveTransaction(1, $msg);
            return true;
        });
        $response->send();
    }
    //预约订单支付成功后异步通知
    /*
     * Array
    (
        [appid] => wx24cbf5a879d1b1a3
        [bank_type] => OTHERS
        [cash_fee] => 2
        [fee_type] => CNY
        [is_subscribe] => Y
        [mch_id] => 1598729631
        [nonce_str] => 6187db12453ff
        [openid] => oDGSvwYFe1xKwzq6VKlSQnKT_EKE
        [out_trade_no] => YY202100000002
        [result_code] => SUCCESS
        [return_code] => SUCCESS
        [sign] => 05C169314DAADFA89E2068FB5F6FA299
        [time_end] => 20211107215641
        [total_fee] => 2
        [trade_type] => JSAPI
        [transaction_id] => 4200001176202111071151494428
    )
     */
    public function paidExpertOrder(){
        //更新支付配置
        wxPaySetting();
        $app = Factory::payment(config('wx.payment'));
        $response = $app->handlePaidNotify(function ($msg, $fail){
            file_put_contents(LOG_PATH.'wx_pay.log', var_export($msg,true),FILE_APPEND);
            // return_code 表示通信状态，不代表支付状态
            if ($msg['return_code'] == 'FAIL') {
                return $fail('通信失败，请稍后再通知我');
            }

            $order = AppointOrderLogic::I()->getInfos($msg['out_trade_no']);
            if (empty($order) || $order['pay_status'] == Defs::PAY_SUCCESS) {
                return true;
            }
            $save = [];
            $save['notify_time'] = date('Y-m-d H:i:s');
            // 用户是否支付成功
            if ($msg['result_code'] == 'SUCCESS') {
                $save['pay_status'] = Defs::PAY_SUCCESS;
                $save['pay_time'] = date('Y-m-d H:i:s', strtotime($msg['time_end']));
            } else {
                // 用户支付失败
                $save['pay_status'] = Defs::PAY_FAIL;
            }
            if($order['status'] == IndexDefs::ORDER_PENDING_STATUS) {
                //待支付-》已预约, 避免用户不查看支付成功界面，导致的订单状态没有变更
                $save['status'] = IndexDefs::ORDER_APPOINTED_STATUS;
            }
            Db::table('expert_order')->where(['order_no'=>$order['order_no']])->update($save);
            if($order['status'] == IndexDefs::ORDER_PENDING_STATUS) {
                //短信通知客户
                if(systemSetting('send_appoint_order_to_customer') == 'yes'){
                    $appointTimeSms = convertAppointTimesToShow($order['appoint_time']);
                    $smsResult = SmsLogic::I()->sendAppoitOrderToCustomer($order['cellphone'], 
                        date('m月d日', strtotime($order['appoint_date'])) . ' ' . $appointTimeSms,
                        systemSetting('appoint_order_office_address'));
                    if(!$smsResult){
                        logEvent("发送预约通知短信到客户{$order['cellphone']}失败", EventLogsService::eSeverityError);
                        Log::error("failed to send sms to customer {$order['cellphone']}");
                    }
                }
            }
            //transactions
            $this->saveTransaction(2, $msg);
            return true;
        });
        $response->send();
    }
    protected function saveTransaction($fee_type, $msg){
        $row = Db::table('transactions')->where(['order_no'=>$msg['out_trade_no'], 'fee_type'=>$fee_type])
            ->field('id')
            ->find();
        if($row){
            Db::table('transactions')->where(['order_no'=>$msg['out_trade_no'], 'fee_type'=>$fee_type])
                ->update([
                    'total_fee'=>$msg['total_fee'],
                    'channel'=>$msg['mch_id'] == 1,
                    'payload'=>json_encode($msg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_SLASHES)
                ]);
        }else{
            Db::table('transactions')->insert([
                'order_no'=>$msg['out_trade_no'],
                'fee_type'=>$fee_type,
                'total_fee'=>$msg['total_fee'],
                'channel'=>$msg['mch_id'] == 1,
                'payload'=>json_encode($msg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_SLASHES)
            ]);
        }
    }
}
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
use app\index\logic\Defs as IndexDefs;
use think\Config;

/**
 * Sms
 */
class Sms extends Base{
    /**
     * sendCaptcha
     *发送验证码, throw exception
     * @param  mixed $tel
     * @param  mixed $len
     * @param  mixed $id
     * @return void
     */
    public function sendCaptcha($tel, $len=6, $id=''){
        if(!validateMobile($tel)){
            exception("手机号码无效");
        }
        $now = time();
        $sessionTimestamp = Session::get('CAPTCHA_TIMESTAMP_' . $id);
        if($sessionTimestamp && $now >= $sessionTimestamp && ($now-$sessionTimestamp) < 30){
            //禁止高频发送，最短间隔30秒
            exception("发送过于频繁，请稍候再试");
        }
        //generate code
        if(Config::get('app_debug')){
            $code = '111111';
        }else{
            $chars = [0,1,2,3,4,5,6,7,8,9];
            $i = 0;
            $code = '';
            while($i<$len){
                $code .= $chars[rand(0, $len-1)];
                $i++;
            }
            $TemplateParam = json_encode(['number'=>$code], JSON_UNESCAPED_UNICODE);
            //$TemplateCode = 'SMS_91955085';
            $TemplateCode = systemSetting('ALIYUN_SMS_CAPTCHA_TEMPLATE');
            if(empty($TemplateCode)){
                exception("短信模板未配置");
            }
            $result = $this->send($TemplateCode, $TemplateParam, $tel);
            if(!$result){
                exception("短信发送调用失败");
            }
        }
        Session::set('CAPTCHA_TIMESTAMP_' . $id, time());
        Session::set('CAPTCHA_MOBILE_' . $id, $tel);
        Session::set('CAPTCHA_' . $id, $code);
        return true;
    }    
    /**
     * verifyCaptcha
     * 校验验证码
     * @param  mixed $mobile
     * @param  mixed $code
     * @param  mixed $id
     * @return bool
     */
    public function verifyCaptcha($mobile, $code, $id=''){
        $sessionCode = Session::get('CAPTCHA_' . $id);
        $sessionMobile = Session::get('CAPTCHA_MOBILE_' . $id);
        $sessionTimestamp = Session::get('CAPTCHA_TIMESTAMP_' . $id);
        if(empty($sessionCode) || empty($sessionMobile) || empty($sessionTimestamp)){
            return false;
        }
        $now = time();
        if(($now >= $sessionTimestamp) && ($now-$sessionTimestamp) > 120){
            //过期
            Session::delete('CAPTCHA_' . $id);
            Session::delete('CAPTCHA_MOBILE_' . $id);
            Session::delete('CAPTCHA_TIMESTAMP_' . $id);
            return false;
        }
        if($sessionCode == $code && $sessionMobile == $mobile){
            Session::delete('CAPTCHA_' . $id);
            Session::delete('CAPTCHA_MOBILE_' . $id);
            Session::delete('CAPTCHA_TIMESTAMP_' . $id);
            return true;
        }
        return false;
    }
    /*********************预约订单通知给专家**************************/
    public function sendAppoitOrderToExpert($tel, $time){
        if(!validateMobile($tel)){
            return false;
        }
        $TemplateParam = json_encode(['time'=>$time], JSON_UNESCAPED_UNICODE);
        //$TemplateCode = 'SMS_161592455';
        $TemplateCode = systemSetting('ALIYUN_SMS_APPOINT_TO_EXPERT_TEMPLATE');
        if(empty($TemplateCode)){
            return false;
        }
        Log::notice('send appoint order sms to expert: ' . $tel);
        $result = $this->send($TemplateCode, $TemplateParam, $tel);
        if(!$result){
            return false;
        }
        return true;
    }
    /*********************预约订单通知给客服**************************/
    public function sendAppoitOrderToSupport($tel, $time){
        if(!validateMobile($tel)){
            return false;
        }
        $TemplateParam = json_encode(['time'=>$time], JSON_UNESCAPED_UNICODE);
        //$TemplateCode = 'SMS_161592455';
        $TemplateCode = systemSetting('ALIYUN_SMS_APPOINT_TO_SUPPORT_TEMPLATE');
        if(empty($TemplateCode)){
            return false;
        }
        Log::notice('send appoint order sms to support: ' . $tel);
        $result = $this->send($TemplateCode, $TemplateParam, $tel);
        if(!$result){
            return false;
        }
        return true;
    }
    /*********************预约订单通知给客户**************************/
    public function sendAppoitOrderToCustomer($tel, $time, $addr){
        if(!validateMobile($tel)){
            return false;
        }
        $TemplateParam = json_encode(['time'=>$time, 'address'=>$addr], JSON_UNESCAPED_UNICODE);
        //$TemplateCode = 'SMS_161591265';
        $TemplateCode = systemSetting('ALIYUN_SMS_APPOINT_TO_CUSTOMER_TEMPLATE');
        if(empty($TemplateCode)){
            return false;
        }
        Log::notice('send appoint order sms to customer: ' . $tel);
        $result = $this->send($TemplateCode, $TemplateParam, $tel);
        if(!$result){
            return false;
        }
        return true;
    }

    private function send($TemplateCode, $TemplateParam, $phoneNumber){
        if(!validateMobile($phoneNumber)){
            return false;
        }
        //send sms
        $Action = 'SendSms';
        $SignName = systemSetting('ALIYUN_SMS_SIGNNAME');
        //AccessKey ID
        //$AccessKeyId = 'LTAIM7PENBBivZqB';
        $AccessKeyId = systemSetting('ALIYUN_SMS_ACCESSKEY_ID');
        //AccessKey Secret
        //$AccessKeySecret = 'psmPoXAiwXr3mJcNh8cwA1a7diqTnM';
        $AccessKeySecret = systemSetting('ALIYUN_SMS_ACCESSKEY_SECRET');
        $SignatureMethod = 'HMAC-SHA1';
        $SignatureVersion = '1.0';
        $SignatureNonce = uniqid(mt_rand(0,0xffff), true);
        $Timestamp = gmdate("Y-m-d\TH:i:s\Z");
        $Format = 'json';
        $Version = '2017-05-25';

        $params = [
            'PhoneNumbers'=>$phoneNumber,
            'SignName'=>$SignName,
            'TemplateCode'=>$TemplateCode,
            'AccessKeyId'=>$AccessKeyId,
            'Action'=>$Action,
            'Format'=>$Format,
            'TemplateParam'=>$TemplateParam,
            'SignatureMethod'=>$SignatureMethod,
            'SignatureNonce'=>$SignatureNonce,
            'SignatureVersion'=>$SignatureVersion,
            'Timestamp'=>$Timestamp,
            'Version'=>$Version
        ];
        ksort($params);
        $sortedQueryStringTmp = "";
        foreach ($params as $key => $value) {
            $sortedQueryStringTmp .= "&" . $this->encode($key) . "=" . $this->encode($value);
        }
        $stringToSign = "GET&" . $this->encode('/') . "&" . $this->encode(substr($sortedQueryStringTmp, 1));
        $sign = base64_encode(hash_hmac("sha1", $stringToSign, $AccessKeySecret . "&",true));
        $Signature = $this->encode($sign);
        $params['Signature'] = $Signature;

        $url = "https://dysmsapi.aliyuncs.com/?Signature={$Signature}{$sortedQueryStringTmp}";
        $responseContent = file_get_contents($url);
        if(!$responseContent){
            Log::error("failed to get response from ali sms, tel:$phoneNumber");
            return false;
        }
        $responseObj = json_decode($responseContent, true);
        if(!$responseObj){
            Log::error("failed to decode ali sms response, tel:$phoneNumber, " . $responseContent);
            return false;
        }
        if(isset($responseObj['Code']) && $responseObj['Code'] == 'OK'){
            Log::notice("success to send message to tel:$phoneNumber, template: $TemplateCode");
            return true;
        }
        Log::error("failed to send sms via ali, tel:$phoneNumber, " . $responseContent);
        return false;
    }
    private function encode($str){
        $res = urlencode($str);
        $res = preg_replace("/\+/", "%20", $res);
        $res = preg_replace("/\*/", "%2A", $res);
        $res = preg_replace("/%7E/", "~", $res);
        return $res;
    }
}
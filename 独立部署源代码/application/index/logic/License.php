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
use app\common\service\Storage as StorageService;
use app\index\service\Wzyer as WzyerService;

class License extends Base{
    const KEY = 'yssG78HHDzv7Um8VkGTE';
    public function fetch(){
        $data = [
            'id'=>null,
            'email'=>null,
            'auth_key'=>null,
            'bind_time'=>null,
            'vip_due_date'=>null
        ];
        try{
            if(StorageService::getInstance()->WZYER_AUTH){
                $data = array_merge($data, json_decode(xorEnde(base64_decode(StorageService::getInstance()->WZYER_AUTH), self::KEY), true));
            }
        }catch(\Exception $e){
            //防止数据库授权数据被破坏, 重置
            StorageService::getInstance()->WZYER_AUTH = null;
        }
        return $data;
    }
    public function getBuyUrl(){
		$licenseData = $this->fetch();
		return "https://www.wzyer.com/index/Open_Api/toVip.html?email=" . $licenseData['email'];
	}       
    /**
     * bind
     *
     * @param  mixed $authKey
     * @throws WException
     * @return void
     */
    public function bind($authKey){
        $result = WzyerService::I()->bindAuthKey($authKey);
        $data = [
            'id'=>$result['id'],
            'email'=>$result['email'],
            'auth_key'=>$result['auth_key'],
            'bind_time'=>date('Y-m-d H:i:s'),
            'vip_due_date'=>$result['vip_due_date'],
        ];
        StorageService::getInstance()->WZYER_AUTH = base64_encode(xorEnde(json_encode($data), self::KEY));
    }    
    /**
     * unbind
     *
     * @throws WException
     * @return void
     */
    public function unbind(){
        WzyerService::I()->unbindAuthKey();
        StorageService::getInstance()->WZYER_AUTH = null;
    }    
    /**
     * refresh
     *
     * @throws WException
     * @return void
     */
    public function refresh(){
        $dataOld = $this->fetch();
        if(empty($dataOld['id'])){
            return;
        }
        $result = WzyerService::I()->refreshAuthKey();
        $data = [
            'id'=>$result['id'],
            'email'=>$result['email'],
            'auth_key'=>$result['auth_key'],
            'bind_time'=>$dataOld['bind_time']?:date('Y-m-d H:i:s'),
            'vip_due_date'=>$result['vip_due_date'],
        ];
        StorageService::getInstance()->WZYER_AUTH = base64_encode(xorEnde(json_encode($data), self::KEY));
    }    
    /**
     * checkVip
     *
     * @return void
     */
    public function checkVip(){
        $data = $this->fetch();
        if(empty($data['id'])){
            return false;
        }
        if(empty($data['vip_due_date'])){
            return false;
        }
        $today = date('Y-m-d');
        if($today > $data['vip_due_date']){
            //过期
            return false;
        }
        return true;
    }
}
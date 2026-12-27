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
namespace app\index\model;
use think\Model;
use think\Cache;
use think\Log;
class Setting extends Model{
    protected $tableName = 'setting';
    protected $pk        = 'key';
    protected static $_settingMemoryCache = [];
    /**
     * 请求期间，一次有效, 覆盖数据库里的设置
     *
     * @param  mixed $field
     * @param  mixed $value
     * @return void
     */
    public function setMemorySetting($field, $value){
        if(empty(self::$_settingMemoryCache)){
            $this->getSetting();
        }
        self::$_settingMemoryCache[$field]['value'] = $value;
    }
    public function getSetting($field = null){
        if($field && isset(self::$_settingMemoryCache[$field])){
            //内存直接返回
            return self::$_settingMemoryCache[$field]['value'];
        }
        $items = Cache::get('system_setting'); //优先读取缓存
        if ($items) {
            //更新内存
            self::$_settingMemoryCache = $items;
            if($field) {
                if (!isset($items[$field])) {
                    return null;
                }
                return $items[$field]['value'];
            }else{
                return $items;
            }
        }
        $items  = dict('', 'setting'); //获取当前配置选项列表
        if(empty($items)){
            return null;
        }
        $fields = array_keys($items);
        $where  = "`key` in('" . implode("','", $fields) . "')";
        $data   = $this->where($where)->column('key,value');    //从数据库中获取设置信息

        foreach ($items as $key => &$arr) {
            switch ($key){
                case 'LOGIN_ONLY_ONE':
                case 'subject_show_price':
                case 'send_appoint_order_to_expert':
                case 'send_appoint_order_to_customer':
                {
                    if(isset($data[$key])){
                        $data[$key] = $data[$key]?'yes':'no';
                    }
                }break;
                case 'appoint_tip':
                    if(isset($data[$key])){
                        $data[$key] = htmlspecialchars_decode($data[$key]);
                    }
                    break;
            }
            //如果数据库不存在该设置项则从默认值中获取
            $arr['value'] = array_key_exists($key, $data) ? $data[$key] : $arr['default'];
            $arr['key'] = $key;
        }
        Cache::set('system_setting', $items); //写入缓存
        self::$_settingMemoryCache = $items;//更新内存
        if($field){
            if(array_key_exists($field, $items)){
                return $items[$field]['value'];
            }else{
                return null;
            }
        }else{
            return $items;
        }
    }
    public function saveSetting($datas = array()){
        if(!$datas){
            return true;
        }
        $fields = dict('', 'setting');			//获取当前配置选项列表
        if(empty($fields)){
            return false;
        }
        $settingField = array_keys($fields);
        $this->where("`key` not in('".implode("','", $settingField)."')")->delete();	//删除多余属性
        $where = "`key` in('".implode("','", $settingField)."')";
        $allowedKeys = $this->where($where)->column('key');	//从数据库中获取设置信息
        $result = false;
        foreach ($datas as $data){
            switch ($data['key']){
                case 'LOGIN_ONLY_ONE':
                case 'subject_show_price':
                case 'send_appoint_order_to_expert':
                case 'send_appoint_order_to_customer':
                    $data['value'] = $data['value'] == 'yes'?1:0;
            }
            if(in_array($data['key'], $allowedKeys)){
                $state = $this->where(array('key'=>$data['key']))->update($data);
            }else {
                $state = $this->isUpdate(false)->data($data)->save();
            }
            if($state) $result = true;
        }
        $this->clearCache();
        return $result;
    }
    //清除设置相关缓存
    public function clearCache(){
        Cache::rm('system_setting');
    }
}
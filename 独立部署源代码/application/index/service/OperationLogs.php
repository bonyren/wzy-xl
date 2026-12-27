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
namespace app\index\service;
use think\Log;
use think\Db;
use think\Debug;
use think\Request;
use app\index\service\RequestContext;
use app\Defs;
use app\index\logic\Defs as IndexDefs;

class OperationLogs extends Base{
    protected function __construct(){
        parent::__construct();
    }
    /*类别定义*/
    const CATEGORY_SYSTEM = 0;//系统
    const CATEGORY_EXPERT = 1;//专家
    const CATEGORY_SUBJECT = 2;//量表
    const CATEGORY_SUBJECT_COMBINATION = 3;//组合量表
    const CATEGORY_SURVEY = 4;//普查
    const CATEGORY_ORDER = 5;//订单
    const CATEGORY_DEFS = [
        self::CATEGORY_SYSTEM=>'系统',
        self::CATEGORY_EXPERT=>'专家',
        self::CATEGORY_SUBJECT=>'量表',
        self::CATEGORY_SUBJECT_COMBINATION=>'组合量表',
        self::CATEGORY_SURVEY=>'普查',
        self::CATEGORY_ORDER=>'订单'
    ];
    /*操作类型定义*/
    const OPT_ADD_TYPE = 1;
    const OPT_UPDATE_TYPE = 2;
    const OPT_DELETE_TYPE = 3;
    const OPT_RESTORE_TYPE = 4;
    const OPT_OTHER_TYPE = 5;
    const OPT_DEFS = [
        self::OPT_ADD_TYPE=>'新增',
        self::OPT_UPDATE_TYPE=>'修改',
        self::OPT_DELETE_TYPE=>'删除',
        self::OPT_RESTORE_TYPE=>'恢复',
        self::OPT_OTHER_TYPE=>'其他'
    ];

    /*渠道类型定义*/
    const CHANNEL_ADMIN = 1;
    const CHANNEL_CLI = 3;
    const CHANNEL_DEFS = [
        self::CHANNEL_ADMIN=>'管理端',
        self::CHANNEL_CLI=>'控制台'
    ];
    public function systemLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        return $this->log(self::CATEGORY_SYSTEM, $title, $content, $type, $entityId);
    }
    //专家
    public function expertLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        if($type == self::OPT_UPDATE_TYPE && $content == ''){
            return;
        }
        return $this->log(self::CATEGORY_EXPERT, $title, $content, $type, $entityId);
    }
    //量表
    public function subjectLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        if($type == self::OPT_UPDATE_TYPE && $content == ''){
            return;
        }
        return $this->log(self::CATEGORY_SUBJECT, $title, $content, $type, $entityId);
    }
    //组合量表
    public function subjecCombinationtLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        if($type == self::OPT_UPDATE_TYPE && $content == ''){
            return;
        }
        return $this->log(self::CATEGORY_SUBJECT_COMBINATION, $title, $content, $type, $entityId);
    }
    //普查
    public function surveyLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        if($type == self::OPT_UPDATE_TYPE && $content == ''){
            return;
        }
        return $this->log(self::CATEGORY_SURVEY, $title, $content, $type, $entityId);
    }
    //订单
    public function orderLog($title='', $content='', $type = OperationLogs::OPT_ADD_TYPE, $entityId=0){
        return $this->log(self::CATEGORY_ORDER, $title, $content, $type, $entityId);
    }
    public function log(
        $category=OperationLogs::CATEGORY_EXPERT,
        $title='', 
        $content='', 
        $type = OperationLogs::OPT_ADD_TYPE, 
        $entityId=0){
        if(request()->isCli()){
            $changed_by = '控制台';
            $ip = '127.0.0.1';
            $device = Defs::DEVICE_DESKTOP;
            $channel = self::CHANNEL_CLI;
        }else{
            if(RequestContext::I()->loginUserId){
                //后台管理员
                $changed_by = RequestContext::I()->loginUserName . '(' . RequestContext::I()->loginRealName . ')'; 
            }else{
                $changed_by = '';
            }
            $ip = request()->ip();
            $device = Request::instance()->isMobile()?Defs::DEVICE_MOBILE:Defs::DEVICE_DESKTOP;
            $channel = self::CHANNEL_ADMIN;
        }

        $result = Db::table('operation_logs')->insert([
            'category'=>$category,
            'title'=>truncateString($title, 128),
            'content'=>truncateString($content, 4096),
            'type'=>$type,
            'record_id'=>$entityId,
            'ip'=>$ip,
            'device'=>$device,
            'changed_by'=>$changed_by
        ]);
        return $result == 1?true:false;
    }
}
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

class EventLogs{
    const eSeverityError = 1;
    const eSeverityWarning = 2;
    const eSeverityInfo = 3;
    public static $eSeverityDefs = array(
        self::eSeverityError=>'错误',
        self::eSeverityWarning=>'告警',
        self::eSeverityInfo=>'提示'
    );
    public static $eSeverityHtmlDefs = array(
        self::eSeverityError=>'<span class="badge badge-danger">错误</span>',
        self::eSeverityWarning=>'<span class="badge badge-warning">告警</span>',
        self::eSeverityInfo=>'<span class="badge badge-info">提示</span>'
    );
    protected function __construct(){}
    public static function I(){
        static $instance = null;
        if(!$instance){
            $instance = new self();
        }
        return $instance;
    }
    public function logEvent($entry, $severity=self::eSeverityInfo){
        $result = Db::table('event_logs')->insert([
            'entered'=>date('Y-m-d H:i:s'),
            'entry'=>$entry,
            'severity'=>$severity,
            'user_id'=>RequestContext::I()->loginUserId??0
        ]);
        return $result == 1?true:false;
    }
}
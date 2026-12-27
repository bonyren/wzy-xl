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
use think\Debug;
use think\Db;
use think\Log;
use think\Session;
use app\index\logic\Defs;

class Dashboard extends Base{
    protected function __construct(){
        parent::__construct();
    }
    public function loadStatistic(){
        $statistic = [
            'totalUserCount'=>Db::table('customer')->count(),
            //'totalTodayUserCount'=>Db::table('customer')->where("DATE_FORMAT(register_time,'%Y-%m-%d')", date('Y-m-d'))->count(),
            'totalTodayUserCount'=>Db::table('customer')->whereTime("register_time", 'd')->count(),
            //今日测评订单
            'totalTodayTestCount'=>Db::table('subject_order')->whereTime("order_time", 'd')->count(),
            'totalTodayTestMoney'=>Db::table('subject_order')->whereTime("order_time", 'd')->sum('order_amount'),
            //今日预约订单
            'totalTodayAppointExpertCount'=>Db::table('expert_order')->whereTime("order_time", 'd')->count(),
            'totalTodayAppointExpertMoney'=>Db::table('expert_order')->whereTime("order_time", 'd')->sum('order_amount'),
            'totalEventCount'=>Db::table('event_logs')->count()
        ];
        return $statistic;
    }
    
}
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
use app\index\service\EventLogs as EventLogsService;

class Dian extends Base
{
    public function genOrder($good_id, $subject_id){
        $subject = Subjects::I()->getSubjectById($subject_id);
        if(!$subject){
            wexception("无法找到该量表");
        }
        if(empty($subject['custom_test']) && $subject['items'] == 0){
            wexception('测评量表包含的题目为空');
        }
        $order = [];
        $order['order_no'] = generateSequenceNo(rand(1,999), Defs::SUBJECT_ORDER_NO_SEQ_NUM_KEY, 'S');
        $order['goods_id'] = $good_id;
        $order['subject_id'] = $subject_id;
        $order['total_items'] = $subject['items'];
        //items必须从null重置为''
        $order['items'] = '';
        $order['order_amount'] = 0;
        //测试项目版本号
        $order['item_version'] = $subject['item_version'];
        //测前调查
        $order['question_form'] = $subject['question_form'];
        $res = Db::table('dian_order')->insert($order);
        if (empty($res)) {
            wexception('数据库新增订单异常');
        }
        //更新商品状态
        Db::table('dian_goods')->where(['id'=>$good_id])->update(['status'=>Defs::eGoodsUsed]);
        //更新测评、用户数据
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants_show');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('total_amount', $order['order_amount']);
        return $order['order_no'];
    }
    public function regenOrder($subject_id, $order_no){
        $order = Db::table('dian_order')->where(['order_no'=>$order_no])
            ->field(true)
            ->find();
        if(empty($order)){
            wexception('测评订单不存在：'.$order_no);
        }
        $subject = Subjects::I()->getSubjectById($subject_id);
        if (empty($subject)) {
            wexception('测评不存在');
        }
        $order = [];
        $order['total_items'] = $subject['items'];
        $order['test_items'] = 0;
        $order['curr_item'] = 0;
        $order['items'] = '';
        $order['result'] = null;
        $order['finished'] = 0;
        $order['question_form'] = $subject['question_form'];
        $order['question_answer'] = '';
        $order['item_version'] = $subject['item_version'];
        Db::table('dian_order')->where('order_no', $order_no)->update($order);
    }
}
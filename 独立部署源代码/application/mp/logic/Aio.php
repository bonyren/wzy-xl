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

class Aio extends Base
{
    public function login($uid, $computerName, $ver){
        $accessToken = generateUniqid();
        //登录
        $aio = Db::table('aio')->where(['uid'=>$uid])->find();
        if(!$aio){
            Db::table('aio')->insert([
                'uid'=>$uid,
                'computer_name'=>$computerName,
                'login_time'=>Db::raw('now()'),
                'login_ip'=>request()->ip(),
                'keepalive_time'=>Db::raw('now()'),
                'ver'=>$ver,
                'access_token'=>$accessToken
            ]);
        }else{
            Db::table('aio')->where(['uid'=>$uid])->update([
                'computer_name'=>$computerName,
                'login_time'=>Db::raw('now()'),
                'login_ip'=>request()->ip(),
                'keepalive_time'=>Db::raw('now()'),
                'ver'=>$ver,
                'access_token'=>$accessToken
            ]);
        }
        return $accessToken;
    }
    public function keepAlive($uid){
        Db::table('aio')->where(['uid'=>$uid])->update([
            'keepalive_time'=>Db::raw('now()')
        ]);
    }
    public function loadIndexSubjects(){
        //测评推荐
        $map = ['delete_flag'=>0];
        $map['field'] = 'id,name,subtitle,current_price,items,participants_show,label,image_url,banner_img';
        $rows = Subjects::I()->getList($map, 1, 1000);

        $banners = [];
        $populars = [];
        $featureds = [];

        foreach ($rows as &$row) {
            $row['participants'] = $row['participants_show'];
            if(empty($row['banner_img'])){
                //用量表图片代替轮播
                $row['banner_img'] = $row['image_url'];
            }
            //轮播图
            if(false !== strpos($row['label'], 'banner')) {
                $banners[] = $row;
            }
            //热门测评
            if (false !== strpos($row['label'], 'popular')) {
                $populars[] = $row;
            }
            //精选测评
            if(false !== strpos($row['label'], 'featured')) {
                $featureds[] = $row;
            }
        }
        foreach($populars as &$popular){
            $popular['image_url'] = generateThumbnailUrl($popular['image_url'], 300);
        }
        foreach($featureds as &$featured){
            $categoryNames = Db::table('subject_category_relate')->alias('SCR')
                ->join('categories C', 'SCR.category_id=C.id and SCR.subject_id='.$featured['id'])
                ->column('C.name');
            $featured['category_names'] = $categoryNames;
            $featured['image_url'] = generateThumbnailUrl($featured['image_url'], 300);
        }
        return [$banners, $populars, $featureds];
    }
    public function genOrder($aio_id, $subject_id){
        $subject = Subjects::I()->getSubjectById($subject_id);
        if(!$subject){
            wexception("无法找到该量表");
        }
        if(empty($subject['custom_test']) && $subject['items'] == 0){
            wexception('测评量表包含的题目为空');
        }
        $order = [];
        $order['order_no'] = generateSequenceNo(rand(1,999), Defs::SUBJECT_ORDER_NO_SEQ_NUM_KEY, 'S');
        $order['aio_id'] = $aio_id;
        $order['subject_id'] = $subject_id;
        $order['total_items'] = $subject['items'];
        //items必须从null重置为''
        $order['items'] = '';
        $order['order_amount'] = 0;
        //测试项目版本号
        $order['item_version'] = $subject['item_version'];
        //测前调查
        $order['question_form'] = $subject['question_form'];
        $res = Db::table('aio_order')->insert($order);
        if (empty($res)) {
            wexception('数据库新增订单异常');
        }
        //更新测评、用户数据
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('participants_show');
        Db::table('subject')->where(['id'=>$subject_id])->setInc('total_amount', $order['order_amount']);
        return $order['order_no'];
    }
    public function regenOrder($order_no){
        $order = Db::table('aio_order')->where(['order_no'=>$order_no])
            ->field(true)
            ->find();
        if(empty($order)){
            wexception("测评订单不存在");
        }
        $subject = Subjects::I()->getSubjectById($order['subject_id']);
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
        Db::table('aio_order')->where('order_no', $order_no)->update($order);
    }
}
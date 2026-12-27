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
use app\index\service\EventLogs;
use app\Defs;
use app\index\model\Customer as CustomerModel;
use app\index\service\RequestContext;

class Customer extends Base
{
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){

        //排序
        if(in_array($sort, ['register_time', 'total_test_quantity', 'total_test_amount', 'total_appoint_quantity', 'latest_login_time'])){
            $order = $sort . ' ' . $order;
        }else{
            $order = 'register_time desc';
        }
        //搜索
        $conditions = [];
        if(!emptyInArray($search, 'nickname')){
            $conditions['nickname'] = ['like', '%'.$search['nickname'].'%'];
        }
        if(!emptyInArray($search, 'real_name')){
            $conditions['real_name'] = ['like', '%'.$search['real_name'].'%'];
        }
        if(!emptyInArray($search, 'cellphone')){
            $conditions['cellphone'] = ['like', '%'.$search['cellphone'].'%'];
        }
        if(!emptyInArray($search, 'channel_id')){
            $conditions['channel_id'] = $search['channel_id'];
        }
        if(!emptyInArray($search, 'organization_id')){
            $conditions['organization_id'] = $search['organization_id'];
        }
        $totalCount = Db::table('customer')->where($conditions)->count();
        $records = Db::table('customer')->where($conditions)->page($page, $rows)->order($order)->field(true)->select();

        foreach($records as &$record){
            if(empty($record['headimg_url'])){
                //默认头像
                $record['headimg_url'] = '/static/img/default.png';
            }
            if(empty($record['nickname'])){
                //prevent null
                $record['nickname'] = '';
            }
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    public function getInfos($customerId){
        $infos = Db::table('customer')->where('id', $customerId)->field(true)->find();
        return $infos;
    }
    public function save($customerId, $data){
        $customerModel = CustomerModel::get($customerId);
        if(!$customerModel){
            exception('无法找到该客户');
        }
        $data['modify_time'] = date('Y-m-d H:i:s');
        $customerModel->data($data, true)->allowField(true)->save();
    }
}
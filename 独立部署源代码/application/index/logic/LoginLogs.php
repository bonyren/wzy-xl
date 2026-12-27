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
use app\Defs;

class LoginLogs extends Base
{
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = 'id',
                         $order = 'desc'){
        $limit = ($page - 1) * $rows . "," . $rows;
        if($sort == 'id'){
            $order = 'id ' . $order;
        }else if($sort == 'time') {
            $order = 'time ' . $order;
        }else {
            $order = 'id desc';
        }
        $conditions = [];
        if(!emptyInArray($search, 'username')){
            $conditions['username'] = ['like', '%'.$search['username'].'%'];
        }
        $totalCount = Db::table('login_logs')->where($conditions)->count();
        $records = Db::table('login_logs')->where($conditions)->order($order)->limit($limit)->field(true)->select();
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    public function add($username, $userid, $useragent, $ip){
        Db::table('login_logs')->insert([
            'username'=>$username,
            'userid'=>$userid,
            'useragent'=>substr($useragent, 0, 100),
            'device'=>Request::instance()->isMobile()?Defs::DEVICE_MOBILE:Defs::DEVICE_DESKTOP,
            'ip'=>$ip,
            'time'=>Db::raw('now()')
        ]);
    }
}
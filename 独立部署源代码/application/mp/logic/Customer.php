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
use app\index\logic\Defs;

class Customer extends Base
{
    public function getInfos($customerId){
        $infos = Db::table('customer')->where('id', $customerId)->field(true)->find();
        if(!$infos){
            return false;
        }
        return $infos;
    }
}
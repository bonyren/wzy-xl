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
use think\Db;
use think\Request;
use app\index\service\RequestContext;
use think\Log;
class Base extends Model
{

    protected function initialize(){
        parent::initialize();
    }
    protected static function init(){
        $model = static::class;
        if(!isset($model::$audit_fields)){
            return;
        }
        if(empty($model::$audit_fields)) {
            return;
        }
    }
}
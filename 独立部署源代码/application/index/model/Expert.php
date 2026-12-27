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
/*
 */
class Expert extends Base
{
    protected $table = 'expert';
    protected $pk = 'id';
    protected static $audit_fields = [
        'real_name'=>'真实姓名',
        'cellphone'=>'手机号码',
        'workplace'=>'工作单位',
        'register_time'=>'注册时间'
    ];
    protected static $audit_field_translates = [

    ];
}
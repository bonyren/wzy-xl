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
class AppointOrder extends Base
{
    protected $table = 'expert_order';
    protected $pk = 'order_no';
    protected static $audit_fields = [
        'order_no'=>'预约订单号'
    ];
    protected static $audit_field_translates = [

    ];
}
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

/*
*/
class Subject extends Base{
    protected $table = 'subject';
    protected $pk = 'id';
    protected static $audit_fields = [
        'name' => '名称',
        'subtitle'=>'副标题'
    ];
    protected static $audit_field_translates = [

    ];
}
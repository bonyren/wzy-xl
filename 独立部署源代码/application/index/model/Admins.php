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

class Admins extends Base{
    protected $pk = 'admin_id';
    protected $table = 'admins';
    /**************************************************************************/
    const eAdminSuperRole = 1;
    const eAdminCommonRole = 2;
    public static $eAdminRoleDefs = array(
        self::eAdminSuperRole=>'超级管理员',
        self::eAdminCommonRole=>'普通管理员'
    );

    protected static $audit_fields = [
        'login_name' => '用户名',
        'realname'=>'用户真实姓名'
    ];
}
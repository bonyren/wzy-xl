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

namespace app\index\service;
use think\Db;
use think\Log;
use think\Debug;

class RequestContext extends Base
{
    protected function __construct(){}
    //管理员
    public $loginUserId = null;
    public $loginUserName = null;
    public $loginRealName = null;
    public $loginUserRoleId = null;
    public $loginSuperUser = null;
    public $loginTime = null;
    public $loginIp = null;
    public $loginMobile = null;

}
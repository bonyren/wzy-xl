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
use think\Log;
use think\Db;
use think\Debug;
use app\index\service\RequestContext;

class Authorize extends Base{
    protected function __construct(){
    }
    public function check($roleId, $menuId){
        $adminRoleMenuTable = 'admin_role_menu';
        $record = Db::table($adminRoleMenuTable)
            ->where(array('role_id'=>$roleId, 'menu_id'=>$menuId))
            ->find();
        return $record?$record:false;
    }
    /*
    public function checkPriv($roleId, $c, $a, $params=[]){
        //不支持查询条件数组的键值为表达式
        //$menuId = Db::table('menu')->where(['LOWER(c)'=>strtolower($c), 'LOWER(a)'=>strtolower($a)])->value('id');
        $adminMenuTable = 'menu';
        $adminRoleMenuTable = 'admin_role_menu';
        $menuId = Db::table($adminMenuTable)
            ->where("LOWER(c)='" . strtolower($c) . "' and LOWER(a)='" . strtolower($a) . "'")
            ->value('id');
        if(empty($menuId)){
            return false;
        }
        $privType = Db::table($adminRoleMenuTable)
            ->where(array('role_id'=>$roleId, 'menu_id'=>$menuId))
            ->value('type');
        if(empty($privType)){
            return false;
        }
        return $privType;
    }*/
    public function checkPriv($roleId, $menuId){
        //不支持查询条件数组的键值为表达式
        $adminRoleMenuTable = 'admin_role_menu';
        $privType = Db::table($adminRoleMenuTable)
            ->where(array('role_id'=>$roleId, 'menu_id'=>$menuId))
            ->value('type');
        if(empty($privType)){
            return false;
        }
        return $privType;
    }

}
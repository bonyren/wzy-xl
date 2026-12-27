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
use app\index\model\AdminRole as AdminRoleModel;
use think\Log;
use think\Db;
use app\index\service\RequestContext;
use app\index\logic\Defs as IndexDefs;
use app\index\service\OperationLogs;

class AdminRole extends Base{
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){
        //排序
        if($sort == 'role_id'){
            $order = 'role_id ' . $order;
        }else{
            $order = 'role_id asc';
        }
        //搜索
        $conditions = [];
        if(!emptyInArray($search, 'role_name')){
            $conditions['role_name'] = ['like', '%'.$search['role_name'].'%'];
        }
        $totalCount = Db::table('admin_role')->where($conditions)->count();
        $records = Db::table('admin_role')
            ->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field(true)
            ->select();
        foreach($records as &$record){
            $record['privileges'] = $this->getAuthText($record['role_id']);
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    public function save($roleId, $infos){
        if(!$roleId){
            $model = new AdminRoleModel();
            $adminsRoleTable = 'admin_role';
            $model->data($infos);
            $model->allowField(true)->save();
            //操作日志
            OperationLogs::I()->systemLog('新增管理员角色', 
                beautifyLogArray($infos, [], $adminsRoleTable), 
                OperationLogs::OPT_ADD_TYPE, 
                $model->role_id
            );
        }else{
            $model = AdminRoleModel::get($roleId);
            $adminsRoleTable = 'admin_role';
            if(!$model){
                exception("无法找到该角色");
            }
            $result = $model->allowField(true)->save($infos);
            //操作日志
            if($result){
                OperationLogs::I()->systemLog('修改管理员角色', 
                    beautifyLogArray($infos, [], $adminsRoleTable), 
                    OperationLogs::OPT_UPDATE_TYPE, 
                    $roleId
                );
            }
        }
    }
    public function delete($roleId){
        $model = AdminRoleModel::get($roleId);
        if(!$model){
            exception("无法找到该角色");
        }
        AdminRoleModel::destroy($roleId);
        Db::table('admins')->where('role_id', $roleId)->setField('role_id', 0);
        Db::table('admin_role_menu')->where('role_id', $roleId)->delete();
        //操作日志
        OperationLogs::I()->systemLog('删除管理员角色', $model->role_name, OperationLogs::OPT_DELETE_TYPE, $roleId);
    }
    public function get($roleId){
        $record = Db::table('admin_role')->where('role_id', $roleId)->field(true)->find();
        if(!$record){
            return null;
        }
        return $record;
    }
    public function getDefault(){
        return [
            'role_name'=>'',
            'description'=>''
        ];
    }
    protected function getAuthText($roleId){
        $texts = [];
        $menuTable = 'menu';
        $adminRoleMenuTable = 'admin_role_menu';
        $rows = Db::table($adminRoleMenuTable)
            ->where(array('role_id'=>$roleId))
            ->field('menu_id, type')
            ->select();
        foreach($rows as $row){
            $text = '';
            $menuId = $row['menu_id'];
            $type = $row['type'];

            $menu = Db::table($menuTable)->where(array('id'=>$menuId))->field('id, pid, name')->find();
            if(empty($menu)){
                continue;
            }
            $menuName = $menu['name'];
            $pid = $menu['pid'];
            $text = '<strong class="text-secondary font-italic">' . $menuName . '(' . IndexDefs::AUTHORIZE_TYPE_DEFS[$type] . ')</strong>';
            while($pid){
                $menu = Db::table($menuTable)->where(array('id'=>$pid))->field('id, pid, name')->find();
                if(empty($menu)){
                    break;
                }
                $menuName = $menu['name'];
                $pid = $menu['pid'];
                $text = $menuName . '>' . $text;
            }
            if($text){
                $texts[] = $text;
            }

        }
        return implode('; ', $texts);
    }

}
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
use app\index\model\Setting as SettingModel;
use app\index\service\RequestContext;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use think\Url;
use think\Cache;
use app\index\model\Admins as AdminsModel;
use app\Defs;
use app\index\logic\Defs as IndexDefs;
use app\index\service\OperationLogs;
use app\index\logic\LoginLogs as LoginLogsLogic;

class Admins extends Base{
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){
        //排序
        if($sort == 'disabled'){
            $order = 'A.disabled ' . $order;
        }else if($sort == 'last_login_time'){
            $order = 'A.last_login_time ' . $order;
        }else{
            $order = 'A.admin_id desc';
        }
        //搜索
        $conditions = [];
        if(!emptyInArray($search, 'login_name')){
            $conditions['login_name'] = trim($search['login_name']);
        }
        if(!emptyInArray($search, 'realname')){
            $conditions['realname'] = ['like', '%'.$search['realname'].'%'];
        }
        $adminsTable = 'admins';
        $adminRoleTable = 'admin_role';
        $totalCount = Db::table($adminsTable)->alias('A')->where($conditions)->count();
        $records = Db::table($adminsTable)->alias('A')
            ->join("{$adminRoleTable} R", 'A.role_id=R.role_id', 'LEFT')
            ->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field('A.*,R.role_name')
            ->select();
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    protected function password($password, $encrypt='') {
        $pwd = array();
        $pwd['encrypt'] =  $encrypt ? $encrypt : \think\helper\Str::random(6);
        $pwd['password'] = md5(md5(trim($password)).$pwd['encrypt']);
        return $encrypt ? $pwd['password'] : $pwd;
    }
    public function addAdmin($infos){
        $adminsTable = 'admins';
        $adminsModel = new AdminsModel();
        $infos['password_changed'] = date('Y-m-d');
        $passwordInfos = $this->password($infos['login_password']);
        $infos['login_password'] = $passwordInfos['password'];
        $infos['login_encrypt'] = $passwordInfos['encrypt'];
        if(isset($infos['super_user'])){
            $infos['role_id'] = 0;
        }
        $adminsModel->allowField(true)->save($infos);
        //操作日志
        OperationLogs::I()->systemLog('新增管理员', beautifyLogArray($infos, [], $adminsTable), OperationLogs::OPT_ADD_TYPE, $adminsModel->admin_id);
        return true;
    }
    public function editAdmin($adminId, $infos){
        $adminsTable = 'admins';
        $adminsModel = AdminsModel::get($adminId);
        if(!$adminsModel){
            exception("无法找到该管理员");
        }
        if(isset($infos['super_user'])){
            //超级管理员
            $infos['role_id'] = 0;
        }else{
            $infos['super_user'] = AdminsModel::eAdminCommonRole;
        }
        if(!isset($infos['disabled'])){
            $infos['disabled'] = Defs::eEnableStatus;
        }else{
            //禁用
            $infos['disabled'] = Defs::eDisabledStatus;
        }
        $adminsModel->data($infos);
        $result = $adminsModel->allowField(true)->save();
        //操作日志
        if($result) {
            OperationLogs::I()->systemLog('修改管理员', beautifyLogArray($infos, [], $adminsTable), OperationLogs::OPT_UPDATE_TYPE, $adminId);
        }
        return true;
    }
    public function deleteAdmin($adminId){
        $adminsModel = AdminsModel::get($adminId);
        if(!$adminsModel){
            exception("无法找到该管理员");
        }
        //操作日志
        OperationLogs::I()->systemLog('删除管理员', $adminsModel->login_name, OperationLogs::OPT_DELETE_TYPE, $adminId);

        $adminsModel->delete();
        return true;
    }
    public function changeAdminPwd($adminId, $infos){
        $adminsModel = AdminsModel::get($adminId);
        if(!$adminsModel){
            exception("无法找到该管理员");
        }
        $newPassword = isset($infos['login_password'])?$infos['login_password']:'';
        if(empty($newPassword)){
            exception("新密码非法");
        }
        $datas = [];
        $passwordInfos = $this->password($newPassword);
        $datas['login_password'] = $passwordInfos['password'];
        $datas['login_encrypt'] = $passwordInfos['encrypt'];
        $result = $adminsModel->allowField(true)->save($datas);
        //操作日志
        if($result) {
            OperationLogs::I()->systemLog('修改管理员密码', beautifyLogArray($infos), OperationLogs::OPT_OTHER_TYPE, $adminId);
        }
        return true;
    }
    public function getAdminInfos($adminId){
        $adminsModel = AdminsModel::get($adminId);
        return $adminsModel;
    }
    public function getAdminIds(){
        $adminIds = Db::table('admins')->where(['disabled'=>Defs::eEnableStatus])->column('admin_id');
        return $adminIds;
    }
    public function login($username, $password){
        $adminsModel = AdminsModel::get(['login_name'=>$username]);
        if(!$adminsModel){
            //exception("无法找到该管理员");
            return false;
        }
        if($adminsModel->disabled != Defs::eEnableStatus){
            //exception("该管理员被禁用");
            return false;
        }
        $encryptPassword = $this->password($password, $adminsModel->login_encrypt);
        if($encryptPassword != $adminsModel->login_password){
            //exception("密码错误");
            return false;
        }
        Session::set('userid', $adminsModel->admin_id);
        Session::set('username', $adminsModel->login_name);
        Session::set('realname', $adminsModel->realname);
        Session::set('userroleid', $adminsModel->role_id);
        //support boolean
        Session::set('super_user', $adminsModel->super_user == AdminsModel::eAdminSuperRole);
        Session::set('lastlogintime', time());
        Session::set('lastloginip', request()->ip());
        Cache::set('SESSION_ID_' . $adminsModel->admin_id, session_id());
        Cache::set('SITE_URL', SITE_URL);

        $loginLogsLogic = LoginLogsLogic::newObj();
        $loginLogsLogic->add($adminsModel->login_name,
            $adminsModel->admin_id,
            truncateString(request()->header('user-agent'), 100),
            request()->ip());
        $adminsModel->save(['last_login_time'=>Db::raw('now()')]);
        return $adminsModel;
    }
    public function logout(){
        Session::delete([
            'userid',
            'username',
            'realname',
            'userroleid',
            'super_user',
            'lastlogintime',
            'lastloginip']
        );
        //不能删除, 开启单点登录情况下，会引起其他终端掉线
        //Cache::rm('SESSION_ID_' . RequestContext::I()->loginUserId);
    }
    public function modifyAdminPwd($adminId, $oldPassword, $newPassword){
        $adminsModel = AdminsModel::get($adminId);
        if(!$adminsModel){
            exception("无法找到该管理员");
        }
        $encryptPassword = $this->password($oldPassword, $adminsModel->login_encrypt);
        if($encryptPassword != $adminsModel->login_password){
            exception("旧密码错误");
        }
        $datas = [];
        $passwordInfos = $this->password($newPassword);
        $datas['login_password'] = $passwordInfos['password'];
        $datas['login_encrypt'] = $passwordInfos['encrypt'];
        $result =$adminsModel->save($datas);
        //操作日志
        if($result) {
            OperationLogs::I()->systemLog('修改管理员密码', beautifyLogArray($datas), OperationLogs::OPT_OTHER_TYPE, $adminId);
        }
        return true;
    }
    /*********************************************************************/
    public function getAdminRolePairs(){
        return Db::table('admin_role')->column('role_id, role_name');
    }
    
    
}
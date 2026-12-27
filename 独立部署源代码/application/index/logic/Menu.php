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
use think\Db;
use think\Log;
use app\index\service\RequestContext;

class Menu extends Base
{

    //获取单个菜单
    public function getRow($id){
        $row = Db::table('menu')->where('id', $id)->field(true)->find();
        return $row;
    }
    public function getDefaultRow(){
        return [
            'name'=>'',
            'level'=>1,
            'pid'=>0,
            'c'=>'',
            'a'=>'',
            'params'=>'',
            'icon_cls'=>'',
            'order_id'=>0
        ];
    }
    //添加/编辑菜单
    public function save($id, $data){
        $data['pid'] = intval($data['pid']);
        if (empty($id)) {
            $data['name'] = trim($data['name']);
            if (empty($data['name'])) {
                exception('名称不能为空');
            }
            $id = Db::table('menu')->insert($data,false,true);
        } else {
            if (isset($data['name']) && empty($data['name'])) {
                exception('名称不能为空');
            }
            Db::table('menu')->where('id',$id)->update($data);
        }
        return $id;
    }

    //删除菜单
    public function delete($id){
        $child = Db::table('menu')->where('pid',$id)->limit(1)->find();
        if (!empty($child)) {
            exception('该菜单存在子菜单，无法直接删除');
        }
        $result = Db::table('menu')->where('id',$id)->delete();
        Db::table('admin_role_menu')->where('menu_id', $id)->delete();
        return $result;
    }

    /**
     * loadLeftMenuRecursively
     *
     * @param  mixed $pid
     * @param  mixed $ptext
     * @param  mixed $nodes
     * @return void
     */
    public function loadLeftMenuRecursively($pid, $ptext, &$nodes, $loadAll=false, $roleId=null){
        $conditions = ['pid'=>$pid];
        $rows = Db::table('menu')->where($conditions)
            ->field("id,pid,level,name,icon_cls,c,a,params,order_id")
            ->order('order_id ASC')
            ->select();
        if(empty($rows)){
            return;
        }
        foreach ($rows as $key => $value) {
            $id = $value['id'];
            if(!$loadAll && !$this->checkIfSelectedRecursively($id, $roleId)){
                continue;
            }
            $node = array();
            $node['id'] = $id;
            $node['name'] = $value['name'];
            $node['text'] = $value['name'];
            $node['c'] = $value['c'];
            $node['a'] = $value['a'];
            $node['params'] = $value['params'];
            $node['order_id'] = $value['order_id'];
            $breadcrumb = empty($ptext)?$value['name']:$ptext . ' &gt; ' . $value['name'];
            $node['attributes'] = [
                'breadcrumb'=>$breadcrumb
            ];
            if(!empty($value['c']) && !empty($value['a'])){
                $params = "leftMenuId={$id}";
                if($value['params']){
                    $params .= '&';
                    $params .= $value['params'];
                }
                $node['url'] = url($value['c'] . '/' . $value['a'], $params);
            }
            $node['iconCls'] = $value['icon_cls'];
            $subNodes = array();
            $this->loadLeftMenuRecursively($id, $breadcrumb, $subNodes, $loadAll, $roleId);
            if(!empty($subNodes)){
                $node['children'] = $subNodes;
            }
            $nodes[] = $node;
        }
        return;
    }
    protected function checkIfSelectedRecursively($id, $roleId){
        $roleMenu = Db::table('admin_role_menu')
            ->where(array('role_id'=>$roleId, 'menu_id'=>$id))
            ->find();
        if($roleMenu){
            return true;
        }

        $subIds = Db::table('menu')->where(array('pid'=>$id))->field("id")->select();
        if(empty($subIds)){
            return false;
        }
        foreach ($subIds as $key => $value) {
            $subId = $value['id'];
            $result = $this->checkIfSelectedRecursively($subId, $roleId);
            if($result){
                return true;
            }
        }
        return false;
    }
    public function wxLoadMenus(){
        $rows = Db::table('wx_menus')->order('pid desc,sort asc,id asc')
            ->column('id,pid,sort,name,type,key,url,appid,pagepath');
        if (empty($rows)) {
            $rows = [];
        }
        foreach ($rows as $id=>$v) {
            $rows[$id]['iconCls'] = 'fa fa fa-circle';
            if (empty($rows[$id]['pid'])) {
                continue;
            }
            $rows[$v['pid']]['children'][] = $rows[$id]; //这里如果用$v会bug($rows[$id]!=$v???)
            unset($rows[$id]);
        }
        return array_values($rows);
    }
    public function wxMenuSave($id, $pid, $formData){
        if ($id) {
            Db::table('wx_menus')->where(['id'=>$id])->update($formData);
        } else {
            if (empty($data['pid'])) {
                $max = 3;
                $type = '一级菜单';
                $count = Db::table('wx_menus')->where(['pid'=>0])->count();
            } else {
                $max = 5;
                $type = '二级菜单';
                $count = Db::table('wx_menus')->where(['pid'=>['gt',0]])->count();
            }
            if ($count == $max) {
                wexception("最多添加{$max}个{$type}");
            }
            $id = Db::table('wx_menus')->insertGetId($formData);
        }
    }
    public function wxMenuSync(){
        if(!systemSetting('WX_OFFICE_ACCOUNT_APP_ID')){
            wexception("同步失败：未配置公众号参数");
        }
        //order is important
        $rows = Db::table('wx_menus')->order('pid DESC,sort ASC,id ASC')
            ->column('id,pid,name,type,key,url,appid,pagepath');
        if (empty($rows)) {
            wexception('无要同步的菜单数据');
        }
        foreach ($rows as $id=>$v) {
            $menu = ['name'=>$v['name']];
            switch ($v['type']) {
                case 'view':
                    $menu['type'] = $v['type'];
                    $menu['url'] = $v['url'];
                    break;
                case 'miniprogram':
                    $menu['type'] = $v['type'];
                    $menu['url'] = $v['url'];
                    $menu['appid'] = $v['appid'];
                    $menu['pagepath'] = $v['pagepath'];
                    break;
                case 'click':
                    $menu['type'] = $v['type'];
                    $menu['key'] = $v['key'];
                    break;
            }
            $pid = $v['pid'];
            if ($pid) {
                //二级
                if(!isset($rows[$pid]['sub_button'])){
                    //初始化
                    $rows[$pid]['sub_button'] = [];
                }
                $rows[$pid]['sub_button'][] = $menu;
                unset($rows[$id]);
            } else {
                //一级
                if (isset($rows[$id]['sub_button']) && $rows[$id]['sub_button']) {
                    $menu['sub_button'] = $rows[$id]['sub_button'];
                }
                $rows[$id] = $menu;
            }
        }
        $rows = array_values($rows);
        //更新微信配置
        wxPaySetting();
        //Log::notice("wx config: " . var_export(config('wx.official_account'), true));
        try {
            $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
            $res = $app->menu->create($rows);
            return $res;
        } catch (\Exception $e) {
            wexception('同步失败：' . $e->getMessage());
        }
    }
}
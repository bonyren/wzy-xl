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
use app\index\model\Setting;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\index\logic\Defs;

class Config extends Base{
    protected function __construct(){
        parent::__construct();
    }
    /*******************************************************************************************************************/
    public function loadFieldItems(){
        $conditions = [];
        $totalCount = Db::table('expert_field_item')->where($conditions)->count();
        $records = Db::table('expert_field_item')
            ->alias('I')
            ->join('expert_field F', 'I.field_id=F.id')
            ->where($conditions)
            ->order('I.field_id asc')
            ->field("I.id,I.field_item,F.field,F.id as field_id,concat(F.id, '@', F.field) as group_field")->select();

        $recordsEx = Db::table('expert_field')->where(['id'=>['not in', function($query){
            $query->table('expert_field_item')->field('field_id');
        }]])->field("id as field_id, field, concat(id, '@', field) as group_field")->select();
        foreach($recordsEx as &$recordEx){
            $recordEx['id'] = 0;
            $recordEx['field_item'] = '';
        }
        return array_merge($records, $recordsEx);
    }
    public function getFieldItemInfos($id){
        $infos = Db::table('expert_field_item')->where('id', $id)->field(true)->find();
        return $infos;
    }
    public function saveFieldItem($id=0, $infos){
        if($id){
            //update
            Db::table('expert_field_item')->where('id', $id)->update($infos);
        }else{
            //insert
            Db::table('expert_field_item')->insert($infos);
        }
        return true;
    }
    public function deleteFieldItem($id){
        Db::table('expert_field_item')->where('id', $id)->delete();
        Db::table('expert_field_relate')->where('field_item_id', $id)->delete();
        return true;
    }
    /*******************************************************************************************************************/
    public function getFieldInfos($id){
        $infos = Db::table('expert_field')->where('id', $id)->field(true)->find();
        return $infos;
    }
    public function saveField($id=0, $infos){
        if($id){
            //update
            Db::table('expert_field')->where('id', $id)->update($infos);
        }else{
            //insert
            Db::table('expert_field')->insert($infos);
        }
        return true;
    }
    public function deleteField($id){
        Db::table('expert_field')->where('id', $id)->delete();
        Db::table('expert_field_item')->where('field_id', $id)->delete();
        Db::table('expert_field_relate')->where('field_id', $id)->delete();
        return true;
    }
    /************************分类*****************************************************************************/
    public function loadCategories(){
        $records = Db::table('categories')->field('*')->order('sort asc')->select();
        foreach($records as &$record){
            $record['img_url'] = generateThumbnailUrl($record['img_url'], 100);
        }
        return $records;
    }
    public function getCategoryInfos($id){
        $infos = Db::table('categories')->where('id', $id)->field('*')->find();
        return $infos;
    }
    public function saveCategory($id, $infos){
        if($id){
            //update
            Db::table('categories')->where('id', $id)->update($infos);
        }else{
            //insert
            Db::table('categories')->insert($infos);
        }
        return true;
    }
    public function deleteCategory($id){
        //硬删除
        Db::table('categories')->where('id', $id)->delete();
        //彻底删除
        Db::table('expert_category_relate')->where('category_id', $id)->delete();
        Db::table('subject_category_relate')->where('category_id', $id)->delete();
        return true;
    }
    /************************咨询对象*****************************************************************************/
    public function loadTargets(){
        $records = Db::table('expert_target')->field('id,target')->order('id asc')->select();
        return $records;
    }
    public function getTargetInfos($id){
        $infos = Db::table('expert_target')->where('id', $id)->field('id,target')->find();
        return $infos;
    }
    public function saveTarget($id, $infos){
        if($id){
            //update
            Db::table('expert_target')->where('id', $id)->update($infos);
        }else{
            //insert
            Db::table('expert_target')->insert($infos);
        }
        return true;
    }
    public function deleteTarget($id){
        Db::table('expert_target')->where('id', $id)->delete();
        Db::table('expert_target_relate')->where('target_id', $id)->delete();
        return true;
    }
}
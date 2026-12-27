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
use app\Defs;
use app\index\service\RequestContext;

class SurveyOrganization extends Base{
    public function loadTreeDatas($surveyId){
        $treeDatas = [];
        $treeDatas[] = $this->loadTreeDataRecursively($surveyId, 0);
        return $treeDatas;
    }    
    /**
     * loadTreeDataRecursively
     *
     * @param  mixed $surveyId
     * @param  mixed $id
     * @param  mixed $parentId
     * @param  mixed $breadcrumbParent
     * @return void
     */
    protected function loadTreeDataRecursively($surveyId, $id=0, $parentId=0, $breadcrumbParent=''){
        if($id == 0){
            $text = "普查组织";
            $breadcrumb = empty($breadcrumbParent)?$text:$breadcrumbParent . ' &gt; ' . $text;
            $treeNodeDatas = [
                'id'=>0,
                'parent_id'=>0,
                'text'=>$text,
                'iconCls'=>'fa fa-circle',
                'state'=>'open',
                'children'=>[],
                'breadcrumb'=>$breadcrumb
            ];
        }else{
            $text = Db::table('survey_organization')->where(['id'=>$id])->value('name');
            if($text === null){
                return null;
            }
            $breadcrumb = empty($breadcrumbParent)?$text:$breadcrumbParent . ' &gt; ' . $text;
            $treeNodeDatas = [
                'id'=>$id,
                'parent_id'=>$parentId,
                'text'=>$text,
                'iconCls'=>'icons-point',
                'state'=>'open',
                'children'=>[],
                'breadcrumb'=>$breadcrumb
            ];
        }
        $childOrganizations = Db::table('survey_organization')
            ->where(['parent_id'=>$id, 'survey_id'=>$surveyId])
            ->field('id,name,parent_id')
            ->order('order asc, id asc')
            ->select();
        foreach($childOrganizations as $childOrganization){
            $childNodeDatas = $this->loadTreeDataRecursively($surveyId, $childOrganization['id'], $id, $breadcrumb);
            if($childNodeDatas){
                $treeNodeDatas['children'][] = $childNodeDatas;
            }
        }
        return $treeNodeDatas;
    }    
    /**
     * loadComboDatas
     *
     * @param  mixed $surveyId
     * @param  mixed $id
     * @param  mixed $prefix
     * @param  mixed $datas
     * @return void
     */
    public function loadComboDatas($surveyId, $id=0, $prefix='', $datas=[]){
        if($id == 0){
            $datas[$id] = '-请选择-';
            $nextPrefix = '';
        }else{
            $text = Db::table('survey_organization')->where(['id'=>$id])->value('name');
            if($prefix) $prefix .= '>';
            $datas[$id] = $prefix . $text;
            $nextPrefix = $prefix . $text;
        }
        $childOrganizations = Db::table('survey_organization')
            ->where(['parent_id'=>$id, 'survey_id'=>$surveyId])
            ->field('id,name,parent_id')
            ->order('order asc, id asc')
            ->select();
        foreach($childOrganizations as $childOrganization){
            $datas = $this->loadComboDatas($surveyId, $childOrganization['id'], $nextPrefix, $datas);
        }
        return $datas;
    }    
    /**
     * loadComboDatasLeaf
     *
     * @param  mixed $surveyId
     * @param  mixed $id
     * @param  mixed $prefix
     * @param  mixed $datas
     * @return void
     */
    public function loadComboDatasLeaf($surveyId, $id=0, $prefix='', $datas=[]){
        if($id == 0){
            $datas[$id] = '-请选择-';
            $nextPrefix = '';
        }else{
            $text = Db::table('survey_organization')->where(['id'=>$id])->value('name');
            if($prefix) $prefix .= '>';
            $childCount = Db::table('survey_organization')->where(['parent_id'=>$id, 'survey_id'=>$surveyId])->count();
            if($childCount == 0){
                $datas[$id] = $prefix . $text;
            }
            $nextPrefix = $prefix . $text;
        }
        $childOrganizations = Db::table('survey_organization')
            ->where(['parent_id'=>$id, 'survey_id'=>$surveyId])
            ->field('id,name,parent_id')
            ->order('order asc, id asc')
            ->select();
        foreach($childOrganizations as $childOrganization){
            $datas = $this->loadComboDatasLeaf($surveyId, $childOrganization['id'], $nextPrefix, $datas);
        }
        return $datas;
    }
    /**
     * loadFullText
     *
     * @param  mixed $id
     * @param  mixed $suffix
     * @return void
     */
    public function loadFullText($id, $suffix=''){
        if($id == 0){
            return $suffix;
        }
        $organization = Db::table('survey_organization')->where(['id'=>$id])->field('name, parent_id')->find();
        if(empty($organization)){
            return $suffix;
        }
        $fullText = $organization['name'];
        if($suffix){
            $fullText .= ' &gt; ' . $suffix;
        }
        $fullText = $this->loadFullText($organization['parent_id'], $fullText);
        return $fullText;
    }
    public function isEmpty($surveyId){
        $count = Db::table('survey_organization')->where(['parent_id'=>0, 'survey_id'=>$surveyId])->count();
        return $count?false:true;
    }
    public function add($surveyId, $name, $parentId){
        $data = array('survey_id'=>$surveyId, 'name'=>$name, 'parent_id'=>$parentId);
        $id = Db::table('survey_organization')->insertGetId($data);
        Db::table('survey_organization')->where(['id'=>$id])->setField('order', $id);
        return true;
    }
    public function update($id, $name){
        $data = array('name'=>$name);
        Db::table('survey_organization')->where('id', $id)->update($data);
        return true;
    }
    public function delete($surveyId, $id){
        //重置订单里应用该组织的数据
        $orders = Db::table('survey_order')->where(['survey_id'=>$surveyId, 'survey_organization_id'=>$id])->field('id, personal_data')->select();
        foreach($orders as $order){
            $orderId = $order['id'];
            $personalData = json_decode($order['personal_data'], true);
            if(isset($personalData['organization'])){
                $personalData['organization'] = 0;
            }
            Db::table('survey_order')->where('id', $orderId)->setField('personal_data', json_encode($personalData));
        }
        Db::table('survey_order')->where(['survey_id'=>$surveyId, 'survey_organization_id'=>$id])
            ->setField('survey_organization_id', 0);
        //删除
        $result = Db::table('survey_organization')->where('id', $id)->delete();
        return $result != 1?false:true;
    }
    public function up($id){
        $parentId = Db::table('survey_organization')->where(['id'=>$id])->value('parent_id');
        $siblingOrganizations = Db::table('survey_organization')
            ->where(['parent_id'=>$parentId])
            ->field('id,name,parent_id,order')
            ->order('order asc, id asc')
            ->select();
        if(empty($siblingOrganizations)){
            return;
        }
        if(count($siblingOrganizations)<=1){
            return;
        }
        $i = 0;
        do{
            if($siblingOrganizations[$i]['id'] == $id){
                //当前节点
                if($i == 0){
                    break;
                }
                $order = $siblingOrganizations[$i]['order'];
                $orderPre = $siblingOrganizations[$i-1]['order'];
                Db::table('survey_organization')->where(['id'=>$id])->setField('order', $orderPre);
                Db::table('survey_organization')->where(['id'=>$siblingOrganizations[$i-1]['id']])->setField('order', $order);
            }
            $i++;
        }while($i<count($siblingOrganizations));
    }
    public function down($id){
        $parentId = Db::table('survey_organization')->where(['id'=>$id])->value('parent_id');
        $siblingOrganizations = Db::table('survey_organization')
            ->where(['parent_id'=>$parentId])
            ->field('id,name,parent_id,order')
            ->order('order asc, id asc')
            ->select();
        if(empty($siblingOrganizations)){
            return;
        }
        if(count($siblingOrganizations)<=1){
            return;
        }
        $i = 0;
        do{
            if($siblingOrganizations[$i]['id'] == $id){
                //当前节点
                if($i == (count($siblingOrganizations)-1)){
                    break;
                }
                $order = $siblingOrganizations[$i]['order'];
                $orderNext = $siblingOrganizations[$i+1]['order'];
                Db::table('survey_organization')->where(['id'=>$id])->setField('order', $orderNext);
                Db::table('survey_organization')->where(['id'=>$siblingOrganizations[$i+1]['id']])->setField('order', $order);
            }
            $i++;
        }while($i<count($siblingOrganizations));
    }
    public function changeLevel($id, $parentId){
        Db::table('survey_organization')->where('id', $id)->setField('parent_id', $parentId);
        return true;
    }
}
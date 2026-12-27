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
use app\index\logic\Defs as IndexDefs;
use app\index\service\RequestContext;
use app\index\model\Survey as SurveyModel;
use app\index\service\OperationLogs;

class Survey extends Base{
    public function __construct()
    {
    }
    public function loadSurvey($search=array(),
                            $page=1,
                            $rows=DEFAULT_PAGE_ROWS,
                            $sort = '',
                            $order = ''){
        //排序
        if($sort == 'status'){
            $order = "status {$order}";
        }else{
            $order = 'id desc';
        }
        //搜索
        $conditions = [];
        if(!isset($search['delete_flag'])){
            //未删除
            $conditions['delete_flag'] = 0;
        }else{
            $conditions['delete_flag'] = $search['delete_flag'];
        }
        //普查名称
        if(!empty($search['name'])){
            $conditions['name'] = ['like', '%' . $search['name'] . '%'];
        }
        //状态
        if(!empty($search['status'])){
            $conditions['status'] = $search['status'];
        }
        //量表数据库
        $subjectPairs = Db::table('subject')->where([])->column('name', 'id');
        if(empty($subjectPairs)){
            $subjectPairs = [];
        }
        $totalCount = Db::table('survey')->where($conditions)->count();
        $records = Db::table('survey')
            ->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field(true)
            ->select();
        foreach($records as &$record){
            $subjectNames = '';
            $subjectIds = explode(',', $record['subjects']);
            foreach($subjectIds as $subjectId){
                //已删除的量表，则不显示
                $subjectName = isset($subjectPairs[$subjectId])?$subjectPairs[$subjectId]:'';
                if($subjectName){
                    if($subjectNames) $subjectNames .= '<br />';
                    $subjectNames .= $subjectName;
                }
            }
            $record['subjects_names'] = $subjectNames;
            //图片缩略图
            $record['banner'] = generateThumbnailUrl($record['banner'], 100);
            //统计，完成次数，已经次数
            $record['completed_count'] = Db::table('survey_order')->where(['survey_id'=>$record['id'], 'finished'=>1])->count();
            $record['warning_count'] = Db::table('subject_order')->where('survey_order_id', 'in', function($query) use($record){
                    $query->table('survey_order')->where(['survey_id'=>$record['id'], 'finished'=>1])->field('id');
                })->where('warning_level', '>', Defs::MEASURE_WARNING_GREEN_LEVEL)
                ->group('survey_order_id')
                ->count();
            $record['description'] = ellipsisString($record['description'], 32);
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];        
    }
    public function getDefaultSurvey(){
        return [
            'name'=>'',
            'banner'=>'',
            'description'=>'',
            'subjects'=>'',
            'cfg_free'=>1,
            'cfg_enter_personal_data'=>1,
            'cfg_personal_data'=>'name,sex,age,mobile',
            'cfg_view_report'=>0,
            'status'=>IndexDefs::ENTITY_DRAFT_STATUS
        ];
    }
    public function getSurvey($id){
        $survey = Db::table('survey')->where('id', $id)->field('*')->find();
        return $survey;
    }    
    /**
     * saveSurvey
     *
     * @param  mixed $id
     * @param  mixed $formData
     * @return void
     */
    public function saveSurvey($id, $formData){
        if(empty($id)){
            //新增
            $model = new SurveyModel();
        }else{
            $originals = Db::table('subject_combination')->where(['id'=>$id])->field(true)->find();
            //修改
            $model = SurveyModel::get($id);
            if(!$model){
                exception('无法找到该量表');
            }
        }
        $banner = autoGenerateBannerImage($formData['name'], $formData['banner']);
        if($banner){
            $formData['banner'] = $banner;
        }
        $formData['mtime'] = date('Y-m-d H:i:s');
        $model->data($formData);
        $model->allowField(true)->save();
        //操作日志
        if(empty($id)){
            //新增
            OperationLogs::I()->subjecCombinationtLog("新增普查 - {$model->name}", 
                beautifyLogArray($formData, [], 'survey'), 
                OperationLogs::OPT_ADD_TYPE, 
                $model->id);
        }else{
            //修改
            OperationLogs::I()->subjecCombinationtLog("修改普查 - {$model->name}", 
                beautifyLogArray($formData, $originals, 'survey'), 
                OperationLogs::OPT_UPDATE_TYPE, 
                $id);
        }
    }
    public function deleteSurvey($id){
        $model = SurveyModel::get($id);
        if(!$model){
            exception('无法找到该量表');
        }
        $model->data(['delete_flag'=>1]);
        $model->save();
    }
    public function deleteForceSurvey($id){
        $orderIds = Db::table('survey_order')->where(['survey_id'=>$id])->column('id');
        if($orderIds){
            Db::table('subject_order')->where(['survey_order_id'=>['in', $orderIds]])->delete();
        }
        Db::table('survey_order')->where(['survey_id'=>$id])->delete();
        Db::table('survey_organization')->where(['survey_id'=>$id])->delete();
        Db::table('survey')->where(['id'=>$id])->delete();
    }
}
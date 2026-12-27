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
use app\index\logic\Defs as IndexDefs;
use app\index\model\Setting;
use think\Cache;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\index\logic\Defs;
use app\index\service\EventLogs;
use app\index\model\Expert as ExpertModel;
use app\index\service\RequestContext;
use app\index\service\OperationLogs;

class Expert extends Base
{
    const AVATAR_DEFAULT_IMAGE = '/static/img/image_upload.png';
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){
        if($sort == 'total_appoint_quantity'){
            $order = 'total_appoint_quantity ' . $order;
        }else if($sort == 'status'){
            $order = 'status ' . $order;
        }else{
            $order = 'id asc';
        }
        //非删除
        $conditions = ['delete_flag'=>0];

        if(!emptyInArray($search, 'real_name')){
            $conditions['real_name'] = ['like', '%'.$search['real_name'].'%'];
        }
        if(!emptyInArray($search, 'cellphone')){
            $conditions['cellphone'] = ['like', '%'.$search['cellphone'].'%'];
        }
        //状态
        if(!emptyInArray($search, 'status')){
            $conditions['status'] = $search['status'];
        }
        //专家ID
        if(!emptyInArray($search, 'expert_id')){
            $conditions['id'] = $search['expert_id'];
        }
        //删除
        if(!emptyInArray($search, 'delete_flag')){
            $conditions['delete_flag'] = $search['delete_flag'];
        }
        //擅长领域定义
        /*
        $fieldItems = Db::table('expert_field_item')->where('delete_flag', 0)->column('field_item', 'id');
        if(empty($fieldItems)) $fieldItems = [];
        */

        $totalCount = Db::table('expert')->where($conditions)->count();
        $records = Db::table('expert')->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field(true)
            ->select();
        foreach($records as &$record){
            $record['workimg_url'] = generateThumbnailUrl($record['workimg_url'], 100);
            $record['field_items'] = implode(',', Db::table('expert_field_relate')
                ->alias('EFR')
                ->join('expert_field_item EFI', 'EFR.field_item_id=EFI.id')
                ->where('EFR.expert_id', $record['id'])
                ->column('EFI.field_item'));
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    public function add($infos){
        $model = model('Expert');
        $infos['first_job_time'] = !emptyInArray($infos, 'first_job_time')?$infos['first_job_time']:null;
        $model->data($infos);
        $model->allowField(true)->save();
        $expertId = $model->id;
        //分类
        $categoryIds = [];
        if(isset($infos['category']) && $infos['category']){
            $categoryIds = $infos['category'];
        }
        foreach($categoryIds as $categoryId) {
            Db::table('expert_category_relate')->insert([
                'expert_id' => $expertId,
                'category_id'=>$categoryId
            ]);
        }
        //咨询对象
        $targetIds = [];
        if(isset($infos['target']) && $infos['target']){
            $targetIds = $infos['target'];
        }
        foreach($targetIds as $targetId){
            Db::table('expert_target_relate')->insert([
                'expert_id' => $expertId,
                'target_id'=>$targetId
            ]);
        }
        //擅长领域
        $fields = [];
        if(isset($infos['field']) && $infos['field']){
            $fields = $infos['field'];
        }
        foreach($fields as $fieldId=>$fieldItems){
            foreach($fieldItems as $fieldItemId){
                Db::table('expert_field_relate')->insert([
                    'expert_id'=>$expertId,
                    'field_id'=>$fieldId,
                    'field_item_id'=>$fieldItemId
                ]);
            }
        }
        //操作日志
        OperationLogs::I()->expertLog("新增专家 - {$model->real_name}", beautifyLogArray($infos, [], 'expert'), OperationLogs::OPT_ADD_TYPE, $expertId);
        return true;
    }
    public function edit($expertId, $infos){
        $model = ExpertModel::get($expertId);
        if(!$model){
            exception("无法找到该专家");
            return;
        }
        $originals = Db::table('expert')->where(['id'=>$expertId])->field(true)->find();

        $infos['first_job_time'] = !emptyInArray($infos, 'first_job_time')?$infos['first_job_time']:null;
        $infos['modify_time'] = date('Y-m-d H:i:s');
        $model->data($infos);
        $model->allowField(true)->save();
        //分类
        $categoryIds = [];
        if(isset($infos['category']) && $infos['category']){
            $categoryIds = $infos['category'];
        }
        Db::table('expert_category_relate')->where(['expert_id'=>$expertId])->delete();
        foreach($categoryIds as $categoryId) {
            Db::table('expert_category_relate')->insert([
                'expert_id' => $expertId,
                'category_id'=>$categoryId
            ]);
        }
        //咨询对象
        $targetIds = [];
        if(isset($infos['target']) && $infos['target']){
            $targetIds = $infos['target'];
        }
        Db::table('expert_target_relate')->where(['expert_id'=>$expertId])->delete();
        foreach($targetIds as $targetId){
            Db::table('expert_target_relate')->insert([
                'expert_id' => $expertId,
                'target_id'=>$targetId
            ]);
        }
        //擅长领域
        $fields = [];
        if(isset($infos['field']) && $infos['field']){
            $fields = $infos['field'];
        }
        Db::table('expert_field_relate')->where(['expert_id'=>$expertId])->delete();
        foreach($fields as $fieldId=>$fieldItems){
            foreach($fieldItems as $fieldItemId){
                Db::table('expert_field_relate')->insert([
                    'expert_id'=>$expertId,
                    'field_id'=>$fieldId,
                    'field_item_id'=>$fieldItemId
                ]);
            }
        }
        //操作日志
        OperationLogs::I()->expertLog("修改专家 - {$model->real_name}", beautifyLogArray($infos, $originals, 'expert'), OperationLogs::OPT_UPDATE_TYPE, $expertId);
    }
    public function delete($expertId){
        $model = ExpertModel::get($expertId);
        if($model){
            //软删除
            $model->save([
               'delete_flag'=>1
            ]);
            /*
            //硬删除
            $model->delete();
            Db::table('expert_category_relate')->where(['expert_id'=>$expertId])->delete();
            Db::table('expert_target_relate')->where(['expert_id'=>$expertId])->delete();
            Db::table('expert_field_relate')->where(['expert_id'=>$expertId])->delete();
            Db::table('expert_appoint_time')->where(['expert_id'=>$expertId])->delete();
            //订单
            Db::table('expert_order')->where(['expert_id'=>$expertId])->delete();
            */
            //操作日志
            OperationLogs::I()->expertLog('删除专家', $model->real_name, OperationLogs::OPT_DELETE_TYPE, $expertId);
        }else{
            exception("无法找到该专家");
        }
    }
    public function restore($expertId){
        $model = ExpertModel::get($expertId);
        if($model){
            //软删除
            $model->save([
               'delete_flag'=>0
            ]);
            //操作日志
            OperationLogs::I()->expertLog('恢复专家', $model->real_name, OperationLogs::OPT_RESTORE_TYPE, $expertId);
        }else{
            exception("无法找到该专家");
        }
    }
    public function deleteForce($expertId){
        Db::table('expert_category_relate')->where(['expert_id'=>$expertId])->delete();
        Db::table('expert_target_relate')->where(['expert_id'=>$expertId])->delete();
        Db::table('expert_field_relate')->where(['expert_id'=>$expertId])->delete();
        Db::table('expert_appoint_time')->where(['expert_id'=>$expertId])->delete();
        //订单
        Db::table('expert_order')->where(['expert_id'=>$expertId])->delete();
        Db::table('expert')->where('id', $expertId)->delete();
    }
    public function getInfos($expertId){
        $infos = Db::table('expert')->where('id', $expertId)->field(true)->find();
        if(!$infos){
            return false;
        }
        //分类
        $infos['categoryIds'] = Db::table('expert_category_relate')->where(['expert_id'=>$expertId])->column('category_id');
        //咨询对象
        $infos['targetIds'] = Db::table('expert_target_relate')->where(['expert_id'=>$expertId])->column('target_id');
        //擅长领域
        $infos['fieldItemIds'] = Db::table('expert_field_relate')->where(['expert_id'=>$expertId])->column('field_item_id');
        //预约工作日
        $infos['appoint_day_times'] = Db::table('expert_appoint_time')->where(['expert_id'=>$expertId])->field('week_day, appoint_time')->select();
        return $infos;
    }

    public function getDefaultInfos(){
        //保持和数据库字段定义的一致
        return [
            'real_name'=>'',
            'workimg_url'=>'',
            'categoryIds'=>[],
            'cellphone'=>null,
            'first_job_time'=>null,
            'workplace'=>null,
            'expert_profile'=>'',
            'expert_quality'=>null,
            'consult_quantity'=>500,
            'fieldItemIds'=>[],
            'targetIds'=>[],
            'appoint_fee'=>0.00,
            'appoint_review_fee'=>0.00,
            'remark'=>null,
            'appoint_day_times'=>[],
            'status'=>IndexDefs::ENTITY_DRAFT_STATUS
        ];
    }
    public function qrcode($id){
        $expert = $this->getInfos($id);
        if(!$expert){
            wexception('无法找到该专家');
        }
        /*
        if ($expert['qrcode']) {
            return $expert['qrcode'];
        }*/
        if(!systemSetting('WX_OFFICE_ACCOUNT_APP_ID')){
            wexception("生成失败：未配置公众号参数");
        }
        //更新微信配置
        wxPaySetting();
        $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
        $scene_id = 'expert_id_' . $id;
        try {
            $res = $app->qrcode->forever($scene_id);
            if($res){
                Log::notice("expert qrcode return " . var_export($res, true));
            }
            if(!$res || !isset($res['ticket'])){
                exception("接口返回失败, " . var_export($res, true));
            }
            $url = $app->qrcode->url($res['ticket']);
        } catch (\Exception $e) {
            wexception('生成失败：'.$e->getMessage());
        }
        $path = '/qrcode/' . $scene_id . '.jpg';
        $result = file_put_contents(SITE_DIR . $path, file_get_contents($url)); // 写入文件
        if(!$result){
            wexception('写入图像文件失败');
        }
        Db::table('expert')->where(['id' => $id])->setField('qrcode', $path);
        return $path;
    }
    public function set45AppointTime($expertId, $weekDay, $intervals){
        sort($intervals, SORT_STRING);
        //1.检查是否是3个连续的时间块
        if(count($intervals) != 3){
            wexception('请选择3个连续时间块');
        }
        $sections0 = explode('-', $intervals[0]);
        $sections1 = explode('-', $intervals[1]);
        $sections2 = explode('-', $intervals[2]);
        if($sections0[1] == $sections1[0] && $sections1[1] == $sections2[0]){
            //ok
        }else{
            wexception('请选择3个连续时间块');
        }
        //2.检查有没有时间块已经被占用
        $infos = $this->getInfos($expertId);
        if(!$infos){
            wexception('无法找到该专家');
        }
        $existAppointTimes = [];
        $appointTimes = Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay])->column('appoint_time');
        foreach($appointTimes as $appointTime){
            $existAppointTimes = array_merge($existAppointTimes, explode(',', $appointTime));
        }
        $bConflict = false;
        foreach($intervals as $interval){
            if(in_array($interval, $existAppointTimes)){
                $bConflict = true;
                break;
            }
        }
        if($bConflict){
            wexception('所选的时间块被占用');
        }
        //更新数据库
        Db::table('expert_appoint_time')->insert([
            'expert_id'=>$expertId,
            'week_day'=>$weekDay,
            'appoint_time'=>implode(',', $intervals)
        ]);
    }
    public function set15AppointTime($expertId, $weekDay, $intervals){
        //1.检查是否是3个连续的时间块
        if(count($intervals) != 1){
            wexception('请选择1个时间块');
        }
        //2.检查有没有时间块已经被占用
        $infos = $this->getInfos($expertId);
        if(!$infos){
            wexception('无法找到该专家');
        }
        $existAppointTimes = [];
        $appointTimes = Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay])->column('appoint_time');
        foreach($appointTimes as $appointTime){
            $existAppointTimes = array_merge($existAppointTimes, explode(',', $appointTime));
        }
        $bConflict = false;
        foreach($intervals as $interval){
            if(in_array($interval, $existAppointTimes)){
                $bConflict = true;
                break;
            }
        }
        if($bConflict){
            wexception('所选的时间块被占用');
        }
        //更新数据库
        Db::table('expert_appoint_time')->insert([
            'expert_id'=>$expertId,
            'week_day'=>$weekDay,
            'appoint_time'=>implode(',', $intervals)
        ]);
    }
    public function cancelAppointTime($expertId, $weekDay, $intervals){
        sort($intervals, SORT_STRING);
        //1.检查是否是3个连续的时间块
        if(count($intervals) != 1 && count($intervals) != 3){
            wexception('请完整选择45分钟3个连续时间块/15分钟1个时间块');
        }
        $existAppointTime = Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay, 'appoint_time'=>implode(',', $intervals)])->find();
        if(!$existAppointTime){
            wexception('所选择取消的时间段不存在');
        }
        Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay, 'appoint_time'=>implode(',', $intervals)])->delete();
    }
    public function defaultSchedule($expertId, $weekDay){
        Db::table('expert_appoint_time')->where(['expert_id'=>$expertId, 'week_day'=>$weekDay])->delete();
        $startHour = IndexDefs::APPOINT_START_TIME;
        $endHour = IndexDefs::APPOINT_END_TIME;
        $nowDate = date('Y-m-d');

        $appoint45s = [];
        while($startHour < $endHour){
            $nextHour = date('H:i', strtotime($nowDate . ' ' . $startHour . ':00' . ' +15 minutes'));
            $appointInterval = $startHour . '-' . $nextHour;
            if(in_array($appointInterval, ['12:00-12:15','12:15-12:30','12:30-12:45','12:45-13:00','13:00-13:15','13:15-13:30','13:30-13:45','13:45-14:00'])){
                $startHour = $nextHour;
                continue;
            }
            if(count($appoint45s) < 3){
                $appoint45s[] = $appointInterval;
            }else{
                //处理积累的45分钟时间块
                Db::table('expert_appoint_time')->insert([
                    'expert_id'=>$expertId,
                    'week_day'=>$weekDay,
                    'appoint_time'=>implode(',', $appoint45s)
                ]);
                array_splice($appoint45s, 0, count($appoint45s));
                //处理当前15分钟时间块
                Db::table('expert_appoint_time')->insert([
                    'expert_id'=>$expertId,
                    'week_day'=>$weekDay,
                    'appoint_time'=>$appointInterval
                ]);
            }
            $startHour = $nextHour;
        }
    }
}
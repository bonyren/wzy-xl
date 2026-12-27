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

class SubjectCombination extends Base{
    public function __construct()
    {
    }
    public function loadSubjectCombination($search=array(),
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
        $where = ['delete_flag'=>0];
        //组合测试名称
        if (isset($search['name']) && $search['name']) {
            $where['name'] = ['like',"%{$search['name']}%"];
        }
        //状态
        if(!emptyInArray($search, 'status')){
            $where['status'] = $search['status'];
        }
        //删除
        if(!emptyInArray($search, 'delete_flag')){
            $where['delete_flag'] = $search['delete_flag'];
        }
        //总数
        $count = Db::table('subject_combination')->where($where)->count();
        //量表数据库
        $subjectPairs = Db::table('subject')
            ->where([])
            ->column('name', 'id');
        if(empty($subjectPairs)){
            $subjectPairs = [];
        }
        $rows =  Db::table('subject_combination')
            ->where($where)
            ->page($page, $rows)
            ->order($order)
            ->field(true)
            ->select();
        foreach($rows as &$row){
            $subjectNames = '';
            $subjectIds = explode(',', $row['subjects']);
            foreach($subjectIds as $subjectId){
                //已删除的量表，则不显示
                $subjectName = isset($subjectPairs[$subjectId])?$subjectPairs[$subjectId]:'';
                if($subjectName){
                    if($subjectNames) $subjectNames .= '<br />';
                    $subjectNames .= $subjectName;
                }
            }
            $row['subjects_names'] = $subjectNames;
            //图片缩略图
            $row['banner'] = generateThumbnailUrl($row['banner'], 100);
            $row['description'] = ellipsisString($row['description'], 32);
        }
        return ['total'=>$count,'rows'=>$rows];
    }
    public function getSubjectCombination($id){
        $record = Db::table('subject_combination')->where('id', $id)->field('*')->find();
        return $record;
    }
    public function saveSubjectCombination($id, $data){
        if (empty($data['subjects'])) {
            wexception('请选择量表');
        }
        if(count(explode(',', $data['subjects'])) == 1){
            wexception('请选择两个以上量表');
        }
        if(count(explode(',', $data['subjects'])) > 20){
            
            wexception('不能选择超过20个以上量表');
        }
        $banner = autoGenerateBannerImage($data['name'], $data['banner']);
        if($banner){
            $data['banner'] = $banner;
        }
        if (empty($id)) {
            $id = Db::table('subject_combination')->insertGetId($data);
            if (empty($id)) {
                wexception('添加失败');
            }
            OperationLogs::I()->subjecCombinationtLog("新增组合量表 - {$data['name']}", beautifyLogArray($data, [], 'subject_combination'), 
                OperationLogs::OPT_ADD_TYPE, 
                $id);
        } else {
            $data['mtime'] = date('Y-m-d H:i:s');
            $originals = Db::table('subject_combination')->where(['id'=>$id])->field(true)->find();
            Db::table('subject_combination')->where(['id'=>$id])->update($data);
            OperationLogs::I()->subjecCombinationtLog("修改组合量表 - {$data['name']}", beautifyLogArray($data, $originals, 'subject_combination'), 
                OperationLogs::OPT_UPDATE_TYPE, 
                $id);
        }
    }
    public function deleteSubjectCombination($id){
        //可以硬删除
        /*
        Db::table('subject_combination')->where(['id'=>$id])->delete();
        Db::table('combination_order')->where(['combination_id'=>$id])->delete();
        */
        //软删除
        Db::table('subject_combination')->where(['id'=>$id])->update(['delete_flag'=>1]);
        //操作日志
        $name = Db::table('subject_combination')->where(['id' => $id])->value('name');
        OperationLogs::I()->subjecCombinationtLog('删除组合量表', $name, OperationLogs::OPT_DELETE_TYPE, $id);
    }
    public function deleteForceSubjectCombination($id){
        $orderIds = Db::table('combination_order')->where(['combination_id'=>$id])->column('id');
        if($orderIds){
            Db::table('subject_order')->where(['cb_order_id'=>['in', $orderIds]])->delete();
        }
        Db::table('combination_order')->where(['combination_id'=>$id])->delete();
        Db::table('subject_combination')->where(['id'=>$id])->delete();
    }
    public function qrcode($id){
        $subject = Db::table('subject_combination')->where(['id'=>$id])->find();
        if(!$subject){
            wexception('无法找到该量表');
        }
        /*
        if ($subject['qrcode']) {
            return;
        }*/
        if(!systemSetting('WX_OFFICE_ACCOUNT_APP_ID')){
            wexception("生成失败：未配置公众号参数");
        }
        //更新微信配置
        wxPaySetting();
        $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
        $scene_id = 'combination_id_' . $id;
        try {
            $res = $app->qrcode->forever($scene_id);
            if($res){
                Log::notice("subject combination qrcode return " . var_export($res, true));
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
        Db::table('subject_combination')->where(['id'=>$id])->setField('qrcode', $path);
        return $path;
    }
}